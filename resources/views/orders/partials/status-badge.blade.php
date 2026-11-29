@if ($order->status === 'ordered' && $order->date_order && \Carbon\Carbon::parse($order->date_order)->isFuture())
    <span class="badge orders-status orders-status-scheduled" title="Prévue le {{ \Carbon\Carbon::parse($order->date_order)->format('d/m/Y') }}">Planifiée · {{ \Carbon\Carbon::parse($order->date_order)->format('d/m') }}</span>
@elseif ($order->status === 'ordered' && $order->delivery_waiting)
    <span class="badge orders-status orders-status-waiting">En attente</span>
@elseif ($order->status === 'ordered')
    <span class="badge orders-status orders-status-progress">En cours</span>
@elseif ($order->status === 'delivered')
    <span class="badge orders-status orders-status-delivered">Livrée</span>
@elseif ($order->status === 'canceled')
    <span class="badge orders-status orders-status-canceled">Annulée</span>
@else
    <span class="badge orders-status orders-status-other">{{ $order->status ?: 'Statut inconnu' }}</span>
@endif
