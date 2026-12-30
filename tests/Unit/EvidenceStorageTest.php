<?php

use App\Services\EvidenceStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

it('stores permitted evidence with generated private filenames and metadata', function () {
    Storage::fake('evidence');

    $stored = app(EvidenceStorage::class)->store(UploadedFile::fake()->create('router.png', 10, 'image/png'));

    expect($stored)
        ->toHaveKeys(['original_name', 'stored_name', 'mime_type', 'size_bytes'])
        ->and($stored['original_name'])->toBe('router.png')
        ->and($stored['stored_name'])->toStartWith('outage-evidence/')
        ->and($stored['stored_name'])->not->toContain('router.png')
        ->and($stored['mime_type'])->toBe('image/png');
    Storage::disk('evidence')->assertExists($stored['stored_name']);
});

it('rejects an executable evidence upload', function () {
    Storage::fake('evidence');

    expect(fn () => app(EvidenceStorage::class)->store(UploadedFile::fake()->create('proof.exe', 10, 'application/x-msdownload')))
        ->toThrow(ValidationException::class);
});

it('rejects an empty zero-byte evidence upload', function () {
    Storage::fake('evidence');

    expect(fn () => app(EvidenceStorage::class)->store(UploadedFile::fake()->create('empty.png', 0, 'image/png')))
        ->toThrow(ValidationException::class);
});

it('sanitizes control characters, dot-only names, and overly long original filenames', function () {
    Storage::fake('evidence');
    $storage = app(EvidenceStorage::class);

    $controlName = $storage->store(UploadedFile::fake()->create("router\r\n\0shot.png", 10, 'image/png'));
    expect($controlName['original_name'])->toBe('routershot.png');

    $dotOnly = $storage->store(UploadedFile::fake()->create('...', 10, 'image/png'));
    expect($dotOnly['original_name'])->toBe('evidence.png');

    $longName = $storage->store(UploadedFile::fake()->create(str_repeat('a', 250).'.png', 10, 'image/png'));
    expect(mb_strlen($longName['original_name']))->toBeLessThanOrEqual(200)
        ->and(str_ends_with($longName['original_name'], '.png'))->toBeTrue();
});
