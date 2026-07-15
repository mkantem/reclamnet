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
