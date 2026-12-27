<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceMonthlyAward extends Model
{
    protected $fillable = ['month', 'prize_amount', 'prize_label', 'created_by'];

    protected $casts = ['month' => 'date', 'prize_amount' => 'integer'];

    public function winners(): HasMany
    {
        return $this->hasMany(AttendanceAwardWinner::class, 'award_id');
    }
}
