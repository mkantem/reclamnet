<?php

namespace App\Console\Commands;

use App\Domain\Monitoring\UptimeMonitorService;
use App\Models\Subscription;
use Illuminate\Console\Command;

class CheckSubscriptionUptime extends Command
{
    protected $signature = 'monitor:check';

    protected $description = 'Run uptime checks for active subscriptions with monitoring enabled';

    public function handle(UptimeMonitorService $monitor): int
    {
        $subscriptions = Subscription::query()
            ->where('active', true)
            ->where('monitor_enabled', true)
            ->whereNotNull('monitor_url')
            ->where('monitor_url', '!=', '')
            ->get();

        $passed = 0;
        $failed = 0;

        foreach ($subscriptions as $subscription) {
            $check = $monitor->checkSubscription($subscription);

            if ($check->ok) {
                $passed++;
            } else {
                $failed++;
            }
        }

        $this->info("Checked {$subscriptions->count()} subscription(s): {$passed} ok, {$failed} failed.");

        return self::SUCCESS;
    }
}
