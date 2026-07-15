<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    protected $fillable = [
        'household_id', 'provider_id', 'name', 'account_reference', 'monthly_price_minor',
        'currency', 'billing_cycle', 'billing_anchor_day', 'time_zone', 'active',
        'monitor_url', 'monitor_enabled',
    ];

    protected function casts(): array
    {
        return [
            'monthly_price_minor' => 'integer',
            'billing_anchor_day' => 'integer',
            'active' => 'boolean',
            'monitor_enabled' => 'boolean',
        ];
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function outages(): HasMany
    {
        return $this->hasMany(Outage::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    public function monitorChecks(): HasMany
    {
        return $this->hasMany(MonitorCheck::class);
    }
}
