<?php

namespace App\Domain\Monitoring;

use App\Models\MonitorCheck;
use App\Models\Outage;
use App\Models\Subscription;
use App\Support\MonitorUrlValidator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Throwable;

final class UptimeMonitorService
{
    private const CONSECUTIVE_FAILURES_TO_OPEN = 2;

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

        if (! MonitorUrlValidator::isSafePublicUrl($url, $dnsResolver)) {
            return MonitorCheck::create([
                'subscription_id' => $subscription->id,
                'checked_at' => $checkedAt,
                'ok' => false,
                'status_code' => null,
                'latency_ms' => null,
                'error' => 'Blocked unsafe or non-public monitor URL.',
            ]);
        }

        $ok = false;
        $statusCode = null;
        $latencyMs = null;
        $error = null;
        $startedNs = hrtime(true);

        try {
            $response = Http::timeout(5)
                ->withoutRedirecting()
                ->withHeaders(['User-Agent' => 'ConnectionRecordMonitor/1.0'])
                ->get($url);

            $latencyMs = (int) round((hrtime(true) - $startedNs) / 1_000_000);
            $statusCode = $response->status();
            $ok = $statusCode >= 200 && $statusCode < 400;

            if (! $ok) {
                $error = "HTTP {$statusCode}";
            }
        } catch (Throwable $exception) {
            $latencyMs = (int) round((hrtime(true) - $startedNs) / 1_000_000);
            $error = mb_substr($exception->getMessage(), 0, 500);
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

    private function reconcileOutageState(
        Subscription $subscription,
        MonitorCheck $latestCheck,
        CarbonImmutable $checkedAt,
    ): void {
        if ($latestCheck->ok) {
            $openMonitorOutage = $subscription->outages()
                ->where('source', 'monitor')
                ->whereNull('restored_at')
                ->latest('started_at')
                ->first();

            if ($openMonitorOutage !== null) {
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

        $hasOpenOutage = $subscription->outages()
            ->where(function ($query): void {
                $query->whereNull('restored_at')
                    ->orWhereIn('status', ['open', 'active']);
            })
            ->exists();

        if ($hasOpenOutage) {
            return;
        }

        $recentChecks = $subscription->monitorChecks()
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
            'subscription_id' => $subscription->id,
            'started_at' => $firstFailureAt,
            'status' => 'open',
            'source' => 'monitor',
            'classification' => 'provider_network',
            'notes' => 'Automatically opened after '.self::CONSECUTIVE_FAILURES_TO_OPEN.' consecutive failed uptime checks.',
        ]);
    }
}
