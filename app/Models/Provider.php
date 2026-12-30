<?php

namespace App\Models;

use App\Domain\Policies\ProviderPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Provider extends Model
{
    protected $fillable = [
        'household_id', 'name', 'country_code', 'website', 'contacts', 'office',
        'complaint_channels', 'ticket_pattern', 'response_target_minutes',
        'restoration_target_minutes', 'claim_instructions', 'required_evidence', 'policy',
    ];

    protected function casts(): array
    {
        return [
            'contacts' => 'array',
            'office' => 'array',
            'complaint_channels' => 'array',
            'required_evidence' => 'array',
            'policy' => 'array',
        ];
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function policyDefinition(): ProviderPolicy
    {
        return ProviderPolicy::fromArray(is_array($this->policy) ? $this->policy : []);
    }
}
