@if($order->date_order && \Carbon\Carbon::parse($order->date_order)->isAfter(today()))
    <span class="order-scheduled-marker" title="Commande planifiée pour le {{ \Carbon\Carbon::parse($order->date_order)->format('d/m/Y') }}">
        <span class="material-icons" aria-hidden="true">event</span>
        Planifiée · {{ \Carbon\Carbon::parse($order->date_order)->locale('fr')->isoFormat('ddd D MMM') }}
    </span>
@endif
