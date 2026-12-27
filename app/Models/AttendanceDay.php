<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceDay extends Model
{
    protected $fillable = [
        'user_id', 'work_date',
        'check_in_at', 'check_in_latitude', 'check_in_longitude', 'check_in_accuracy', 'check_in_distance',
        'check_out_at', 'check_out_latitude', 'check_out_longitude', 'check_out_accuracy', 'check_out_distance',
        'check_out_auto', 'late_minutes', 'overtime_minutes',
        'overtime_status', 'overtime_approved_minutes', 'overtime_decided_by', 'overtime_decided_at',
    ];

    protected $casts = [
        'work_date' => 'date',
        'check_in_at' => 'datetime',
        'check_out_at' => 'datetime',
        'check_out_auto' => 'boolean',
        'late_minutes' => 'integer',
        'overtime_minutes' => 'integer',
        'overtime_approved_minutes' => 'integer',
        'overtime_decided_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
