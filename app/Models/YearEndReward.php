<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class YearEndReward extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'campaign_year' => 'integer',
        'envelope_amount' => 'integer',
        'has_food_package' => 'boolean',
        'has_retreat' => 'boolean',
        'has_leave' => 'boolean',
        'validated_at' => 'datetime',
        'envelope_delivered_at' => 'datetime',
        'food_delivered_at' => 'datetime',
        'retreat_confirmed_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function isValidated(): bool
    {
        return $this->validated_at !== null;
    }

    public function hasAnyDelivery(): bool
    {
        return $this->envelope_delivered_at !== null
            || $this->food_delivered_at !== null
            || $this->retreat_confirmed_at !== null;
    }
}
