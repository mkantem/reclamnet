<?php

namespace App\Http\Controllers;

use App\Domain\Claims\ClaimGenerationService;
use App\Models\Claim;
use App\Models\Evidence;
use App\Models\User;
use App\Services\CurrentHousehold;
use App\Support\Duration;
use App\Support\Money;
use App\Support\ZipBuilder;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ClaimPdfController extends Controller
{
    /** @var list<string> */
    private const EMBEDDABLE_IMAGE_MIMES = [
        'image/png',
        'image/jpeg',
        'image/webp',
    ];

    private const MAX_EMBED_BYTES = 5 * 1024 * 1024;

    private const MAX_EMBED_IMAGES = 12;

    private const MAX_TOTAL_EMBED_BYTES = 10 * 1024 * 1024;

    private const MAX_EMBED_DIMENSION = 4096;

    private const MAX_EMBED_PIXELS = 16_000_000;

    public function show(
        Request $request,
        Claim $claim,
        CurrentHousehold $household,
        ClaimGenerationService $service,
    ): Response {
        $locale = $this->resolveLocale($request);
        $payload = $this->buildPayload($claim, $household, $service, $locale);
        $pdfBinary = $this->renderPdfBinary($payload, $locale);

        $prefix = $locale === 'fr' ? 'dossier-reclamation' : 'reclamation';
        $filename = sprintf(
            '%s-%s-%s.pdf',
            $prefix,
            Str::slug($payload['claim']->subscription->account_reference ?: 'service'),
            $payload['claim']->period_start->format('Y-m-d'),
        );

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function package(
        Request $request,
        Claim $claim,
        CurrentHousehold $household,
        ClaimGenerationService $service,
    ): BinaryFileResponse {
        $locale = $this->resolveLocale($request);
        $payload = $this->buildPayload($claim, $household, $service, $locale);
        $pdfBinary = $this->renderPdfBinary($payload, $locale);
        $scopedClaim = $payload['claim'];
        $summary = $payload['summary'];
        $disk = Storage::disk('evidence');

        $zip = new ZipBuilder;
        $pdfEntryName = trans('reclamation.zip_pdf_name', [], $locale);
        $zip->addFromString($pdfEntryName, $pdfBinary);

        $attachedNames = [];
        $usedNames = [];

        foreach ($payload['evidenceEntries'] as $index => $item) {
            /** @var Evidence $evidence */
            $evidence = $item['evidence'];
            $path = $evidence->stored_name;

            if (! Str::startsWith($path, 'outage-evidence/') || str_contains($path, '..') || ! $disk->exists($path)) {
                continue;
            }

            $safeName = $this->sanitizeArchiveFilename((string) $evidence->original_name);
            $entryName = sprintf('evidence/%02d-%s', $index + 1, $safeName);

            while (isset($usedNames[$entryName])) {
                $entryName = sprintf('evidence/%02d-%d-%s', $index + 1, $evidence->id, $safeName);
            }

            $localPath = $disk->path($path);

            if (is_string($localPath) && is_file($localPath)) {
                $zip->addFile($entryName, $localPath);
            } else {
                $bytes = $disk->get($path);

                if ($bytes === null) {
                    continue;
                }

                $zip->addFromString($entryName, $bytes);
            }

            $usedNames[$entryName] = true;
            $attachedNames[] = $entryName;
        }

        $zip->addFromString('README.txt', $this->buildManifest($scopedClaim, $summary, $pdfEntryName, $attachedNames, $locale));

        $prefix = $locale === 'fr' ? 'dossier-complet' : 'reclamation-package';
        $filename = sprintf(
            '%s-%s-%s.zip',
            $prefix,
            Str::slug($scopedClaim->subscription->account_reference ?: 'service'),
            $scopedClaim->period_start->format('Y-m-d'),
        );

        $tmpPath = $zip->toTempFile();

        return response()->download($tmpPath, $filename, [
            'Content-Type' => 'application/zip',
            'X-Content-Type-Options' => 'nosniff',
        ])->deleteFileAfterSend(true);
    }

    /**
     * @return array{
     *     claim: Claim,
     *     summary: array<string, mixed>,
     *     contacts: list<array<string, mixed>>,
     *     evidenceEntries: list<array<string, mixed>>,
     *     generatedAt: CarbonImmutable,
     *     locale: string
     * }
     */
    private function buildPayload(
        Claim $claim,
        CurrentHousehold $household,
        ClaimGenerationService $service,
        string $locale,
    ): array {
        $scopedClaim = $household->claims()
            ->with(['subscription.provider', 'subscription.household.user'])
            ->findOrFail($claim->id);

        $summary = $service->evaluatePeriod(
            $scopedClaim->subscription,
            CarbonImmutable::instance($scopedClaim->period_start),
            CarbonImmutable::instance($scopedClaim->period_end),
            forClaimId: $scopedClaim->id,
        );

        $contacts = [];
        $evidenceEntries = [];
        $disk = Storage::disk('evidence');
        $embeddedImageCount = 0;
        $embeddedImageBytes = 0;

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
                    'data_uri' => $this->imageDataUri($evidence, $disk, $embeddedImageCount, $embeddedImageBytes),
                ];
            }
        }

        usort($contacts, fn (array $left, array $right): int => $left['occurred_at'] <=> $right['occurred_at']);

        return [
            'claim' => $scopedClaim,
            'summary' => $summary,
            'contacts' => $contacts,
            'evidenceEntries' => $evidenceEntries,
            'generatedAt' => CarbonImmutable::now($scopedClaim->subscription->time_zone ?: 'UTC'),
            'locale' => $locale,
        ];
    }

    /** @param array<string, mixed> $payload */
    private function renderPdfBinary(array $payload, string $locale): string
    {
        $previousLocale = App::getLocale();
        App::setLocale($locale);

        try {
            return Pdf::loadView('pdf.claim-dossier', $payload)
                ->setPaper('a4', 'portrait')
                ->setOption('isRemoteEnabled', false)
                ->output();
        } finally {
            App::setLocale($previousLocale);
        }
    }

    private function resolveLocale(Request $request): string
    {
        $queryLocale = $request->query('lang');

        if (is_string($queryLocale) && in_array($queryLocale, User::LOCALES, true)) {
            return $queryLocale;
        }

        $userLocale = $request->user()?->locale;

        if (is_string($userLocale) && in_array($userLocale, User::LOCALES, true)) {
            return $userLocale;
        }

        return in_array(App::getLocale(), User::LOCALES, true) ? App::getLocale() : 'en';
    }

    /**
     * @param  array<string, mixed>  $summary
     * @param  list<string>  $attachedNames
     */
    private function buildManifest(
        Claim $claim,
        array $summary,
        string $pdfEntryName,
        array $attachedNames,
        string $locale,
    ): string {
        $subscription = $claim->subscription;
        $requested = $claim->requested_minor === null
            ? $summary['calculated_deduction_minor']
            : $claim->requested_minor;

        $lines = [
            trans('reclamation.zip_readme_title', [], $locale),
            str_repeat('=', 48),
            trans('reclamation.provider', [], $locale).': '.$subscription->provider->name,
            trans('reclamation.subscription', [], $locale).': '.$subscription->name,
            trans('reclamation.account_reference', [], $locale).': '.$subscription->account_reference,
            trans('reclamation.claimed_period', [], $locale).': '.$claim->period_start->format('Y-m-d H:i').' - '.$claim->period_end->format('Y-m-d H:i'),
            trans('reclamation.kpi_outages', [], $locale).': '.$summary['outage_count'],
            trans('reclamation.kpi_downtime', [], $locale).': '.Duration::formatDays($summary['total_recorded_minutes'], $locale),
            trans('reclamation.kpi_deduction', [], $locale).': '.Money::format($requested, $subscription->currency),
            '',
            'Files:',
            '- '.$pdfEntryName,
            ...array_map(fn (string $name): string => '- '.$name, $attachedNames),
        ];

        return implode("\r\n", $lines)."\r\n";
    }

    private function sanitizeArchiveFilename(string $originalName): string
    {
        $base = basename(str_replace('\\', '/', $originalName));
        $safe = preg_replace('/[^A-Za-z0-9._-]/', '_', $base) ?? '';
        $safe = preg_replace('/\.{2,}/', '.', $safe) ?? '';
        $safe = trim($safe, '._');

        return $safe !== '' ? $safe : 'evidence';
    }

    private function imageDataUri(
        Evidence $evidence,
        Filesystem $disk,
        int &$embeddedImageCount,
        int &$embeddedImageBytes,
    ): ?string {
        if ($embeddedImageCount >= self::MAX_EMBED_IMAGES) {
            return null;
        }

        if (! in_array($evidence->mime_type, self::EMBEDDABLE_IMAGE_MIMES, true)) {
            return null;
        }

        if ($evidence->mime_type !== 'image/jpeg' && ! extension_loaded('gd')) {
            return null;
        }

        if ($evidence->mime_type === 'image/webp' && ! function_exists('imagecreatefromwebp')) {
            return null;
        }

        if ($evidence->size_bytes > self::MAX_EMBED_BYTES || $embeddedImageBytes + max(0, (int) $evidence->size_bytes) > self::MAX_TOTAL_EMBED_BYTES) {
            return null;
        }

        $path = $evidence->stored_name;

        if (! Str::startsWith($path, 'outage-evidence/') || str_contains($path, '..') || ! $disk->exists($path)) {
            return null;
        }

        $contents = $disk->get($path);

        if ($contents === null) {
            return null;
        }

        $byteLength = strlen($contents);

        if ($byteLength > self::MAX_EMBED_BYTES || $embeddedImageBytes + $byteLength > self::MAX_TOTAL_EMBED_BYTES) {
            return null;
        }

        $imageSize = @getimagesizefromstring($contents);

        if ($imageSize === false) {
            return null;
        }

        [$width, $height] = $imageSize;

        if (
            $width <= 0
            || $height <= 0
            || $width > self::MAX_EMBED_DIMENSION
            || $height > self::MAX_EMBED_DIMENSION
            || ($width * $height) > self::MAX_EMBED_PIXELS
        ) {
            return null;
        }

        $embeddedImageCount++;
        $embeddedImageBytes += $byteLength;

        return 'data:'.$evidence->mime_type.';base64,'.base64_encode($contents);
    }
}
