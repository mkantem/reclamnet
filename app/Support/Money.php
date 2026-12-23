<?php

namespace App\Support;

use InvalidArgumentException;

final class Money
{
    public static function normalizeCurrency(string $currency): string
    {
        return strtoupper(trim($currency));
    }

    public static function supportsCurrency(string $currency): bool
    {
        return self::fractionDigits(self::normalizeCurrency($currency)) !== null;
    }

    public static function format(int|string $minor, string $currency): string
    {
        if (! preg_match('/\A([+-]?)([0-9]+)\z/', (string) $minor, $parts)) {
            throw new InvalidArgumentException('The amount must be an integer in minor units.');
        }

        $currency = self::normalizeCurrency($currency);
        $decimals = self::fractionDigits($currency);
        $digits = ltrim($parts[2], '0') ?: '0';
        $sign = $parts[1] === '-' && $digits !== '0' ? '-' : '';
        $whole = $digits;
        $fraction = '';

        if ($decimals > 0) {
            $digits = str_pad($digits, $decimals + 1, '0', STR_PAD_LEFT);
            $whole = substr($digits, 0, -$decimals);
            $fraction = '.'.substr($digits, -$decimals);
        }

        $grouped = strrev(implode(',', str_split(strrev($whole), 3)));
        $amount = $sign.$grouped.$fraction;

        if ($decimals === null) {
            return trim($amount.' '.$currency).' (minor units)';
        }

        return $amount.' '.$currency;
    }

    private static function fractionDigits(string $currency): ?int
    {
        return match ($currency) {
            'BIF', 'CLP', 'DJF', 'GNF', 'ISK', 'JPY', 'KMF', 'KRW', 'PYG', 'RWF',
            'UGX', 'UYI', 'VND', 'VUV', 'XAF', 'XOF', 'XPF' => 0,
            'AED', 'AFN', 'ALL', 'AMD', 'AOA', 'ARS', 'AUD', 'AWG', 'AZN', 'BAM',
            'BBD', 'BDT', 'BMD', 'BND', 'BOB', 'BOV', 'BRL', 'BSD', 'BTN', 'BWP',
            'BYN', 'BZD', 'CAD', 'CDF', 'CHE', 'CHF', 'CHW', 'CNY', 'COP', 'COU',
            'CRC', 'CUP', 'CVE', 'CZK', 'DKK', 'DOP', 'DZD', 'EGP', 'ERN', 'ETB',
            'EUR', 'FJD', 'FKP', 'GBP', 'GEL', 'GHS', 'GIP', 'GMD', 'GTQ', 'GYD',
            'HKD', 'HNL', 'HTG', 'HUF', 'IDR', 'ILS', 'INR', 'IRR', 'JMD', 'KES',
            'KGS', 'KHR', 'KPW', 'KYD', 'KZT', 'LAK', 'LBP', 'LKR', 'LRD', 'LSL',
            'MAD', 'MDL', 'MGA', 'MKD', 'MMK', 'MNT', 'MOP', 'MRU', 'MUR', 'MVR',
            'MWK', 'MXN', 'MXV', 'MYR', 'MZN', 'NAD', 'NGN', 'NIO', 'NOK', 'NPR',
            'NZD', 'PAB', 'PEN', 'PGK', 'PHP', 'PKR', 'PLN', 'QAR', 'RON', 'RSD',
            'RUB', 'SAR', 'SBD', 'SCR', 'SDG', 'SEK', 'SGD', 'SHP', 'SLE', 'SOS',
            'SRD', 'SSP', 'STN', 'SVC', 'SYP', 'SZL', 'THB', 'TJS', 'TMT', 'TOP',
            'TRY', 'TTD', 'TWD', 'TZS', 'UAH', 'USD', 'USN', 'UYU', 'UZS', 'VED',
            'VES', 'WST', 'XAD', 'XCD', 'XCG', 'YER', 'ZAR', 'ZMW', 'ZWG' => 2,
            'BHD', 'IQD', 'JOD', 'KWD', 'LYD', 'OMR', 'TND' => 3,
            'CLF', 'UYW' => 4,
            default => null,
        };
    }
}
