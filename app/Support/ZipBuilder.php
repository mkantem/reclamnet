<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Builds standard PKZIP archives using PHP's ZipArchive when available,
 * or a pure-PHP PKZIP fallback when ext-zip is not installed.
 */
final class ZipBuilder
{
    /** @var list<array{name: string, data: string}> */
    private array $entries = [];

    public function addFromString(string $name, string $data): self
    {
        $normalized = ltrim(str_replace('\\', '/', $name), '/');

        if ($normalized === '' || str_contains($normalized, '..')) {
            throw new RuntimeException('Invalid archive entry path.');
        }

        $this->entries[] = [
            'name' => $normalized,
            'data' => $data,
        ];

        return $this;
    }

    public function toBinary(): string
    {
        if (class_exists(ZipArchive::class)) {
            return $this->buildWithZipArchive();
        }

        return $this->buildPurePhp();
    }

    private function buildWithZipArchive(): string
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'claim_zip_');

        if ($tmpPath === false) {
            throw new RuntimeException('Unable to allocate temporary archive file.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpPath);
            throw new RuntimeException('Unable to create ZIP archive.');
        }

        try {
            foreach ($this->entries as $entry) {
                $zip->addFromString($entry['name'], $entry['data']);
            }
            $zip->close();

            $binary = file_get_contents($tmpPath);
            if ($binary === false) {
                throw new RuntimeException('Unable to read generated ZIP archive.');
            }

            return $binary;
        } finally {
            @unlink($tmpPath);
        }
    }

    private function buildPurePhp(): string
    {
        $localData = '';
        $centralDirectory = '';
        $offset = 0;
        $entryCount = count($this->entries);
        $canDeflate = function_exists('gzdeflate');

        [$dosTime, $dosDate] = $this->dosTimestamp();

        foreach ($this->entries as $entry) {
            $name = $entry['name'];
            $uncompressed = $entry['data'];
            $uncompressedSize = strlen($uncompressed);
            $crc = crc32($uncompressed) & 0xFFFFFFFF;

            $method = 0;
            $compressed = $uncompressed;

            if ($canDeflate && $uncompressedSize > 0) {
                $deflated = gzdeflate($uncompressed, 6);
                if ($deflated !== false && strlen($deflated) < $uncompressedSize) {
                    $method = 8;
                    $compressed = $deflated;
                }
            }

            $compressedSize = strlen($compressed);
            $nameLength = strlen($name);
            $flags = 0x0800; // UTF-8 filename encoding

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50,
                20,
                $flags,
                $method,
                $dosTime,
                $dosDate,
                $crc,
                $compressedSize,
                $uncompressedSize,
                $nameLength,
                0,
            );

            $localRecord = $localHeader.$name.$compressed;
            $localData .= $localRecord;

            $centralHeader = pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                $flags,
                $method,
                $dosTime,
                $dosDate,
                $crc,
                $compressedSize,
                $uncompressedSize,
                $nameLength,
                0,
                0,
                0,
                0,
                0,
                $offset,
            );

            $centralDirectory .= $centralHeader.$name;
            $offset += strlen($localRecord);
        }

        $endOfCentralDirectory = pack(
            'VvvvvVVv',
            0x06054B50,
            0,
            0,
            $entryCount,
            $entryCount,
            strlen($centralDirectory),
            $offset,
            0,
        );

        return $localData.$centralDirectory.$endOfCentralDirectory;
    }

    /** @return array{0: int, 1: int} */
    private function dosTimestamp(): array
    {
        $now = getdate();
        $year = max(1980, $now['year']);
        $dosTime = ($now['hours'] << 11) | ($now['minutes'] << 5) | intdiv($now['seconds'], 2);
        $dosDate = (($year - 1980) << 9) | ($now['mon'] << 5) | $now['mday'];

        return [$dosTime, $dosDate];
    }
}
