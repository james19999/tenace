<?php

namespace App\Notifications;

use App\Models\CourierOrderTransfer;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CourierOrderTransferredNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly CourierOrderTransfer $transfer, private readonly bool $recipient)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $order = $this->transfer->order;
        return [
            'module' => 'courier_order_transfer',
            'title' => $this->recipient ? 'Nouvelle commande transférée' : 'Commande transférée',
            'message' => $this->recipient
                ? 'La commande '.($order?->code ?: '#'.$this->transfer->order_id).' t’a été transférée.'.($this->transfer->distance_meters !== null ? ' Distance estimée jusqu’au client : '.number_format($this->transfer->distance_meters / 1000, 1, ',', ' ').' km.' : '')
                : 'La commande '.($order?->code ?: '#'.$this->transfer->order_id).' a été transférée à '.$this->transfer->toCourier?->name.'. Motif : '.$this->transfer->reason,
            'url' => $this->recipient
                ? route('livrableshow', $this->transfer->order_id)
                : route('authlivrable', $this->transfer->from_courier_id),
            'icon' => 'swap_horiz',
            'order_id' => (int) $this->transfer->order_id,
            'transfer_id' => (int) $this->transfer->id,
        ];
    }
}
