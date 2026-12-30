<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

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
        $mimeType = $file->getMimeType();
        $size = $file->getSize();

        if ($size === false || $size <= 0) {
            throw ValidationException::withMessages([
                'evidenceFile' => __('The uploaded file must not be empty.'),
            ]);
        }

        if (! is_string($mimeType) || ! isset(self::EXTENSIONS[$mimeType]) || $size > 10 * 1024 * 1024) {
            throw ValidationException::withMessages([
                'evidenceFile' => 'Evidence must be a PNG, JPEG, WebP, PDF, or text file no larger than 10 MB.',
            ]);
        }

        $extension = self::EXTENSIONS[$mimeType];
        $storedName = 'outage-evidence/'.Str::uuid().'.'.$extension;
        $storedPath = Storage::disk('evidence')->putFileAs('outage-evidence', $file, basename($storedName));

        if ($storedPath === false) {
            throw new RuntimeException('Failed to store uploaded evidence file.');
        }

        return [
            'original_name' => $this->sanitizeOriginalName($file->getClientOriginalName(), $extension),
            'stored_name' => $storedName,
            'mime_type' => $mimeType,
            'size_bytes' => $size,
        ];
    }

    private function sanitizeOriginalName(string $originalName, string $extension): string
    {
        $fallback = 'evidence.'.$extension;
        $cleaned = preg_replace('/[\x00-\x1F\x7F]+/', '', $originalName) ?? '';
        $cleaned = basename(str_replace('\\', '/', $cleaned));
        $cleaned = preg_replace('/[\/\\\\]+/', '', $cleaned) ?? '';
        $cleaned = trim($cleaned);

        if ($cleaned === '' || trim($cleaned, '.') === '') {
            return $fallback;
        }

        if (mb_strlen($cleaned) <= 200) {
            return $cleaned;
        }

        $dotPos = mb_strrpos($cleaned, '.');

        if ($dotPos !== false && $dotPos > 0) {
            $ext = mb_substr($cleaned, $dotPos);

            if (mb_strlen($ext) <= 20) {
                $stem = rtrim(mb_substr($cleaned, 0, 200 - mb_strlen($ext)), '. ');

                if ($stem !== '') {
                    return $stem.$ext;
                }
            }
        }

        return mb_substr($cleaned, 0, 200);
    }
}
