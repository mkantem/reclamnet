<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contact extends Model
{
    protected $attributes = [
        'contacted' => true,
    ];

    protected $fillable = [
        'outage_id', 'occurred_at', 'channel', 'contacted', 'ticket_reference', 'summary',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'contacted' => 'boolean',
        ];
    }

    public function outage(): BelongsTo
    {
        return $this->belongsTo(Outage::class);
    }
}
