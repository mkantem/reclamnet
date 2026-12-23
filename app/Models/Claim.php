<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Claim extends Model
{
    /** @var array<string, string> */
    public const STATUSES = [
        'draft' => 'Draft',
        'submitted' => 'Submitted',
        'under_review' => 'Under review',
        'partially_approved' => 'Partially approved',
        'approved' => 'Approved',
        'applied' => 'Applied to bill',
        'rejected' => 'Rejected',
    ];

    protected $fillable = [
        'subscription_id', 'period_start', 'period_end', 'status', 'requested_at', 'submitted_at',
        'provider_reference', 'requested_minor', 'approved_minor', 'applied_minor', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'datetime',
            'period_end' => 'datetime',
            'requested_at' => 'datetime',
            'submitted_at' => 'datetime',
            'requested_minor' => 'integer',
            'approved_minor' => 'integer',
            'applied_minor' => 'integer',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ClaimItem::class);
    }
}
