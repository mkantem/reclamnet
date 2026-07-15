<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClaimItem extends Model
{
    protected $fillable = [
        'claim_id', 'outage_id', 'eligible_minutes', 'requested_minor', 'approved_minutes', 'approved_minor',
    ];

    protected function casts(): array
    {
        return [
            'eligible_minutes' => 'integer',
            'requested_minor' => 'integer',
            'approved_minutes' => 'integer',
            'approved_minor' => 'integer',
        ];
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class);
    }

    public function outage(): BelongsTo
    {
        return $this->belongsTo(Outage::class);
    }
}
