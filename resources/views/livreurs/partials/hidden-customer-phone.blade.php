@if($hasPhone)
    <span class="courier-hidden-phone" title="Prends la commande pour voir le numéro">
        <span class="courier-hidden-phone__digits" aria-hidden="true">+228 90 12 34 56</span>
        <span class="courier-hidden-phone__note"><span class="material-icons" aria-hidden="true">lock</span>Numéro visible après avoir pris la commande</span>
    </span>
    @once
        <style>
            .courier-hidden-phone{display:flex;flex-direction:column;gap:2px}
            .courier-hidden-phone__digits{filter:blur(6px);user-select:none;pointer-events:none;color:#292d38;font-weight:700;letter-spacing:.04em}
            .courier-hidden-phone__note{display:inline-flex;align-items:center;gap:4px;color:#851b1b;font-size:12px;font-weight:700}
            .courier-hidden-phone__note .material-icons{font-size:14px}
        </style>
    @endonce
@else
    <span>Téléphone non renseigné</span>
@endif
