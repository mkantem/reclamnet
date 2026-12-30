<?php

namespace App\Console\Commands;

use App\Domain\Monitoring\UptimeMonitorService;
use App\Models\Subscription;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Throwable;

class CheckSubscriptionUptime extends Command
{
    protected $signature = 'monitor:check';

    protected $description = 'Run uptime checks for active subscriptions with monitoring enabled';

    public function handle(UptimeMonitorService $monitor): int
    {
        $checked = 0;
        $passed = 0;
        $failed = 0;

        Subscription::query()
            ->where('active', true)
            ->where('monitor_enabled', true)
            ->whereNotNull('monitor_url')
            ->where('monitor_url', '!=', '')
            ->chunkById(50, function (Collection $subscriptions) use ($monitor, &$checked, &$passed, &$failed): void {
                foreach ($subscriptions as $subscription) {
                    $checked++;

                    try {
                        $check = $monitor->checkSubscription($subscription);

                        if ($check->ok) {
                            $passed++;
                        } else {
                            $failed++;
                        }
                    } catch (Throwable $exception) {
                        $failed++;
                        report($exception);
                    }
                }
            });

        $this->info("Checked {$checked} subscription(s): {$passed} ok, {$failed} failed.");

        return self::SUCCESS;
    }
}
