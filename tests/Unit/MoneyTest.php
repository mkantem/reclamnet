<?php

use App\Support\Money;

it('normalizes currency codes', function () {
    expect(Money::normalizeCurrency(" \txOf\n"))->toBe('XOF');
});

it('formats signed integer minor units exactly', function (int|string $minor, string $currency, string $formatted) {
    expect(Money::format($minor, $currency))->toBe($formatted);
})->with([
    'zero decimals' => [15000, ' xof ', '15,000 XOF'],
    'two decimals' => [1999, 'uSd', '19.99 USD'],
    'negative amount below one major unit' => [-1, 'USD', '-0.01 USD'],
    'three decimals' => [1, 'KWD', '0.001 KWD'],
    'four decimals' => [12345, 'CLF', '1.2345 CLF'],
    'above exact float range' => [9007199254740993, 'XOF', '9,007,199,254,740,993 XOF'],
    'above PHP integer range' => ['18446744073709551617', 'USD', '184,467,440,737,095,516.17 USD'],
    'signed and padded digit string' => ['-00012345', 'EUR', '-123.45 EUR'],
    'negative zero' => ['-000', 'EUR', '0.00 EUR'],
    'unsupported code' => [12345, 'zzz', '12,345 ZZZ (minor units)'],
    'ISO code without minor-unit precision' => [12345, 'XAU', '12,345 XAU (minor units)'],
]);

it('rejects strings that do not contain integer minor units', function () {
    expect(fn () => Money::format('1.23', 'USD'))->toThrow(InvalidArgumentException::class);
});
