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
    private const ZIP32_MAX_ENTRIES = 0xFFFF;

    private const ZIP32_MAX_NAME_LENGTH = 0xFFFF;

    private const ZIP32_MAX_SIZE = 0xFFFFFFFF;

    private const STREAM_CHUNK_BYTES = 65536;

    /** @var list<array{name: string, data?: string, file?: string}> */
    private array $entries = [];

    /** @var array<string, true> */
    private array $seenPaths = [];

    public function addFromString(string $name, string $data): self
    {
        $normalized = $this->normalizeAndValidatePath($name);

        $this->entries[] = [
            'name' => $normalized,
            'data' => $data,
        ];

        return $this;
    }

    public function addFile(string $name, string $filePath): self
    {
        if ($filePath === '' || str_contains($filePath, "\0") || ! is_file($filePath) || ! is_readable($filePath)) {
            throw new RuntimeException('Archive source file does not exist or is not readable.');
        }

        $normalized = $this->normalizeAndValidatePath($name);

        $this->entries[] = [
            'name' => $normalized,
            'file' => $filePath,
        ];

        return $this;
    }

    /**
     * Writes the archive to a temporary file and returns its path.
     * The caller owns deleting the returned file when done.
     */
    public function toTempFile(): string
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'claim_zip_');

        if ($tmpPath === false) {
            throw new RuntimeException('Unable to allocate temporary archive file.');
        }

        if (class_exists(ZipArchive::class) && $this->entries !== []) {
            $this->writeWithZipArchive($tmpPath);

            return $tmpPath;
        }

        try {
            $this->writePurePhpToFile($tmpPath);

            return $tmpPath;
        } catch (RuntimeException $exception) {
            @unlink($tmpPath);
            throw $exception;
        }
    }

    public function toBinary(): string
    {
        $tmpPath = $this->toTempFile();

        try {
            $binary = file_get_contents($tmpPath);

            if ($binary === false) {
                throw new RuntimeException('Unable to read generated ZIP archive.');
            }

            return $binary;
        } finally {
            @unlink($tmpPath);
        }
    }

    private function normalizeAndValidatePath(string $name): string
    {
        if (preg_match('/[\x00-\x1F\x7F]/', $name) === 1) {
            throw new RuntimeException('Invalid archive entry path.');
        }

        $replaced = str_replace('\\', '/', $name);
        $trimmed = ltrim($replaced, '/');

        if ($trimmed === '' || str_ends_with($trimmed, '/')) {
            throw new RuntimeException('Invalid archive entry path.');
        }

        $segments = explode('/', $trimmed);

        foreach ($segments as $index => $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new RuntimeException('Invalid archive entry path.');
            }

            if ($index === 0 && preg_match('/^[A-Za-z]:/', $segment) === 1) {
                throw new RuntimeException('Invalid archive entry path.');
            }
        }

        $normalized = implode('/', $segments);
        $key = strtolower($normalized);

        if (isset($this->seenPaths[$key])) {
            throw new RuntimeException('Duplicate archive entry path.');
        }

        $this->seenPaths[$key] = true;

        return $normalized;
    }

    private function writeWithZipArchive(string $tmpPath): void
    {
        $zip = new ZipArchive;
        if ($zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpPath);
            throw new RuntimeException('Unable to create ZIP archive.');
        }

        $closed = false;

        try {
            foreach ($this->entries as $entry) {
                $added = isset($entry['file'])
                    ? $zip->addFile($entry['file'], $entry['name'])
                    : $zip->addFromString($entry['name'], $entry['data'] ?? '');

                if ($added !== true) {
                    throw new RuntimeException('Unable to add entry to ZIP archive.');
                }
            }

            if ($zip->close() !== true) {
                throw new RuntimeException('Unable to finalize ZIP archive.');
            }

            $closed = true;
        } catch (RuntimeException $exception) {
            if (! $closed) {
                @$zip->close();
            }

            @unlink($tmpPath);
            throw $exception;
        }
    }

    private function writePurePhpToFile(string $tmpPath): void
    {
        $entryCount = count($this->entries);

        if ($entryCount > self::ZIP32_MAX_ENTRIES) {
            throw new RuntimeException('Archive exceeds ZIP32 entry limit.');
        }

        $out = fopen($tmpPath, 'wb');

        if ($out === false) {
            throw new RuntimeException('Unable to open temporary archive file for writing.');
        }

        try {
            $centralDirectory = '';
            $offset = 0;
            $canDeflate = function_exists('gzdeflate');
            [$dosTime, $dosDate] = $this->dosTimestamp();

            foreach ($this->entries as $entry) {
                $name = $entry['name'];
                $nameLength = strlen($name);

                if ($nameLength > self::ZIP32_MAX_NAME_LENGTH) {
                    throw new RuntimeException('Archive entry name exceeds ZIP32 limit.');
                }

                if ($offset > self::ZIP32_MAX_SIZE) {
                    throw new RuntimeException('Archive exceeds ZIP32 size limit.');
                }

                $flags = 0x0800; // UTF-8 filename encoding

                if (isset($entry['file'])) {
                    $filePath = $entry['file'];
                    $uncompressedSize = filesize($filePath);

                    if ($uncompressedSize === false || $uncompressedSize > self::ZIP32_MAX_SIZE) {
                        throw new RuntimeException('Archive entry exceeds ZIP32 size limit.');
                    }

                    $rawCrc = hash_file('crc32b', $filePath, true);

                    if ($rawCrc === false) {
                        throw new RuntimeException('Unable to compute CRC32 for archive entry.');
                    }

                    /** @var array{crc: int} $unpacked */
                    $unpacked = unpack('Ncrc', $rawCrc);
                    $crc = $unpacked['crc'];
                    $method = 0;
                    $compressedSize = $uncompressedSize;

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

                    $this->writeAll($out, $localHeader.$name);
                    $this->streamFileToHandle($filePath, $out, $uncompressedSize);
                } else {
                    $uncompressed = $entry['data'] ?? '';
                    $uncompressedSize = strlen($uncompressed);

                    if ($uncompressedSize > self::ZIP32_MAX_SIZE) {
                        throw new RuntimeException('Archive entry exceeds ZIP32 size limit.');
                    }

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

                    $this->writeAll($out, $localHeader.$name.$compressed);
                }

                $localRecordLength = strlen($localHeader) + $nameLength + $compressedSize;

                if ($offset + $localRecordLength > self::ZIP32_MAX_SIZE) {
                    throw new RuntimeException('Archive exceeds ZIP32 size limit.');
                }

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
                $offset += $localRecordLength;
            }

            $centralDirectorySize = strlen($centralDirectory);

            if ($centralDirectorySize > self::ZIP32_MAX_SIZE || $offset > self::ZIP32_MAX_SIZE) {
                throw new RuntimeException('Archive exceeds ZIP32 size limit.');
            }

            $endOfCentralDirectory = pack(
                'VvvvvVVv',
                0x06054B50,
                0,
                0,
                $entryCount,
                $entryCount,
                $centralDirectorySize,
                $offset,
                0,
            );

            $this->writeAll($out, $centralDirectory.$endOfCentralDirectory);
        } finally {
            fclose($out);
        }
    }

    /**
     * @param  resource  $out
     */
    private function streamFileToHandle(string $filePath, $out, int $expectedBytes): void
    {
        $in = fopen($filePath, 'rb');

        if ($in === false) {
            throw new RuntimeException('Unable to read archive source file.');
        }

        $written = 0;

        try {
            while (! feof($in)) {
                $chunk = fread($in, self::STREAM_CHUNK_BYTES);

                if ($chunk === false) {
                    throw new RuntimeException('Unable to read archive source file.');
                }

                if ($chunk === '') {
                    continue;
                }

                $this->writeAll($out, $chunk);
                $written += strlen($chunk);
            }
        } finally {
            fclose($in);
        }

        if ($written !== $expectedBytes) {
            throw new RuntimeException('Archive source file changed while being archived.');
        }
    }

    /**
     * @param  resource  $handle
     */
    private function writeAll($handle, string $bytes): void
    {
        $total = strlen($bytes);
        $offset = 0;

        while ($offset < $total) {
            $written = fwrite($handle, $offset === 0 ? $bytes : substr($bytes, $offset));

            if ($written === false || $written === 0) {
                throw new RuntimeException('Unable to write to temporary archive file.');
            }

            $offset += $written;
        }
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
