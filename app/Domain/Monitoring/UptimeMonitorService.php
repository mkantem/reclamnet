<?php

namespace App\Domain\Monitoring;

use App\Models\MonitorCheck;
use App\Models\Outage;
use App\Models\Subscription;
use App\Support\MonitorUrlValidator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

final class UptimeMonitorService
{
    private const CONSECUTIVE_FAILURES_TO_OPEN = 2;

    private const BLOCKED_URL_ERROR = 'Blocked unsafe or non-public monitor URL.';

    private const MAX_RESPONSE_BYTES = 1_048_576;

    /**
     * @param  (callable(string): list<string>)|null  $dnsResolver
     */
    public function checkSubscription(
        Subscription $subscription,
        ?CarbonImmutable $now = null,
        ?callable $dnsResolver = null,
    ): MonitorCheck {
        $checkedAt = $now ?? CarbonImmutable::now();
        $url = trim((string) ($subscription->monitor_url ?? ''));
        $target = MonitorUrlValidator::resolveSafeTarget($url, $dnsResolver);

        if ($target === null) {
            return MonitorCheck::create([
                'subscription_id' => $subscription->id,
                'checked_at' => $checkedAt,
                'ok' => false,
                'status_code' => null,
                'latency_ms' => null,
                'error' => self::BLOCKED_URL_ERROR,
            ]);
        }

        $ok = false;
        $statusCode = null;
        $latencyMs = null;
        $error = null;
        $startedNs = hrtime(true);

        try {
            $request = Http::connectTimeout(3)
                ->timeout(5)
                ->withoutRedirecting()
                ->withHeaders(['User-Agent' => 'ConnectionRecordMonitor/1.0']);

            $curlOptions = $this->buildCurlOptions($target['host'], $target['port'], $target['ips'][0]);

            if ($curlOptions !== []) {
                $request = $request->withOptions(['curl' => $curlOptions]);
            }

            $response = $request->get($target['url']);

            $latencyMs = (int) round((hrtime(true) - $startedNs) / 1_000_000);
            $statusCode = $response->status();
            $ok = $statusCode >= 200 && $statusCode < 400;

            if (! $ok) {
                $error = "HTTP {$statusCode}";
            }
        } catch (Throwable $exception) {
            $latencyMs = (int) round((hrtime(true) - $startedNs) / 1_000_000);
            $error = $this->classifyException($exception);
        }

        $check = MonitorCheck::create([
            'subscription_id' => $subscription->id,
            'checked_at' => $checkedAt,
            'ok' => $ok,
            'status_code' => $statusCode,
            'latency_ms' => $latencyMs,
            'error' => $error,
        ]);

        $this->reconcileOutageState($subscription, $check, $checkedAt);

        return $check;
    }

    /**
     * @return array<int, mixed>
     */
    private function buildCurlOptions(string $host, int $port, string $pinnedIp): array
    {
        $options = [];
        $formattedIp = str_contains($pinnedIp, ':') ? "[{$pinnedIp}]" : $pinnedIp;

        if (defined('CURLOPT_RESOLVE') && filter_var($host, FILTER_VALIDATE_IP) === false) {
            $options[CURLOPT_RESOLVE] = ["{$host}:{$port}:{$formattedIp}"];
        }

        if (defined('CURLOPT_PROTOCOLS') && defined('CURLPROTO_HTTP') && defined('CURLPROTO_HTTPS')) {
            $options[CURLOPT_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
        }

        if (defined('CURLOPT_MAXFILESIZE')) {
            $options[CURLOPT_MAXFILESIZE] = self::MAX_RESPONSE_BYTES;
        }

        return $options;
    }

    private function classifyException(Throwable $exception): string
    {
        $message = strtolower($exception->getMessage());

        if (
            str_contains($message, 'timed out')
            || str_contains($message, 'timeout')
            || str_contains($message, 'curl error 28')
        ) {
            return 'Connection timed out.';
        }

        if (
            str_contains($message, 'ssl')
            || str_contains($message, 'tls')
            || str_contains($message, 'certificate')
            || str_contains($message, 'curl error 35')
            || str_contains($message, 'curl error 51')
            || str_contains($message, 'curl error 58')
            || str_contains($message, 'curl error 60')
        ) {
            return 'TLS/SSL verification failed.';
        }

        if (
            str_contains($message, 'maximum file size exceeded')
            || str_contains($message, 'curl error 63')
        ) {
            return 'Response exceeded size limit.';
        }

        return 'Connection failed.';
    }

    private function reconcileOutageState(
        Subscription $subscription,
        MonitorCheck $latestCheck,
        CarbonImmutable $checkedAt,
    ): void {
        DB::transaction(function () use ($subscription, $latestCheck, $checkedAt): void {
            $lockedSubscription = Subscription::query()
                ->whereKey($subscription->id)
                ->lockForUpdate()
                ->first();

            if ($lockedSubscription === null) {
                return;
            }

            if ($latestCheck->ok) {
                $openMonitorOutages = $lockedSubscription->outages()
                    ->where('source', 'monitor')
                    ->whereNull('restored_at')
                    ->orderBy('started_at')
                    ->get();

                foreach ($openMonitorOutages as $openMonitorOutage) {
                    $restoredAt = $checkedAt->lessThan($openMonitorOutage->started_at)
                        ? CarbonImmutable::instance($openMonitorOutage->started_at)
                        : $checkedAt;

                    $openMonitorOutage->update([
                        'restored_at' => $restoredAt,
                        'status' => 'restored',
                    ]);
                }

                return;
            }

            $hasOpenOutage = $lockedSubscription->outages()
                ->where(function ($query): void {
                    $query->whereNull('restored_at')
                        ->orWhereIn('status', ['open', 'active']);
                })
                ->exists();

            if ($hasOpenOutage) {
                return;
            }

            $recentChecks = $lockedSubscription->monitorChecks()
                ->where(function ($query): void {
                    $query->whereNull('error')
                        ->orWhere('error', '!=', self::BLOCKED_URL_ERROR);
                })
                ->latest('checked_at')
                ->latest('id')
                ->limit(self::CONSECUTIVE_FAILURES_TO_OPEN)
                ->get();

            if (
                $recentChecks->count() < self::CONSECUTIVE_FAILURES_TO_OPEN
                || $recentChecks->contains(fn (MonitorCheck $check): bool => $check->ok)
            ) {
                return;
            }

            $firstFailureAt = $recentChecks->last()->checked_at;

            Outage::create([
                'subscription_id' => $lockedSubscription->id,
                'started_at' => $firstFailureAt,
                'status' => 'open',
                'source' => 'monitor',
                'classification' => 'provider_network',
                'notes' => 'Automatically opened after '.self::CONSECUTIVE_FAILURES_TO_OPEN.' consecutive failed uptime checks.',
            ]);
        });
    }
}
