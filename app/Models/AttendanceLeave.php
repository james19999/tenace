<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceLeave extends Model
{
    protected $fillable = ['user_id', 'starts_on', 'ends_on', 'reason', 'created_by'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
