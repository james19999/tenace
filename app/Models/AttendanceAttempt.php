<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceAttempt extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id', 'work_date', 'kind', 'result', 'latitude', 'longitude', 'accuracy', 'distance',
        'ip_address', 'user_agent', 'created_at',
    ];

    protected $casts = ['work_date' => 'date', 'created_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
