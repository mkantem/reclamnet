<?php

namespace App\Http\Controllers;

use App\Models\Evidence;
use App\Services\CurrentHousehold;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class EvidenceController extends Controller
{
    public function show(Evidence $evidence, CurrentHousehold $household): StreamedResponse
    {
        $scoped = $household->evidenceItem($evidence->id);
        $path = $scoped->stored_name;

        if (! Str::startsWith($path, 'outage-evidence/') || str_contains($path, '..')) {
            throw new NotFoundHttpException;
        }

        $disk = Storage::disk('evidence');

        if (! $disk->exists($path)) {
            throw new NotFoundHttpException;
        }

        return $disk->download($path, $scoped->original_name, [
            'Content-Type' => $scoped->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
