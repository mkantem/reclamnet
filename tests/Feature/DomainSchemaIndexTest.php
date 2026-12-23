<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('indexes every ownership foreign key', function (string $table, string $column) {
    $indexes = Schema::getIndexes($table);

    expect(collect($indexes)->contains(
        fn (array $index): bool => ($index['columns'][0] ?? null) === $column
    ))->toBeTrue();
})->with([
    ['households', 'user_id'],
    ['providers', 'household_id'],
    ['subscriptions', 'household_id'],
    ['subscriptions', 'provider_id'],
    ['outages', 'subscription_id'],
    ['contacts', 'outage_id'],
    ['evidence', 'outage_id'],
    ['claims', 'subscription_id'],
    ['claim_items', 'claim_id'],
    ['claim_items', 'outage_id'],
    ['monitor_checks', 'subscription_id'],
]);
