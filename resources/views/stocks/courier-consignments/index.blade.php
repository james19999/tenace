@extends('layouts.admin')

@section('content')
@php
    $qty = fn ($value) => rtrim(rtrim(number_format((float) $value, 3, ',', ' '), '0'), ',');
    $money = fn ($value) => number_format((int) $value, 0, ',', ' ');
    $tabLabels = [
        'en-cours' => [$isCourier ? 'Mes tournées en cours' : 'Tournées en cours', 'local_shipping', $stats['open']],
        'consigner' => ['Nouvelle consignation', 'add_box', null],
        'historique' => ['Historique', 'history', $stats['closed']],
    ];
@endphp
<main class="container-fluid courier-consignment-page">
    <header class="cc-hero"><div><span class="cc-kicker">TENACOS · STOCK ET LIVRAISON</span><h1>{{ $isCourier ? 'Ma tournée' : 'Consignation des livreurs' }}</h1><p>{{ $isCourier ? 'Suis les produits qui te sont confiés, tes ventes et l’argent à remettre à la boutique.' : 'Le matin : confier le stock. En journée : les ventes se mettent à jour seules. Le soir : compter le retour, encaisser et clôturer.' }}</p></div>@if($shop)<span class="cc-location">Boutique · {{ $shop->name }}</span>@endif</header>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if(!$isCourier && !$shop)<div class="alert alert-warning">Aucune boutique active n’est affectée à ton compte. Demande à l’administration de définir ta boutique principale ou de te désigner comme responsable boutique.</div>@endif

    <section class="cc-stats" aria-label="Résumé">
        <article><span class="material-icons" aria-hidden="true">local_shipping</span><div><small>Tournées en cours</small><strong>{{ $stats['open'] }}</strong></div></article>
        @unless($isCourier)<article><span class="material-icons" aria-hidden="true">today</span><div><small>Livreurs sortis aujourd’hui</small><strong>{{ $stats['couriers_today'] }}</strong></div></article>@endunless
        <article><span class="material-icons" aria-hidden="true">inventory_2</span><div><small>Unités encore chez {{ $isCourier ? 'toi' : 'les livreurs' }}</small><strong>{{ $qty($stats['units_out']) }}</strong></div></article>
        <article class="is-money"><span class="material-icons" aria-hidden="true">payments</span><div><small>Argent à remettre</small><strong>{{ $money($stats['cash_due']) }} F</strong></div></article>
    </section>

    @if($stats['stale'] > 0)
        <div class="cc-stale-alert"><span class="material-icons" aria-hidden="true">warning</span><div><strong>{{ $stats['stale'] }} tournée(s) des jours précédents ne sont pas clôturées.</strong><p>{{ $isCourier ? 'Demande au responsable boutique de les clôturer avec toi.' : 'Tant qu’une tournée n’est pas clôturée, son reste reste compté chez le livreur. Compte le stock rendu puis clôture-la.' }}</p></div></div>
    @endif

    <nav class="cc-tabs" aria-label="Sections">
        @foreach($tabs as $key)
            <a href="{{ route('courier-consignments.index', ['vue' => $key]) }}" class="cc-tab {{ $tab === $key ? 'is-active' : '' }}" @if($tab === $key) aria-current="page" @endif>
                <span class="material-icons" aria-hidden="true">{{ $tabLabels[$key][1] }}</span>{{ $tabLabels[$key][0] }}@if($tabLabels[$key][2] !== null)<b>{{ $tabLabels[$key][2] }}</b>@endif
            </a>
        @endforeach
    </nav>

    @if($tab === 'consigner')
        <section class="cc-panel">
            <div class="cc-section-heading"><div><h2>Consigner ou réassortir un livreur</h2><p>Chaque consignation sort du stock boutique et entre dans le stock de tournée du livreur.</p></div></div>
            @if($couriers->isEmpty() || $products->isEmpty())<p class="cc-empty-inline">@if($couriers->isEmpty())Aucun livreur actif n’est disponible.@elseAucun produit n’a de stock disponible dans cette boutique.@endif</p>@else
                <form method="POST" action="{{ route('courier-consignments.assign') }}" class="cc-assignment-form">@csrf
                    <div class="cc-assign-layout">
                        <div class="cc-assign-main">
                            <section class="cc-step">
                                <header class="cc-step-head"><span class="cc-step-number">1</span><div><h3>Choisir le livreur</h3><p>Si le livreur a déjà une tournée ouverte aujourd’hui, les produits s’y ajoutent (réassort de midi).</p></div></header>
                                <div class="cc-courier-picker">
                                    <label class="cc-field" for="cc-courier-search">Rechercher
                                        <span class="cc-input-icon"><span class="material-icons" aria-hidden="true">search</span><input type="search" id="cc-courier-search" class="cc-courier-search" placeholder="Nom ou téléphone…" autocomplete="off" aria-controls="cc-courier-select"></span>
                                    </label>
                                    <label class="cc-field" for="cc-courier-select">Livreur à affecter
                                        <select id="cc-courier-select" name="courier_id" required>
                                            <option value="">Choisir un livreur</option>
                                            @foreach($couriers as $courier)
                                                <option value="{{ $courier->id }}" data-search="{{ mb_strtolower($courier->name.' '.$courier->phone) }}" @selected((string) old('courier_id') === (string) $courier->id)>{{ $courier->name }}{{ $courier->phone ? ' · '.$courier->phone : '' }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <small class="cc-courier-result" aria-live="polite">{{ $couriers->count() }} livreur(s) disponible(s)</small>
                                </div>
                            </section>

                            <section class="cc-step cc-product-picker">
                                <header class="cc-step-head"><span class="cc-step-number">2</span><div><h3>Produits à remettre</h3><p>Utilise + et − ou saisis la quantité. Le maximum est le stock de la boutique.</p></div>
                                    <span class="cc-input-icon cc-product-search-wrap"><span class="material-icons" aria-hidden="true">search</span><input type="search" class="cc-product-search" placeholder="Rechercher un produit…" aria-label="Rechercher un produit"></span>
                                </header>
                                <div class="cc-product-list">
                                    @foreach($products as $product)
                                        <div class="cc-product-row" data-product-name="{{ mb_strtolower($product->name) }}" data-product-label="{{ $product->name }}" data-price="{{ (int) $product->price }}">
                                            <input type="hidden" name="lines[{{ $loop->index }}][product_id]" value="{{ $product->id }}">
                                            <div class="cc-product-info"><strong>{{ $product->name }}</strong><span class="cc-product-meta">{{ number_format($product->price, 0, ',', ' ') }} F l’unité</span></div>
                                            <span class="cc-stock-badge {{ $product->shop_quantity <= 5 ? 'is-low' : '' }}">{{ number_format($product->shop_quantity, 0, ',', ' ') }} en boutique</span>
                                            <div class="cc-quantity" aria-label="Quantité à remettre pour {{ $product->name }}">
                                                <button type="button" class="cc-quantity-step" data-step="-1" aria-label="Retirer une unité">−</button>
                                                <input type="number" name="lines[{{ $loop->index }}][quantity]" min="0" max="{{ $product->shop_quantity }}" step="1" value="{{ (int) old('lines.'.$loop->index.'.quantity', 0) }}" inputmode="numeric" aria-label="Quantité de {{ $product->name }}">
                                                <button type="button" class="cc-quantity-step" data-step="1" aria-label="Ajouter une unité">+</button>
                                            </div>
                                        </div>
                                    @endforeach
                                    <p class="cc-no-products" hidden>Aucun produit ne correspond à cette recherche.</p>
                                </div>
                                <nav class="cc-product-pagination" aria-label="Pages des produits">
                                    <button type="button" class="cc-page-button cc-page-prev" disabled><span class="material-icons" aria-hidden="true">chevron_left</span>Précédent</button>
                                    <span class="cc-page-status" aria-live="polite"></span>
                                    <button type="button" class="cc-page-button cc-page-next">Suivant<span class="material-icons" aria-hidden="true">chevron_right</span></button>
                                </nav>
                            </section>
                        </div>

                        <aside class="cc-assign-aside">
                            <section class="cc-step cc-summary">
                                <header class="cc-step-head"><span class="cc-step-number">3</span><div><h3>Récapitulatif</h3><p>Vérifie avant de confirmer.</p></div></header>
                                <div class="cc-summary-courier"><span class="material-icons" aria-hidden="true">person</span><span data-summary-courier>Aucun livreur choisi</span></div>
                                <ul class="cc-summary-list" data-summary-list></ul>
                                <p class="cc-summary-empty" data-summary-empty>Aucun produit sélectionné.</p>
                                <dl class="cc-summary-totals">
                                    <div><dt>Produits</dt><dd><strong class="cc-selected-count">0</strong></dd></div>
                                    <div><dt>Unités</dt><dd data-summary-units>0</dd></div>
                                    <div class="is-total"><dt>Valeur de vente</dt><dd data-summary-value>0 F</dd></div>
                                </dl>
                                <label class="cc-field">Note facultative<textarea name="notes" rows="2" maxlength="1000" placeholder="Ex. Réassort de midi">{{ old('notes') }}</textarea></label>
                                <button class="btn btn-primary cc-submit-assignment" type="submit"><span class="cc-submit-label"><span class="material-icons" aria-hidden="true">check_circle</span>Confirmer la remise</span><span class="cc-submit-loading" hidden><span class="cc-spinner" aria-hidden="true"></span>Remise en cours…</span></button>
                            </section>
                        </aside>
                    </div>
                </form>
            @endif
        </section>
    @else
        <section class="cc-panel">
            <div class="cc-section-heading">
                <div><h2>{{ $tab === 'historique' ? 'Tournées clôturées' : ($isCourier ? 'Mes tournées en cours' : 'Tournées en cours') }}</h2><p>{{ $tab === 'historique' ? 'Les tournées terminées, avec leur bon de déconsignation.' : 'Regroupées par livreur. Les plus anciennes non clôturées sont signalées en orange.' }}</p></div>
                <span class="cc-run-count">{{ $totalRunCount }} tournée(s)</span>
            </div>
            @if(!$isCourier && $runs->count() > 1)
                <input type="search" class="cc-group-search" placeholder="Rechercher un livreur…" aria-label="Rechercher un livreur">
            @endif
            <div class="cc-run-list cc-courier-groups">
                @forelse($runs as $courierRuns)
                    @php
                        $groupCourier = $courierRuns->first()->courier;
                        $groupOutstanding = $courierRuns->sum(fn ($item) => max(0, (int) $item->cash_expected - (int) $item->cash_received));
                        $groupLeft = $courierRuns->sum(fn ($item) => $item->lines->sum(fn ($line) => max(0, (float) $line->quantity_assigned - (float) $line->quantity_sold - (float) $line->quantity_returned)));
                        $groupStale = $courierRuns->filter(fn ($item) => $item->status === 'open' && $item->run_date->lt(today()))->count();
                    @endphp
                    <details class="cc-courier-group {{ $groupStale ? 'has-stale' : '' }}" data-courier-name="{{ mb_strtolower($groupCourier->name) }}" @if($loop->first || $isCourier) open @endif>
                        <summary class="cc-courier-group-head">
                            <span class="cc-courier-group-icon material-icons" aria-hidden="true">{{ $tab === 'historique' ? 'task_alt' : 'local_shipping' }}</span>
                            <span class="cc-courier-group-name"><strong>{{ $groupCourier->name }}</strong><small>{{ $courierRuns->count() }} tournée(s)@if($groupStale) · <em>{{ $groupStale }} non clôturée(s) des jours précédents</em>@endif</small></span>
                            @if($tab !== 'historique')
                                <span class="cc-courier-group-balance"><small>Unités en main · À remettre</small><strong>{{ $qty($groupLeft) }} · {{ $money($groupOutstanding) }} F</strong></span>
                            @else
                                <span class="cc-courier-group-balance"><small>Dernière tournée</small><strong>{{ $courierRuns->first()->run_date->format('d/m/Y') }}</strong></span>
                            @endif
                            <span class="cc-courier-group-chevron material-icons" aria-hidden="true">expand_more</span>
                        </summary>
                        <div class="cc-courier-runs">
                        @foreach($courierRuns as $run)
                            @php
                                $soldValue = (int) round((float) $run->lines->sum(fn ($line) => (float) $line->quantity_sold * (int) $line->unit_price));
                                $cashExpected = (int) $run->cash_expected;
                                $outstandingCash = max(0, $cashExpected - (int) $run->cash_received);
                                $quantityLeft = (float) $run->lines->sum(fn ($line) => max(0, (float) $line->quantity_assigned - (float) $line->quantity_sold - (float) $line->quantity_returned));
                                $isStale = $run->status === 'open' && $run->run_date->lt(today());
                            @endphp
                            @if($run->status === 'closed')
                                <article class="cc-closed-row">
                                    <span class="material-icons" aria-hidden="true">receipt_long</span>
                                    <div><strong>Tournée du {{ $run->run_date->format('d/m/Y') }}</strong><small>{{ $run->reference }} · clôturée {{ $run->closed_at?->format('d/m/Y H:i') }}</small></div>
                                    <dl><div><dt>Confié</dt><dd>{{ $qty($run->lines->sum('quantity_assigned')) }}</dd></div><div><dt>Vendu</dt><dd>{{ $qty($run->lines->sum('quantity_sold')) }}</dd></div><div><dt>Rendu</dt><dd>{{ $qty($run->lines->sum('quantity_returned')) }}</dd></div><div><dt>Argent remis</dt><dd>{{ $money($run->cash_received) }} F</dd></div></dl>
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('courier-consignments.receipt',$run) }}">Voir le bon</a>
                                </article>
                            @else
                            <article class="cc-run-card {{ $isStale ? 'is-stale' : '' }}">
                                <header class="cc-run-header">
                                    <div class="cc-run-identity">
                                        <span class="cc-run-avatar material-icons" aria-hidden="true">receipt_long</span>
                                        <div class="cc-run-person">
                                            <span class="cc-reference">{{ $run->reference }}</span>
                                            <h3>Tournée du {{ $run->run_date->format('d/m/Y') }}</h3>
                                            <div class="cc-run-meta"><span>{{ $run->shop->name }}</span></div>
                                        </div>
                                    </div>
                                    <span class="cc-status {{ $isStale ? 'is-stale' : 'is-open' }}">{{ $isStale ? 'À clôturer · ouverte depuis '.$run->run_date->diffInDays(today()).' j' : 'En cours aujourd’hui' }}</span>
                                </header>
                                <div class="cc-totals">
                                    <div><span>Confiées</span><strong>{{ $qty($run->lines->sum('quantity_assigned')) }}</strong></div>
                                    <div><span>Vendues</span><strong>{{ $qty($run->lines->sum('quantity_sold')) }}</strong></div>
                                    <div><span>Encore en main</span><strong>{{ $qty($quantityLeft) }}</strong></div>
                                    <div class="cc-total-due"><span>Argent à remettre</span><strong>{{ $money($outstandingCash) }} F</strong></div>
                                </div>
                                <section class="cc-run-products">
                                    <div class="cc-run-subheading"><h4>Détail des produits</h4><span>{{ $run->lines->count() }} produit(s) · ventes {{ $money($soldValue) }} F</span></div>
                                    <div class="table-responsive"><table class="table cc-table cc-lines-table"><thead><tr><th>Produit</th><th>Confié</th><th>Vendu</th><th>Rendu</th><th>En main</th><th>Prix</th></tr></thead><tbody>@foreach($run->lines as $line)@php($lineLeft = max(0, (float)$line->quantity_assigned - (float)$line->quantity_sold - (float)$line->quantity_returned))<tr><td data-label="Produit" class="cc-td-name"><strong>{{ $line->product->name }}</strong></td><td data-label="Confié">{{ $qty($line->quantity_assigned) }}</td><td data-label="Vendu">{{ $qty($line->quantity_sold) }}</td><td data-label="Rendu">{{ $qty($line->quantity_returned) }}</td><td data-label="En main" class="{{ $lineLeft > 0 ? 'cc-left' : 'cc-left-zero' }}">{{ $qty($lineLeft) }}</td><td data-label="Prix" class="cc-td-price">{{ $money($line->unit_price) }} F</td></tr>@endforeach</tbody></table></div>
                                </section>
                                @if($isCourier)
                                    <div class="cc-courier-auto-note"><span class="material-icons" aria-hidden="true">sync</span><div><strong>Ventes mises à jour automatiquement</strong><p>Les quantités vendues et les espèces encaissées se mettent à jour à chaque livraison validée. Le responsable boutique vérifiera le stock rendu et confirmera la remise d’argent.</p></div></div>
                                @else
                        <details class="cc-settlement"><summary>Vérifier le retour et enregistrer la remise</summary>
                            <form method="POST" action="{{ route('courier-consignments.settle',$run) }}" class="cc-settlement-form">@csrf
                                <p class="cc-help">Les quantités vendues viennent automatiquement des commandes livrées. Compte le stock physiquement rendu et saisis les espèces réellement reçues.</p>
                                @foreach($run->lines as $line)
                                    @php($remainingProduct=max(0,(float)$line->quantity_assigned-(float)$line->quantity_sold-(float)$line->quantity_returned))
                                    <div class="cc-settlement-line"><div><strong>{{ $line->product->name }}</strong><small>Confié : {{ number_format((float)$line->quantity_assigned,0,',',' ') }} · vendu automatiquement : {{ number_format((float)$line->quantity_sold,0,',',' ') }} · retour attendu : {{ number_format($remainingProduct,0,',',' ') }}</small></div><input type="hidden" name="returned[{{ $loop->index }}][product_id]" value="{{ $line->product_id }}"><label>Quantité physiquement rendue<input class="cc-return-input" type="number" name="returned[{{ $loop->index }}][quantity]" min="0" max="{{ (int)$remainingProduct }}" step="1" inputmode="numeric" value="{{ (int)$remainingProduct }}"></label></div>
                                @endforeach
                                <div class="cc-settlement-actions"><label class="cc-field">Espèces des ventes de produits remises maintenant (F CFA)<input class="cc-cash-input" type="number" name="cash_amount" min="0" max="1000000000" step="1" inputmode="numeric" value="{{ $outstandingCash }}" required><small>Frais de livraison exclus. Part des produits encaissée sur les livraisons : {{ number_format($cashExpected,0,',',' ') }} F · déjà remise à la boutique : {{ number_format($run->cash_received,0,',',' ') }} F. Un versement partiel est possible.</small></label><label class="cc-field">Note facultative<textarea name="notes" rows="2" maxlength="1000"></textarea></label></div>
                                <div class="cc-buttons"><button class="btn btn-outline-primary" type="submit">Enregistrer ce point et ce versement</button><button class="btn btn-primary" type="submit" name="close_run" value="1">Clôturer et générer le bon</button></div>
                            </form>
                        </details>
                                @endif
                    @if($run->events->isNotEmpty())
                        <details class="cc-history">
                            <summary>Historique de la tournée · {{ $run->events->count() }} opération(s)</summary>
                            <ul>
                                @foreach($run->events as $event)
                                    <li>
                                        <strong>{{ ['assignment' => 'Produits remis', 'sales' => 'Livraison enregistrée automatiquement', 'returns' => 'Produits retournés', 'cash_deposit' => 'Argent remis à la boutique', 'closed' => 'Tournée clôturée'][$event->event_type] ?? $event->event_type }}</strong>
                                        <span>
                                            {{ $event->occurred_at->format('d/m/Y H:i') }} · {{ $event->actor?->name ?? 'Utilisateur' }}
                                            @if($event->amount > 0)
                                                · {{ number_format($event->amount, 0, ',', ' ') }} F
                                            @endif
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                            </article>
                            @endif
                        @endforeach
                        </div>
                    </details>
                @empty
                    <div class="cc-empty"><span class="material-icons">{{ $tab === 'historique' ? 'history' : 'local_shipping' }}</span><strong>{{ $tab === 'historique' ? 'Aucune tournée clôturée' : 'Aucune tournée en cours' }}</strong><p>{{ $tab === 'historique' ? 'Les tournées clôturées apparaîtront ici avec leur bon.' : ($isCourier ? 'Ta tournée apparaîtra ici dès que la boutique te confiera des produits.' : 'Utilise l’onglet « Nouvelle consignation » pour confier des produits à un livreur.') }}</p></div>
                @endforelse
                <p class="cc-no-group" hidden>Aucun livreur ne correspond à cette recherche.</p>
            </div>
            <div class="cc-pagination">{{ $runs->appends(['vue' => $tab])->links() }}</div>
        </section>
    @endif
</main>
<script>
function ccNormalize(value) {
    return (value || '').toLocaleLowerCase('fr').normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
}
var courierSearch = document.querySelector('.cc-courier-search');
var courierSelect = document.querySelector('.cc-courier-picker select');
if (courierSearch && courierSelect) {
    var courierResult = document.querySelector('.cc-courier-result');
    var courierOptions = Array.from(courierSelect.options).slice(1);
    courierSearch.addEventListener('input', function () {
        var query = ccNormalize(courierSearch.value);
        var visibleCount = 0;
        courierOptions.forEach(function (option) {
            var visible = ccNormalize(option.dataset.search || option.textContent).includes(query);
            option.hidden = !visible;
            if (visible) visibleCount++;
        });
        courierResult.textContent = visibleCount ? visibleCount + ' livreur(s) trouvé(s)' : 'Aucun livreur trouvé';
        if (courierSelect.selectedOptions[0]?.hidden) courierSelect.value = '';
    });
    courierSelect.addEventListener('change', function () {
        var selected = courierSelect.selectedOptions[0];
        if (selected && selected.value) courierSearch.value = selected.textContent.trim();
    });
}
document.querySelectorAll('.cc-product-search').forEach(function (search) {
    var picker = search.closest('.cc-product-picker');
    var rows = Array.from(picker.querySelectorAll('.cc-product-row'));
    var pageSize = 5;
    var currentPage = 0;
    var pageStatus = picker.querySelector('.cc-page-status');
    var previous = picker.querySelector('.cc-page-prev');
    var next = picker.querySelector('.cc-page-next');
    function renderProducts() {
        var query = ccNormalize(search.value);
        var matches = rows.filter(function (row) { return ccNormalize(row.dataset.productName).includes(query); });
        var pageCount = Math.max(1, Math.ceil(matches.length / pageSize));
        picker.querySelector('.cc-product-pagination').hidden = matches.length <= pageSize;
        currentPage = Math.min(currentPage, pageCount - 1);
        var pageStart = currentPage * pageSize;
        var pageRows = new Set(matches.slice(pageStart, pageStart + pageSize));
        rows.forEach(function (row) { row.hidden = !pageRows.has(row); });
        picker.querySelector('.cc-no-products').hidden = matches.length > 0;
        pageStatus.textContent = matches.length ? 'Page ' + (currentPage + 1) + ' sur ' + pageCount + ' · ' + matches.length + ' produit(s)' : '0 produit';
        previous.disabled = currentPage === 0;
        next.disabled = currentPage >= pageCount - 1;
    }
    search.addEventListener('input', function () {
        currentPage = 0;
        renderProducts();
    });
    previous.addEventListener('click', function () {
        currentPage = Math.max(0, currentPage - 1);
        renderProducts();
    });
    next.addEventListener('click', function () {
        currentPage++;
        renderProducts();
    });
    renderProducts();
});
document.querySelectorAll('.cc-quantity').forEach(function (quantity) {
    var input = quantity.querySelector('input[type="number"]');
    quantity.querySelectorAll('.cc-quantity-step').forEach(function (button) {
        button.addEventListener('click', function () {
            var next = Number(input.value || 0) + Number(button.dataset.step || 0);
            input.value = String(Math.max(Number(input.min || 0), Math.min(Number(input.max || Infinity), next)));
            input.dispatchEvent(new Event('change', { bubbles: true }));
            updateSelectedProductCount();
        });
    });
    input.addEventListener('input', updateSelectedProductCount);
});
function updateSelectedProductCount() {
    var count = document.querySelectorAll('.cc-product-row input[type="number"]').length;
    var selected = Array.from(document.querySelectorAll('.cc-product-row input[type="number"]')).filter(function (input) { return Number(input.value || 0) > 0; }).length;
    document.querySelectorAll('.cc-selected-count').forEach(function (node) { node.textContent = String(selected); });
    document.querySelectorAll('.cc-assignment-form button[type="submit"]').forEach(function (button) { button.disabled = count > 0 && selected === 0; });
}
updateSelectedProductCount();
document.querySelectorAll('.cc-assignment-form').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        var button = form.querySelector('.cc-submit-assignment');
        if (form.dataset.submitting === 'true' || !button || button.disabled) {
            event.preventDefault();
            return;
        }
        form.dataset.submitting = 'true';
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.querySelector('.cc-submit-label').hidden = true;
        button.querySelector('.cc-submit-loading').hidden = false;
    });
});
document.querySelectorAll('.cc-group-search').forEach(function (search) {
    var groups = Array.from(document.querySelectorAll('.cc-courier-group'));
    var empty = document.querySelector('.cc-no-group');
    search.addEventListener('input', function () {
        var query = ccNormalize(search.value);
        var visible = 0;
        groups.forEach(function (group) {
            var match = ccNormalize(group.dataset.courierName).includes(query);
            group.hidden = !match;
            if (match) visible++;
        });
        if (empty) empty.hidden = visible > 0;
    });
});
(function () {
    var form = document.querySelector('.cc-assignment-form');
    if (!form) return;
    var list = form.querySelector('[data-summary-list]');
    var empty = form.querySelector('[data-summary-empty]');
    var courierSelect = form.querySelector('#cc-courier-select');
    var courierLabel = form.querySelector('[data-summary-courier]');
    var money = function (n) { return new Intl.NumberFormat('fr-FR').format(n) + ' F'; };
    function refresh() {
        var units = 0, value = 0;
        list.innerHTML = '';
        form.querySelectorAll('.cc-product-row').forEach(function (row) {
            var input = row.querySelector('input[type="number"]');
            var quantity = Number(input.value || 0);
            row.classList.toggle('is-selected', quantity > 0);
            if (quantity <= 0) return;
            units += quantity;
            value += quantity * Number(row.dataset.price || 0);
            var item = document.createElement('li');
            var name = document.createElement('span');
            name.textContent = row.dataset.productLabel;
            var qty = document.createElement('b');
            qty.textContent = '× ' + quantity;
            item.append(name, qty);
            list.appendChild(item);
        });
        empty.hidden = list.children.length > 0;
        form.querySelector('[data-summary-units]').textContent = new Intl.NumberFormat('fr-FR').format(units);
        form.querySelector('[data-summary-value]').textContent = money(value);
        var selected = courierSelect.selectedOptions[0];
        courierLabel.textContent = selected && selected.value ? selected.textContent.trim() : 'Aucun livreur choisi';
        courierLabel.parentElement.classList.toggle('is-set', !!(selected && selected.value));
    }
    form.addEventListener('input', refresh);
    form.addEventListener('change', refresh);
    form.querySelectorAll('.cc-quantity-step').forEach(function (button) { button.addEventListener('click', function () { setTimeout(refresh); }); });
    refresh();
})();
</script>
<style>
.cc-assign-layout{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:16px;align-items:start}
.cc-assign-main{display:grid;gap:16px;min-width:0}
.cc-assign-aside{position:sticky;top:76px}
.cc-assignment-form .cc-step{padding:18px;border:1px solid var(--app-border);border-radius:12px;background:var(--app-surface)}
.cc-step-head{display:flex;align-items:flex-start;gap:12px;margin-bottom:14px}
.cc-step-head>div{flex:1;min-width:0}
.cc-step-head h3{margin:0;color:var(--app-text);font-size:16px;font-weight:800}
.cc-step-head p{margin:2px 0 0;color:var(--app-muted);font-size:12px}
.cc-step-number{flex:0 0 auto;display:grid;place-items:center;width:30px;height:30px;border-radius:50%;background:var(--app-primary);color:#fff;font-size:14px;font-weight:800}
.cc-assignment-form .cc-courier-picker{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.3fr);gap:12px;max-width:none;padding:0;border:0;background:none}
.cc-assignment-form .cc-courier-picker .cc-courier-result{grid-column:1/-1;color:var(--app-muted)}
.cc-assignment-form .cc-field{display:grid;gap:6px;margin:0;color:var(--app-text);font-size:12px;font-weight:700}
.cc-assignment-form .cc-field select,.cc-assignment-form .cc-field textarea{width:100%;min-height:44px;padding:10px 12px;border:1px solid var(--app-border);border-radius:8px;background:var(--app-surface);color:var(--app-text);font-weight:500}
.cc-input-icon{position:relative;display:block}
.cc-input-icon>.material-icons{position:absolute;top:50%;left:11px;transform:translateY(-50%);color:var(--app-muted);font-size:19px;pointer-events:none}
.cc-input-icon input{width:100%;height:44px;padding:10px 12px 10px 38px!important;border:1px solid var(--app-border);border-radius:8px;background:var(--app-surface);color:var(--app-text);font-weight:500}
.cc-product-search-wrap{flex:0 0 260px}
.cc-assignment-form .cc-product-picker{display:block}
.cc-assignment-form .cc-product-list{display:grid;gap:8px}
.cc-assignment-form .cc-product-row{display:grid;grid-template-columns:minmax(0,1fr) auto auto;align-items:center;gap:14px;padding:12px 14px;border:1px solid var(--app-border);border-radius:10px;background:var(--app-surface);transition:border-color .15s,background .15s}
.cc-assignment-form .cc-product-row.is-selected{border-color:var(--app-primary);background:color-mix(in srgb,var(--app-primary) 5%,var(--app-surface))}
.cc-assignment-form .cc-product-info strong{display:block;font-size:14px}
.cc-assignment-form .cc-product-meta{color:var(--app-muted);font-size:12px}
.cc-assignment-form .cc-stock-badge{padding:5px 10px;border-radius:999px;background:color-mix(in srgb,#287149 10%,var(--app-surface));color:#287149;font-size:11px;font-weight:700;white-space:nowrap}
.cc-assignment-form .cc-stock-badge.is-low{background:color-mix(in srgb,#d98a14 14%,var(--app-surface));color:#9a5a00}
.cc-assignment-form .cc-quantity{display:grid;grid-template-columns:36px 64px 36px;gap:6px;align-items:center}
.cc-assignment-form .cc-quantity-step{width:36px;height:36px;border:1px solid var(--app-border);border-radius:8px;background:var(--app-surface);color:var(--app-primary);font-size:18px;font-weight:800;line-height:1}
.cc-assignment-form .cc-quantity-step:hover{background:color-mix(in srgb,var(--app-primary) 8%,var(--app-surface))}
.cc-assignment-form .cc-product-pagination{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:12px}
.cc-assignment-form .cc-page-button{display:inline-flex;align-items:center;gap:2px;padding:7px 12px;border:1px solid var(--app-border);border-radius:8px;background:var(--app-surface);color:var(--app-text);font-size:12px;font-weight:700}
.cc-assignment-form .cc-page-button:disabled{opacity:.45}
.cc-assignment-form .cc-page-button .material-icons{font-size:18px}
.cc-assignment-form .cc-page-status{color:var(--app-muted);font-size:12px}
.cc-summary-courier{display:flex;align-items:center;gap:8px;margin-bottom:12px;padding:10px 12px;border:1px dashed var(--app-border);border-radius:8px;color:var(--app-muted);font-size:13px}
.cc-summary-courier.is-set{border-style:solid;border-color:var(--app-primary);color:var(--app-text);font-weight:700}
.cc-summary-courier .material-icons{color:var(--app-primary);font-size:19px}
.cc-summary-list{display:grid;gap:6px;max-height:240px;margin:0 0 10px;padding:0;overflow:auto;list-style:none}
.cc-summary-list li{display:flex;justify-content:space-between;gap:10px;padding:7px 10px;border-radius:7px;background:color-mix(in srgb,var(--app-text) 4%,var(--app-surface));font-size:13px}
.cc-summary-list b{color:var(--app-primary);white-space:nowrap}
.cc-summary-empty{margin:0 0 10px;color:var(--app-muted);font-size:12.5px;text-align:center}
.cc-summary-totals{display:grid;gap:6px;margin:0 0 14px;padding:12px 0;border-top:1px solid var(--app-border);border-bottom:1px solid var(--app-border)}
.cc-summary-totals div{display:flex;justify-content:space-between;font-size:13px}
.cc-summary-totals dt{color:var(--app-muted);font-weight:600}
.cc-summary-totals dd{margin:0;color:var(--app-text);font-weight:800}
.cc-summary-totals .is-total dd{color:var(--app-primary);font-size:17px}
.cc-summary .cc-field{margin-bottom:12px}
.cc-assignment-form .cc-submit-assignment{display:flex;align-items:center;justify-content:center;gap:6px;width:100%;min-height:46px;margin-top:12px;font-weight:800}
.cc-submit-label{display:inline-flex;align-items:center;gap:6px}
.cc-assignment-form .cc-step{border:1px solid var(--app-border)!important;border-radius:12px!important;box-shadow:0 3px 12px rgba(20,30,45,.04)}
.cc-assignment-form .cc-step-number{border-radius:50%!important}
.cc-assignment-form .cc-input-icon input,.cc-assignment-form .cc-field select,.cc-assignment-form .cc-field textarea,.cc-assignment-form .cc-quantity input{border:1px solid var(--app-border)!important;border-radius:8px!important;background:color-mix(in srgb,var(--app-text) 3%,var(--app-surface))!important;box-shadow:none!important}
.cc-assignment-form .cc-input-icon input:focus,.cc-assignment-form .cc-field select:focus,.cc-assignment-form .cc-field textarea:focus,.cc-assignment-form .cc-quantity input:focus{border-color:var(--app-primary)!important;outline:2px solid color-mix(in srgb,var(--app-primary) 18%,transparent)}
.cc-assignment-form .cc-quantity-step{border:1px solid var(--app-border)!important;border-radius:8px!important}
.cc-assignment-form .cc-product-row{border:1px solid var(--app-border)!important;border-radius:10px!important}
.cc-assignment-form .cc-product-row.is-selected{border-color:var(--app-primary)!important}
.cc-summary-courier{border-radius:8px!important}
.cc-summary-courier:not(.is-set){border:1px dashed var(--app-border)!important}
@media(max-width:1100px){.cc-assign-layout{grid-template-columns:1fr}.cc-assign-aside{position:static}}
@media(max-width:640px){.cc-assignment-form .cc-courier-picker{grid-template-columns:1fr}.cc-step-head{flex-wrap:wrap}.cc-product-search-wrap{flex:1 1 100%}.cc-assignment-form .cc-product-row{grid-template-columns:minmax(0,1fr) auto}.cc-assignment-form .cc-quantity{grid-column:1/-1;justify-self:end}}

.cc-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-bottom:14px}
.cc-stats article{display:flex;align-items:center;gap:12px;padding:14px 16px;border:1px solid var(--app-border);border-radius:var(--app-radius);background:var(--app-surface)}
.cc-stats .material-icons{display:grid;place-items:center;width:40px;height:40px;border-radius:10px;background:color-mix(in srgb,var(--app-primary) 10%,var(--app-surface));color:var(--app-primary)}
.cc-stats small{display:block;color:var(--app-muted);font-size:11px}
.cc-stats strong{color:var(--app-text);font-size:20px;font-weight:800}
.cc-stats .is-money strong{color:var(--app-primary)}
.cc-stale-alert{display:flex;align-items:flex-start;gap:12px;margin-bottom:14px;padding:13px 16px;border:1px solid #e0a84a;border-left:5px solid #d98a14;border-radius:var(--app-radius);background:color-mix(in srgb,#f6b73c 12%,var(--app-surface))}
.cc-stale-alert .material-icons{color:#c77a0a}
.cc-stale-alert strong{color:var(--app-text);font-size:14px}
.cc-stale-alert p{margin:2px 0 0;color:var(--app-muted);font-size:12.5px}
.cc-tabs{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:14px;padding:5px;border:1px solid var(--app-border);border-radius:12px;background:var(--app-surface)}
.cc-tab{display:inline-flex;align-items:center;gap:8px;padding:10px 16px;border-radius:9px;color:var(--app-muted);font-weight:700;font-size:13.5px;text-decoration:none!important}
.cc-tab:hover{background:color-mix(in srgb,var(--app-primary) 6%,var(--app-surface));color:var(--app-primary)}
.cc-tabs a.cc-tab.is-active,.cc-tabs a.cc-tab.is-active:hover,.cc-tabs a.cc-tab.is-active .material-icons{background:var(--app-primary);color:#fff!important}.cc-tabs a.cc-tab.is-active b{background:#ffffff33;color:#fff!important}
.cc-tab .material-icons{font-size:19px}
.cc-tab b{padding:1px 8px;border-radius:999px;background:color-mix(in srgb,var(--app-primary) 12%,var(--app-surface));font-size:11px}
.cc-group-search{width:100%;max-width:360px;height:40px;margin:0 0 12px;padding:8px 12px;border:1px solid var(--app-border);border-radius:8px;background:var(--app-surface);color:var(--app-text)}
.cc-courier-group.has-stale{border-color:#e0a84a}
.cc-courier-group-name em{color:#c77a0a;font-style:normal;font-weight:700}
.cc-run-card.is-stale{border-color:#e0a84a;border-left:4px solid #d98a14}
.cc-status.is-stale{background:color-mix(in srgb,#f6b73c 20%,var(--app-surface));color:#9a5a00}
.cc-left{color:var(--app-primary);font-weight:800}
.cc-left-zero{color:var(--app-muted)}
.cc-closed-row{display:grid;grid-template-columns:auto minmax(150px,1fr) auto auto;align-items:center;gap:14px;padding:12px 14px;border:1px solid var(--app-border);border-radius:8px;background:var(--app-surface)}
.cc-closed-row>.material-icons{color:#287149}
.cc-closed-row strong{display:block;font-size:14px}
.cc-closed-row small{color:var(--app-muted);font-size:11px}
.cc-closed-row dl{display:flex;gap:16px;margin:0}
.cc-closed-row dt{color:var(--app-muted);font-size:10px;font-weight:600}
.cc-closed-row dd{margin:0;font-weight:800;font-size:13px}
@media(max-width:760px){.cc-closed-row{grid-template-columns:auto 1fr}.cc-closed-row dl,.cc-closed-row .btn{grid-column:1/-1}.cc-closed-row dl{flex-wrap:wrap}.cc-tab{flex:1 1 auto;justify-content:center;padding:9px 10px;font-size:12.5px}}

.courier-consignment-page{max-width:1320px;padding:clamp(14px,2vw,28px);color:var(--app-text)}.cc-hero,.cc-panel,.cc-run-card{background:var(--app-surface);border:1px solid var(--app-border);border-radius:var(--app-radius);box-shadow:0 4px 16px rgba(20,30,45,.035)}.cc-hero{display:flex;justify-content:space-between;align-items:center;gap:18px;padding:22px;margin-bottom:16px}.cc-kicker,.cc-reference{color:var(--app-primary);font-size:10px;font-weight:850;letter-spacing:.06em}.cc-hero h1{margin:5px 0;font-size:clamp(24px,3vw,34px);font-weight:850}.cc-hero p,.cc-section-heading p{margin:0;color:var(--app-muted);font-size:13px}.cc-location{padding:9px 12px;background:color-mix(in srgb,var(--app-primary) 8%,var(--app-surface));border-radius:7px;font-size:12px;font-weight:750}.cc-panel{padding:20px;margin-bottom:16px}.cc-section-heading{display:flex;justify-content:space-between;gap:14px;margin-bottom:15px}.cc-section-heading h2{margin:0 0 4px;font-size:19px;font-weight:820}.cc-assignment-form{display:grid;gap:13px}.cc-field{display:grid;gap:6px;margin:0;font-size:12px;font-weight:750}.cc-field input,.cc-field select,.cc-field textarea,.cc-product-search,.cc-quantity input,.cc-settlement-line input{min-width:0;width:100%;padding:9px 11px;border:1px solid var(--app-border);border-radius:6px;background:var(--app-surface);color:var(--app-text)}.cc-field select,.cc-field input,.cc-quantity input,.cc-settlement-line input{height:42px}.cc-help,.cc-field small{margin:0;color:var(--app-muted);font-size:11px;line-height:1.45}.cc-product-picker{border:1px solid var(--app-border);border-radius:8px;overflow:hidden}.cc-product-picker-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 12px;background:color-mix(in srgb,var(--app-text) 4%,var(--app-surface))}.cc-product-picker-head strong{font-size:13px}.cc-product-search{max-width:310px;background:var(--app-surface)}.cc-product-list{max-height:370px;overflow:auto}.cc-product-row{display:grid;grid-template-columns:minmax(0,1fr) 130px;align-items:center;gap:12px;padding:10px 12px;margin:0;border-top:1px solid var(--app-border)}.cc-product-row[hidden]{display:none}.cc-product-row>span:first-child{display:grid;gap:3px;min-width:0}.cc-product-row strong{font-size:12px;overflow-wrap:anywhere}.cc-product-row small,.cc-run-header small{color:var(--app-muted);font-size:10px}.cc-quantity{display:grid;grid-template-columns:1fr auto;align-items:center;gap:5px}.cc-quantity small{font-size:10px;color:var(--app-muted)}.cc-run-list{display:grid;gap:13px}.cc-run-card{padding:16px}.cc-run-header{display:flex;align-items:flex-start;justify-content:space-between;gap:12px}.cc-run-header h3{margin:3px 0;font-size:17px;font-weight:800}.cc-status{padding:6px 9px;border-radius:20px;font-size:10px;font-weight:800;white-space:nowrap}.cc-status.is-open{background:#fff2d7;color:#895a08}.cc-status.is-closed{background:#e6f4eb;color:#217342}.cc-totals{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin:13px 0}.cc-totals>div{display:grid;gap:3px;padding:10px;background:color-mix(in srgb,var(--app-text) 4%,var(--app-surface));border-radius:6px}.cc-totals span{color:var(--app-muted);font-size:10px}.cc-totals strong{font-size:14px;overflow-wrap:anywhere}.cc-table{margin:0}.cc-table th{color:var(--app-muted);font-size:10px;text-transform:uppercase}.cc-table td{font-size:12px}.cc-settlement,.cc-history{margin-top:12px;padding-top:11px;border-top:1px solid var(--app-border)}.cc-settlement summary,.cc-history summary{color:var(--app-primary);font-size:12px;font-weight:800;cursor:pointer}.cc-settlement-form{display:grid;gap:10px;padding-top:12px}.cc-settlement-line{display:grid;grid-template-columns:minmax(0,1fr) 125px 125px;gap:10px;align-items:center;padding:9px 10px;border:1px solid var(--app-border);border-radius:7px}.cc-settlement-line>div{display:grid;gap:4px;min-width:0}.cc-settlement-line>div strong{font-size:12px}.cc-settlement-line>div small{color:var(--app-muted);font-size:10px}.cc-settlement-line label{display:grid;gap:3px;margin:0;font-size:10px;font-weight:750}.cc-settlement-actions{display:grid;grid-template-columns:1fr 1fr;gap:10px}.cc-buttons{display:flex;flex-wrap:wrap;gap:8px}.cc-history ul{display:grid;gap:8px;margin:10px 0 0;padding:0;list-style:none}.cc-history li{display:flex;justify-content:space-between;gap:10px;padding:8px 10px;background:color-mix(in srgb,var(--app-text) 4%,var(--app-surface));font-size:11px}.cc-history li span{color:var(--app-muted);text-align:right}.cc-empty,.cc-empty-inline{padding:23px;color:var(--app-muted);text-align:center}.cc-empty .material-icons{font-size:30px;color:var(--app-primary)}.cc-empty strong{display:block;color:var(--app-text)}.cc-empty p{margin:4px 0 0;font-size:12px}.cc-pagination{margin-top:14px}
.cc-courier-picker{display:grid;grid-template-columns:minmax(0,1fr);gap:6px;max-width:620px;padding:14px;border:1px solid var(--app-border);border-radius:9px;background:color-mix(in srgb,var(--app-text) 2%,var(--app-surface))}.cc-courier-picker select,.cc-courier-search{height:44px;min-width:0;padding:10px 12px;border:1px solid var(--app-border);border-radius:7px;background:var(--app-surface);color:var(--app-text);font:inherit}.cc-courier-picker select:focus,.cc-courier-search:focus,.cc-product-search:focus,.cc-quantity input:focus{outline:2px solid color-mix(in srgb,var(--app-primary) 28%,transparent);outline-offset:1px;border-color:var(--app-primary)}.cc-courier-result{color:var(--app-muted);font-size:11px}.cc-product-picker-head>div{display:grid;gap:3px}.cc-product-picker-head>div small{color:var(--app-muted);font-size:11px}.cc-product-row{grid-template-columns:minmax(0,1fr) auto 148px;gap:14px;padding:12px 14px}.cc-product-row[hidden]{display:none}.cc-product-info{display:grid;gap:4px;min-width:0}.cc-product-info strong{font-size:13px;line-height:1.35}.cc-product-meta{color:var(--app-muted);font-size:11px}.cc-stock-badge{padding:6px 9px;border-radius:20px;background:color-mix(in srgb,#2d8a58 10%,var(--app-surface));color:#287149;font-size:10px;font-weight:750;white-space:nowrap}.cc-quantity{display:grid;grid-template-columns:34px minmax(45px,1fr) 34px;align-items:center;gap:5px;padding:4px;border:1px solid var(--app-border);border-radius:8px;background:var(--app-surface)}.cc-quantity input{height:34px;padding:4px;border:0;border-radius:4px;text-align:center;font-size:15px;font-weight:800;appearance:textfield}.cc-quantity input::-webkit-inner-spin-button,.cc-quantity input::-webkit-outer-spin-button{margin:0;appearance:none}.cc-quantity-step{display:grid;place-items:center;width:34px;height:34px;padding:0;border:0;border-radius:6px;background:color-mix(in srgb,var(--app-primary) 8%,var(--app-surface));color:var(--app-primary);font-size:20px;font-weight:700;line-height:1;cursor:pointer}.cc-quantity-step:hover{background:var(--app-primary);color:#fff}.cc-quantity-step:focus-visible{outline:2px solid var(--app-primary);outline-offset:2px}.cc-product-pagination{display:flex;align-items:center;justify-content:center;gap:12px;padding:9px;border-top:1px solid var(--app-border)}.cc-page-status{min-width:150px;color:var(--app-muted);font-size:11px;text-align:center}.cc-page-button{min-height:34px;padding:6px 11px;border:1px solid var(--app-border);border-radius:6px;background:var(--app-surface);color:var(--app-primary);font-size:11px;font-weight:750;cursor:pointer}.cc-page-button:hover:not(:disabled){border-color:var(--app-primary);background:color-mix(in srgb,var(--app-primary) 7%,var(--app-surface))}.cc-page-button:disabled{opacity:.45;cursor:not-allowed}.cc-picker-footer{display:flex;justify-content:space-between;gap:12px;padding:10px 14px;border-top:1px solid var(--app-border);background:color-mix(in srgb,var(--app-text) 3%,var(--app-surface));color:var(--app-muted);font-size:11px}.cc-picker-footer strong{color:var(--app-primary)}.cc-no-products{margin:0;padding:18px;text-align:center;color:var(--app-muted);font-size:12px}.cc-assignment-form>button:disabled{opacity:.55;cursor:not-allowed}
@media(max-width:760px){.cc-hero{align-items:flex-start;flex-direction:column}.cc-totals{grid-template-columns:repeat(2,minmax(0,1fr))}.cc-settlement-line{grid-template-columns:minmax(0,1fr) 1fr 1fr}.cc-settlement-line>div{grid-column:1/-1}.cc-settlement-actions{grid-template-columns:1fr}}
@media(max-width:760px){.cc-product-row{grid-template-columns:minmax(0,1fr) auto}.cc-product-info{grid-column:1}.cc-stock-badge{grid-column:2;grid-row:1}.cc-quantity{grid-column:1/-1;justify-self:end;width:min(100%,190px)}}
@media(max-width:520px){.courier-consignment-page{padding:12px 9px}.cc-panel,.cc-run-card{padding:12px}.cc-product-picker-head{align-items:stretch;flex-direction:column}.cc-product-search{max-width:none}.cc-product-row{grid-template-columns:minmax(0,1fr) auto;padding:10px}.cc-stock-badge{font-size:9px;padding:5px 7px}.cc-quantity{grid-template-columns:40px minmax(45px,1fr) 40px;width:100%;justify-self:stretch}.cc-quantity-step{width:40px;height:38px}.cc-quantity input{height:38px}.cc-product-pagination{gap:6px;padding:8px 4px}.cc-page-button{padding:6px 8px;font-size:10px}.cc-page-status{min-width:0;flex:1;font-size:10px}.cc-picker-footer{align-items:flex-start;flex-direction:column;gap:4px}.cc-courier-picker{max-width:none;padding:11px}.cc-totals>div{padding:8px}.cc-run-header{align-items:flex-start}.cc-settlement-line{grid-template-columns:1fr 1fr}.cc-settlement-line>div{grid-column:1/-1}.cc-buttons{display:grid}.cc-buttons .btn{width:100%}.cc-history li{display:grid}.cc-history li span{text-align:left}}
.cc-quantity input{height:36px;min-width:55px;padding:4px;border:1px solid var(--app-border);border-radius:6px;background:var(--app-surface);color:var(--app-text);text-align:center;font-size:15px;font-weight:800;appearance:textfield}.cc-quantity input:focus{outline:2px solid color-mix(in srgb,var(--app-primary) 25%,transparent);outline-offset:1px;border-color:var(--app-primary)}.cc-settlement-line{background:color-mix(in srgb,var(--app-text) 2%,var(--app-surface));padding:13px}.cc-settlement-line label{gap:7px;font-size:11px}.cc-settlement-line label input,.cc-settlement-actions .cc-field>input,.cc-settlement-actions .cc-field>textarea{display:block;width:100%;min-width:0;min-height:44px;padding:10px 12px;border:1px solid #cbd3df!important;border-radius:7px!important;background:#fff!important;color:#283142!important;box-shadow:0 1px 2px rgba(20,30,45,.06);font:inherit;font-size:14px}.cc-settlement-actions .cc-field>textarea{min-height:90px;resize:vertical}.cc-settlement-line label input:focus,.cc-settlement-actions .cc-field>input:focus,.cc-settlement-actions .cc-field>textarea:focus{outline:2px solid color-mix(in srgb,var(--app-primary) 28%,transparent);outline-offset:1px;border-color:var(--app-primary)!important}.cc-settlement-actions{gap:16px;margin-top:4px}.cc-submit-assignment{display:inline-flex;align-items:center;justify-content:center;gap:9px;min-height:44px}.cc-submit-loading{align-items:center;justify-content:center;gap:9px}.cc-submit-loading:not([hidden]){display:inline-flex}.cc-spinner{width:16px;height:16px;border:2px solid currentColor;border-right-color:transparent;border-radius:50%;animation:cc-spin .7s linear infinite}@keyframes cc-spin{to{transform:rotate(360deg)}}
.cc-run-count{align-self:flex-start;padding:7px 10px;border-radius:20px;background:color-mix(in srgb,var(--app-primary) 8%,var(--app-surface));color:var(--app-primary);font-size:11px;font-weight:800;white-space:nowrap}.cc-run-card{padding:0;overflow:hidden}.cc-run-header{align-items:center;padding:17px 18px;border-bottom:1px solid var(--app-border);background:color-mix(in srgb,var(--app-text) 2%,var(--app-surface))}.cc-run-identity{display:flex;align-items:center;gap:12px;min-width:0}.cc-run-avatar{display:grid;place-items:center;width:42px;height:42px;flex:none;border-radius:50%;background:color-mix(in srgb,var(--app-primary) 9%,var(--app-surface));color:var(--app-primary);font-size:21px}.cc-run-person{min-width:0}.cc-run-person h3{margin:3px 0 5px;font-size:17px;line-height:1.2;overflow-wrap:anywhere}.cc-run-meta{display:flex;flex-wrap:wrap;gap:6px}.cc-run-meta span{padding:3px 7px;border-radius:4px;background:var(--app-surface);color:var(--app-muted);font-size:10px}.cc-status{padding:7px 10px;font-size:10px}.cc-totals{gap:1px;margin:0;padding:12px 18px;background:var(--app-border)}.cc-totals>div{align-content:center;min-height:66px;padding:11px 13px;border-radius:0;background:var(--app-surface)}.cc-totals>div:first-child{border-radius:7px 0 0 7px}.cc-totals>div:last-child{border-radius:0 7px 7px 0}.cc-totals span{font-size:10px;line-height:1.35}.cc-totals strong{font-size:15px}.cc-totals .cc-total-due{background:color-mix(in srgb,var(--app-primary) 7%,var(--app-surface))}.cc-total-due strong{color:var(--app-primary)}.cc-run-products{padding:14px 18px 16px}.cc-run-subheading{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:8px}.cc-run-subheading h4{margin:0;font-size:13px;font-weight:800}.cc-run-subheading>span{color:var(--app-muted);font-size:10px}.cc-table{border:1px solid var(--app-border);border-radius:6px;overflow:hidden}.cc-table thead th{padding:9px 11px;background:color-mix(in srgb,var(--app-text) 4%,var(--app-surface));white-space:nowrap}.cc-table tbody td{padding:9px 11px;vertical-align:middle}.cc-table tbody td:first-child{min-width:145px}.cc-run-card>.cc-settlement,.cc-run-card>.cc-history,.cc-run-card>.btn{display:block;margin:0 18px 14px;padding:12px;border:1px solid var(--app-border);border-radius:7px}.cc-run-card>.cc-settlement[open]{background:color-mix(in srgb,var(--app-text) 2%,var(--app-surface))}.cc-run-card>.cc-history{margin-top:0}.cc-run-card>.btn{width:max-content}
.cc-courier-auto-note{display:flex;align-items:flex-start;gap:10px;margin:0 18px 14px;padding:12px 14px;border:1px solid color-mix(in srgb,#287149 22%,var(--app-border));border-radius:7px;background:color-mix(in srgb,#287149 5%,var(--app-surface));color:var(--app-text)}.cc-courier-auto-note>.material-icons{color:#287149;font-size:19px}.cc-courier-auto-note strong{font-size:12px}.cc-courier-auto-note p{margin:3px 0 0;color:var(--app-muted);font-size:11px;line-height:1.5}
@media(max-width:760px){.cc-run-header{align-items:flex-start;padding:14px}.cc-totals{grid-template-columns:repeat(2,minmax(0,1fr));gap:1px;padding:1px}.cc-totals>div,.cc-totals>div:first-child,.cc-totals>div:last-child{min-height:61px;border-radius:0}.cc-run-products{padding:12px}.cc-run-card>.cc-settlement,.cc-run-card>.cc-history,.cc-run-card>.btn{margin-right:12px;margin-left:12px}}
@media(max-width:520px){.cc-section-heading{align-items:flex-start}.cc-run-count{font-size:9px}.cc-run-header{gap:8px}.cc-run-identity{gap:8px}.cc-run-avatar{width:36px;height:36px;font-size:18px}.cc-run-person h3{font-size:15px}.cc-status{max-width:110px;white-space:normal;text-align:center}.cc-totals{grid-template-columns:repeat(2,minmax(0,1fr))}.cc-totals>div{padding:9px}.cc-totals strong{font-size:14px}.cc-run-products{padding:10px}.cc-run-products .table-responsive{margin-right:-2px}.cc-table th,.cc-table td{padding:8px;font-size:10px}.cc-run-card>.cc-settlement,.cc-run-card>.cc-history,.cc-run-card>.btn{margin-right:10px;margin-left:10px}.cc-run-card>.btn{width:calc(100% - 20px);text-align:center}}
@media(max-width:760px){.cc-courier-auto-note{margin-right:12px;margin-left:12px}}
.cc-courier-group{overflow:hidden;border:1px solid var(--app-border);border-radius:10px;background:var(--app-surface);box-shadow:0 3px 12px rgba(20,30,45,.035)}.cc-courier-group-head{display:grid;grid-template-columns:42px minmax(0,1fr) auto 20px;align-items:center;gap:12px;padding:14px 16px;list-style:none;cursor:pointer}.cc-courier-group-head::-webkit-details-marker{display:none}.cc-courier-group[open]>.cc-courier-group-head{border-bottom:1px solid var(--app-border);background:color-mix(in srgb,var(--app-text) 2%,var(--app-surface))}.cc-courier-group-icon{display:grid;place-items:center;width:40px;height:40px;border-radius:50%;background:color-mix(in srgb,var(--app-primary) 9%,var(--app-surface));color:var(--app-primary);font-size:21px}.cc-courier-group-name{display:grid;gap:4px;min-width:0}.cc-courier-group-name strong{font-size:15px;overflow-wrap:anywhere}.cc-courier-group-name small,.cc-courier-group-balance small{color:var(--app-muted);font-size:10px}.cc-courier-group-balance{display:grid;gap:3px;text-align:right}.cc-courier-group-balance strong{color:var(--app-primary);font-size:14px;white-space:nowrap}.cc-courier-group-chevron{color:var(--app-muted);transition:transform .18s ease}.cc-courier-group[open] .cc-courier-group-chevron{transform:rotate(180deg)}.cc-courier-runs{display:grid;gap:12px;padding:12px}.cc-courier-runs .cc-run-card{border-radius:8px;box-shadow:none}
@media(max-width:520px){.cc-courier-group-head{grid-template-columns:34px minmax(0,1fr) 18px;gap:9px;padding:11px}.cc-courier-group-icon{width:34px;height:34px;font-size:18px}.cc-courier-group-name strong{font-size:13px}.cc-courier-group-name small{font-size:9px}.cc-courier-group-balance{grid-column:2;grid-row:2;display:flex;align-items:center;gap:6px;text-align:left}.cc-courier-group-balance strong{font-size:12px}.cc-courier-group-chevron{grid-column:3;grid-row:1}.cc-courier-runs{gap:9px;padding:8px}}
@media(max-width:640px){
.cc-stats{grid-template-columns:1fr 1fr;gap:8px}
.cc-stats article{gap:8px;padding:10px}
.cc-stats .material-icons{width:32px;height:32px;font-size:18px}
.cc-stats small{font-size:10px;line-height:1.2}
.cc-stats strong{font-size:16px}
.cc-stale-alert{padding:11px 12px}
.cc-tabs{display:grid;grid-template-columns:repeat({{ count($tabs) }},minmax(0,1fr));gap:4px;padding:4px}
.cc-tab{flex-direction:column;gap:2px;padding:8px 4px;font-size:11px;text-align:center;line-height:1.2}
.cc-tab .material-icons{font-size:20px}
.cc-tab b{font-size:10px}
.cc-panel{padding:12px}
.cc-section-heading{flex-direction:column;gap:6px}
.cc-group-search{max-width:none}
.cc-courier-runs{padding:6px}
.cc-run-header{display:grid!important;grid-template-columns:1fr;gap:8px}
.cc-run-header .cc-status{justify-self:start;max-width:none!important;white-space:nowrap!important}
.cc-run-products .table-responsive{overflow:visible}
.cc-lines-table thead{display:none}
.cc-lines-table,.cc-lines-table tbody{display:block}
.cc-lines-table tr{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:4px 8px;margin-bottom:8px;padding:10px;border:1px solid var(--app-border);border-radius:8px}
.cc-lines-table td{display:block;padding:0!important;border:0!important;font-size:13px;text-align:left}
.cc-lines-table td:before{content:attr(data-label);display:block;color:var(--app-muted);font-size:10px;font-weight:600}
.cc-lines-table td.cc-td-name{grid-column:1/-1;font-size:14px}
.cc-lines-table td.cc-td-name:before,.cc-lines-table td.cc-td-price:before{display:none}
.cc-lines-table td.cc-td-price{grid-column:1/-1;color:var(--app-muted);font-size:11px}
.cc-settlement-line{display:grid!important;grid-template-columns:1fr!important;gap:8px}
.cc-settlement-line label{display:grid;gap:4px;width:100%}
.cc-settlement-line input{width:100%!important;max-width:none!important}
.cc-buttons{display:grid!important;grid-template-columns:1fr;gap:8px}
.cc-buttons .btn{width:100%}
.cc-closed-row{gap:8px 10px;padding:10px}
.cc-closed-row dl{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px}
.cc-closed-row .btn{width:100%}
.cc-courier-group-head{padding:10px!important}
.cc-assignment-form .cc-step{padding:12px}
.cc-step-head h3{font-size:15px}
.cc-assignment-form .cc-product-row{padding:10px;gap:8px}
.cc-assignment-form .cc-quantity{grid-template-columns:40px minmax(0,1fr) 40px;width:100%}
.cc-assignment-form .cc-quantity-step{width:40px;height:40px}
.cc-assignment-form .cc-product-pagination{flex-wrap:wrap;justify-content:center}
.cc-assignment-form .cc-page-status{order:-1;flex:1 1 100%;text-align:center}
}
</style>
@endsection
