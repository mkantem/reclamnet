<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Outage extends Model
{
    public const CLASSIFICATIONS = [
        'provider_network' => 'Provider or network issue',
        'customer_equipment' => 'Customer equipment',
        'planned_maintenance' => 'Planned maintenance',
        'non_payment' => 'Non-payment suspension',
        'unknown' => 'Unknown',
        'other' => 'Other',
    ];

    protected $fillable = [
        'subscription_id', 'started_at', 'reported_at', 'restored_at', 'status', 'source', 'classification', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'reported_at' => 'datetime',
            'restored_at' => 'datetime',
        ];
    }

    public static function normalizeClassification(?string $classification): ?string
    {
        if ($classification === null) {
            return null;
        }

        $code = strtolower(trim($classification, " \t\n\r\f\v"));

        if ($code === 'network') {
            return 'provider_network';
        }

        return isset(self::CLASSIFICATIONS[$code]) ? $code : $classification;
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    public function evidence(): HasMany
    {
        return $this->hasMany(Evidence::class);
    }

    public function claimItems(): HasMany
    {
        return $this->hasMany(ClaimItem::class);
    }
}
