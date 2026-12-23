<?php

namespace App\Http\Controllers;

use App\Domain\Claims\ClaimGenerationService;
use App\Models\Claim;
use App\Models\Evidence;
use App\Services\CurrentHousehold;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ClaimPdfController extends Controller
{
    /** @var list<string> */
    private const EMBEDDABLE_IMAGE_MIMES = [
        'image/png',
        'image/jpeg',
        'image/webp',
    ];

    private const MAX_EMBED_BYTES = 5 * 1024 * 1024;

    public function show(
        Claim $claim,
        CurrentHousehold $household,
        ClaimGenerationService $service,
    ): Response {
        $scopedClaim = $household->claims()
            ->with(['subscription.provider', 'subscription.household.user'])
            ->findOrFail($claim->id);

        $summary = $service->evaluatePeriod(
            $scopedClaim->subscription,
            CarbonImmutable::instance($scopedClaim->period_start),
            CarbonImmutable::instance($scopedClaim->period_end),
        );

        $contacts = [];
        $evidenceEntries = [];
        $disk = Storage::disk('evidence');

        foreach ($summary['outages'] as $index => $entry) {
            $outage = $entry['outage'];
            $outageNumber = $index + 1;

            foreach ($outage->contacts as $contact) {
                $contacts[] = [
                    'outage_number' => $outageNumber,
                    'occurred_at' => $contact->occurred_at,
                    'channel' => $contact->channel,
                    'contacted' => $contact->contacted,
                    'ticket_reference' => $contact->ticket_reference,
                    'summary' => $contact->summary,
                ];
            }

            foreach ($outage->evidence as $evidence) {
                $evidenceEntries[] = [
                    'outage_number' => $outageNumber,
                    'outage_started_at' => $outage->started_at,
                    'evidence' => $evidence,
                    'data_uri' => $this->imageDataUri($evidence, $disk),
                ];
            }
        }

        usort($contacts, fn (array $left, array $right): int => $left['occurred_at'] <=> $right['occurred_at']);

        $pdf = Pdf::loadView('pdf.claim-dossier', [
            'claim' => $scopedClaim,
            'summary' => $summary,
            'contacts' => $contacts,
            'evidenceEntries' => $evidenceEntries,
            'generatedAt' => CarbonImmutable::now($scopedClaim->subscription->time_zone ?: 'UTC'),
        ])->setPaper('a4', 'portrait')->setOption('isRemoteEnabled', false);

        $filename = sprintf(
            'reclamation-%s-%s.pdf',
            Str::slug($scopedClaim->subscription->account_reference ?: 'service'),
            $scopedClaim->period_start->format('Y-m-d'),
        );

        return $pdf->download($filename);
    }

    private function imageDataUri(Evidence $evidence, Filesystem $disk): ?string
    {
        if (! in_array($evidence->mime_type, self::EMBEDDABLE_IMAGE_MIMES, true)) {
            return null;
        }

        if ($evidence->mime_type !== 'image/jpeg' && ! extension_loaded('gd')) {
            return null;
        }

        if ($evidence->size_bytes > self::MAX_EMBED_BYTES) {
            return null;
        }

        $path = $evidence->stored_name;

        if (! Str::startsWith($path, 'outage-evidence/') || str_contains($path, '..') || ! $disk->exists($path)) {
            return null;
        }

        $contents = $disk->get($path);

        if ($contents === null || strlen($contents) > self::MAX_EMBED_BYTES) {
            return null;
        }

        return 'data:'.$evidence->mime_type.';base64,'.base64_encode($contents);
    }
}
