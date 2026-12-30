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
    /** @var list<string> */
    private const ALLOWED_CONTENT_TYPES = [
        'image/png',
        'image/jpeg',
        'image/webp',
        'application/pdf',
        'text/plain',
    ];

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

        $filename = $this->sanitizeFilename((string) $scoped->original_name);
        $contentType = in_array($scoped->mime_type, self::ALLOWED_CONTENT_TYPES, true)
            ? $scoped->mime_type
            : 'application/octet-stream';

        return $disk->download($path, $filename, [
            'Content-Type' => $contentType,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function sanitizeFilename(string $name): string
    {
        $base = basename(str_replace('\\', '/', $name));
        $clean = preg_replace('/[\/\\\\"\'\x00-\x1F\x7F]+/', '', $base) ?? '';
        $clean = trim($clean, " \t.");

        if ($clean === '') {
            return 'evidence';
        }

        if (mb_strlen($clean, 'UTF-8') > 200) {
            $clean = rtrim(mb_substr($clean, 0, 200, 'UTF-8'), " \t.");
        }

        return $clean !== '' ? $clean : 'evidence';
    }
}
