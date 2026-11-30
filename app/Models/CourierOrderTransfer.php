<?php

namespace App\Models;

use App\Models\Orders\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourierOrderTransfer extends Model
{
    protected $fillable = [
        'order_id', 'from_courier_id', 'to_courier_id', 'initiated_by',
        'destination_latitude', 'destination_longitude', 'recipient_latitude',
        'recipient_longitude', 'distance_meters', 'reason', 'transferred_at',
    ];

    protected $casts = [
        'destination_latitude' => 'float',
        'destination_longitude' => 'float',
        'recipient_latitude' => 'float',
        'recipient_longitude' => 'float',
        'distance_meters' => 'integer',
        'transferred_at' => 'datetime',
    ];

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function fromCourier(): BelongsTo { return $this->belongsTo(User::class, 'from_courier_id'); }
    public function toCourier(): BelongsTo { return $this->belongsTo(User::class, 'to_courier_id'); }
    public function initiator(): BelongsTo { return $this->belongsTo(User::class, 'initiated_by'); }
}
