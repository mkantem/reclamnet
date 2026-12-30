<?php

use App\Support\ZipBuilder;

it('accepts nested paths and filenames containing consecutive dots', function () {
    $zip = (new ZipBuilder)
        ->addFromString('README.txt', 'hello world')
        ->addFromString('evidence/01-file..name.png', 'png-bytes');

    $binary = $zip->toBinary();

    expect(str_starts_with($binary, "PK\x03\x04"))->toBeTrue();

    if (class_exists(ZipArchive::class)) {
        $tmp = tempnam(sys_get_temp_dir(), 'zip_verify_');
        file_put_contents($tmp, $binary);

        try {
            $archive = new ZipArchive;
            expect($archive->open($tmp))->toBeTrue();
            expect($archive->getFromName('README.txt'))->toBe('hello world')
                ->and($archive->getFromName('evidence/01-file..name.png'))->toBe('png-bytes');
            $archive->close();
        } finally {
            @unlink($tmp);
        }
    }
});

it('rejects unsafe archive entry paths', function (string $path) {
    expect(fn () => (new ZipBuilder)->addFromString($path, 'data'))
        ->toThrow(RuntimeException::class);
})->with([
    'empty' => [''],
    'trailing slash' => ['evidence/'],
    'parent traversal' => ['../secret.txt'],
    'nested parent traversal' => ['evidence/../secret.txt'],
    'current dir segment' => ['./secret.txt'],
    'empty segment' => ['evidence//file.txt'],
    'windows drive' => ['C:foo.txt'],
    'windows drive backslash' => ['C:\\foo\\bar.txt'],
    'nul byte' => ["foo\0bar.txt"],
    'newline' => ["foo\nbar.txt"],
]);

it('rejects case-insensitive duplicate archive entries', function () {
    $zip = (new ZipBuilder)->addFromString('README.txt', 'first');

    expect(fn () => $zip->addFromString('readme.txt', 'second'))
        ->toThrow(RuntimeException::class, 'Duplicate archive entry path.');
});

it('streams files from disk with addFile and writes archives with toTempFile', function () {
    $sourcePath = tempnam(sys_get_temp_dir(), 'zip_src_');
    file_put_contents($sourcePath, 'streamed-file-contents');

    $archivePath = null;

    try {
        $archivePath = (new ZipBuilder)
            ->addFromString('manifest.txt', 'manifest')
            ->addFile('evidence/disk..file.txt', $sourcePath)
            ->toTempFile();

        expect(is_file($archivePath))->toBeTrue();

        $binary = file_get_contents($archivePath);
        expect($binary)->not->toBeFalse()
            ->and(str_starts_with((string) $binary, "PK\x03\x04"))->toBeTrue();

        if (class_exists(ZipArchive::class)) {
            $archive = new ZipArchive;
            expect($archive->open($archivePath))->toBeTrue();
            expect($archive->getFromName('manifest.txt'))->toBe('manifest')
                ->and($archive->getFromName('evidence/disk..file.txt'))->toBe('streamed-file-contents');
            $archive->close();
        }
    } finally {
        @unlink($sourcePath);
        if ($archivePath !== null) {
            @unlink($archivePath);
        }
    }
});

it('rejects non-existent source files in addFile', function () {
    expect(fn () => (new ZipBuilder)->addFile('evidence/missing.txt', '/nonexistent/path/missing.txt'))
        ->toThrow(RuntimeException::class);
});
