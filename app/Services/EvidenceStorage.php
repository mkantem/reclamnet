<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EvidenceStorage
{
    /** @var array<string, string> */
    private const EXTENSIONS = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
        'text/plain' => 'txt',
    ];

    /** @return array{original_name: string, stored_name: string, mime_type: string, size_bytes: int} */
    public function store(UploadedFile $file): array
    {
        $mimeType = $file->getMimeType() ?: $file->getClientMimeType();
        $size = $file->getSize() ?? 0;

        if (! isset(self::EXTENSIONS[$mimeType]) || $size > 10 * 1024 * 1024) {
            throw ValidationException::withMessages([
                'evidenceFile' => 'Evidence must be a PNG, JPEG, WebP, PDF, or text file no larger than 10 MB.',
            ]);
        }

        $storedName = 'outage-evidence/'.Str::uuid().'.'.self::EXTENSIONS[$mimeType];
        Storage::disk('evidence')->putFileAs('outage-evidence', $file, basename($storedName));

        return [
            'original_name' => $file->getClientOriginalName(),
            'stored_name' => $storedName,
            'mime_type' => $mimeType,
            'size_bytes' => $size,
        ];
    }
}
