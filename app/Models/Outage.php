<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Outage extends Model
{
    protected $fillable = [
        'subscription_id', 'started_at', 'restored_at', 'status', 'source', 'classification', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'restored_at' => 'datetime',
        ];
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
