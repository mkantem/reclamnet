<?php

namespace App\Support;

final class MonitorUrlValidator
{
    /** @var list<int> */
    private const ALLOWED_PORTS = [80, 443];

    /** @var list<string> */
    private const NON_GLOBAL_CIDRS = [
        '100.64.0.0/10',
        '224.0.0.0/4',
        '198.18.0.0/15',
        '192.0.0.0/24',
        '240.0.0.0/4',
        '64:ff9b::/96',
        '64:ff9b:1::/48',
        '100::/64',
        '2002::/16',
        'ff00::/8',
    ];

    /**
     * @param  (callable(string): list<string>)|null  $resolver
     */
    public static function isSafePublicUrl(?string $url, ?callable $resolver = null): bool
    {
        return self::resolveSafeTarget($url, $resolver) !== null;
    }

    /**
     * @param  (callable(string): list<string>)|null  $resolver
     * @return array{url: string, host: string, port: int, ips: list<string>}|null
     */
    public static function resolveSafeTarget(?string $url, ?callable $resolver = null): ?array
    {
        if ($url === null) {
            return null;
        }

        $trimmed = trim($url);

        if ($trimmed === '' || preg_match('/[\x00-\x1F\x7F\s\\\\]/', $trimmed) === 1) {
            return null;
        }

        $parts = parse_url($trimmed);

        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $port = isset($parts['port']) ? (int) $parts['port'] : ($scheme === 'https' ? 443 : 80);

        if (! in_array($port, self::ALLOWED_PORTS, true)) {
            return null;
        }

        $host = rtrim(strtolower(trim((string) ($parts['host'] ?? ''), '[]')), '.');

        if ($host === '') {
            return null;
        }

        if (
            $host === 'localhost'
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')
        ) {
            return null;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            if (! self::isPublicIp($host)) {
                return null;
            }

            return [
                'url' => $trimmed,
                'host' => $host,
                'port' => $port,
                'ips' => [$host],
            ];
        }

        $resolved = $resolver !== null ? $resolver($host) : self::resolveHostIps($host);
        $ips = array_values(array_unique(array_filter($resolved, 'is_string')));

        if ($ips === []) {
            return null;
        }

        foreach ($ips as $ip) {
            if (! self::isPublicIp($ip)) {
                return null;
            }
        }

        return [
            'url' => $trimmed,
            'host' => $host,
            'port' => $port,
            'ips' => $ips,
        ];
    }

    public static function isPublicIp(string $ip): bool
    {
        if (filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE | FILTER_FLAG_GLOBAL_RANGE,
        ) === false) {
            return false;
        }

        $ipBinary = @inet_pton($ip);

        if ($ipBinary === false) {
            return false;
        }

        foreach (self::NON_GLOBAL_CIDRS as $cidr) {
            if (self::ipInCidr($ipBinary, $cidr)) {
                return false;
            }
        }

        return true;
    }

    private static function ipInCidr(string $ipBinary, string $cidr): bool
    {
        [$subnet, $prefixLength] = explode('/', $cidr, 2);
        $subnetBinary = @inet_pton($subnet);

        if ($subnetBinary === false || strlen($ipBinary) !== strlen($subnetBinary)) {
            return false;
        }

        $bits = (int) $prefixLength;
        $fullBytes = intdiv($bits, 8);
        $remainingBits = $bits % 8;

        if ($fullBytes > 0 && substr($ipBinary, 0, $fullBytes) !== substr($subnetBinary, 0, $fullBytes)) {
            return false;
        }

        if ($remainingBits === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $remainingBits)) & 0xFF;

        return (ord($ipBinary[$fullBytes]) & $mask) === (ord($subnetBinary[$fullBytes]) & $mask);
    }

    /** @return list<string> */
    private static function resolveHostIps(string $host): array
    {
        $ips = [];

        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                if (isset($record['ip']) && is_string($record['ip'])) {
                    $ips[] = $record['ip'];
                }
                if (isset($record['ipv6']) && is_string($record['ipv6'])) {
                    $ips[] = $record['ipv6'];
                }
            }
        }

        if ($ips === []) {
            $ipv4 = @gethostbynamel($host);
            if (is_array($ipv4)) {
                $ips = array_values(array_filter($ipv4, 'is_string'));
            }
        }

        return array_values(array_unique($ips));
    }
}
