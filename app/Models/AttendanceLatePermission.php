<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceLatePermission extends Model
{
    protected $fillable = ['user_id', 'work_date', 'arrive_by', 'reason', 'status', 'decided_by', 'decided_at'];

    protected $casts = ['work_date' => 'date', 'decided_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
