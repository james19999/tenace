<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

class AttendanceSetting extends Model
{
    protected $fillable = [
        'enabled', 'enabled_since', 'workplace_latitude', 'workplace_longitude', 'radius_meters', 'max_accuracy_meters',
        'work_start', 'work_end', 'late_tolerance_minutes', 'overtime_divisor', 'working_days_per_month', 'updated_by',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'enabled_since' => 'date',
        'workplace_latitude' => 'float',
        'workplace_longitude' => 'float',
        'radius_meters' => 'integer',
        'max_accuracy_meters' => 'integer',
        'late_tolerance_minutes' => 'integer',
        'overtime_divisor' => 'integer',
        'working_days_per_month' => 'integer',
    ];

    public static function current(): self
    {
        try {
            return static::query()->orderBy('id')->first() ?? static::query()->create(static::defaults())->refresh();
        } catch (QueryException) {
            // Table not migrated yet: behave as switched off instead of breaking every page.
            return (new static())->forceFill(static::defaults());
        }
    }

    public static function defaults(): array
    {
        return [
            'enabled' => false,
            'workplace_latitude' => 6.2081905,
            'workplace_longitude' => 1.1883556,
            'radius_meters' => 200,
            'max_accuracy_meters' => 100,
            'work_start' => '09:00',
            'work_end' => '19:00',
            'late_tolerance_minutes' => 10,
            'overtime_divisor' => 4,
            'working_days_per_month' => 26,
        ];
    }
}
