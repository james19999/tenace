<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceAwardWinner extends Model
{
    protected $fillable = ['award_id', 'user_id', 'share_amount', 'absences', 'late_minutes'];

    protected $casts = ['share_amount' => 'integer', 'absences' => 'integer', 'late_minutes' => 'integer'];

    public function award(): BelongsTo
    {
        return $this->belongsTo(AttendanceMonthlyAward::class, 'award_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
