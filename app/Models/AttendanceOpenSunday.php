<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceOpenSunday extends Model
{
    protected $fillable = ['work_date', 'created_by'];

    protected $casts = ['work_date' => 'date'];

}
