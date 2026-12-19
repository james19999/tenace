@extends('layouts.admin')

@php
    $money = fn ($value) => number_format((int) $value, 0, ',', ' ').' F';
    $year = $report['year'];
    $palette = ['#8c1d1b', '#b5473f', '#d6ae63', '#9b6e2e', '#5a0e10', '#c97a4a', '#7d8597', '#e0c48a'];
    $exportUrl = fn (string $format) => route('finance.management-reports.annual.export', ['year' => $year, 'channel' => $filters['channel'], 'format' => $format]);
    $growth = $report['growth'];
    $channels = collect([
        (object) ['label' => 'Ventes boutiques', 'amount' => $report['shop_revenue'], 'note' => $report['revenue'] > 0 ? ' · '.number_format($report['shop_revenue'] / $report['revenue'] * 100, 1, ',', ' ').' %' : ''],
        (object) ['label' => 'Ventes grossistes', 'amount' => $report['wholesale_revenue'], 'note' => $report['revenue'] > 0 ? ' · '.number_format($report['wholesale_revenue'] / $report['revenue'] * 100, 1, ',', ' ').' %' : ''],
    ]);
@endphp

@section('content')
<main class="mr-page">
    <header class="mr-hero">
        <div>
            <span class="mr-kicker"><span class="material-icons" aria-hidden="true">insights</span>DIRECTION GÉNÉRALE · BILAN ANNUEL</span>
            <h1>Rapport général de l’année {{ $year }}</h1>
            <p>Recette, produits vendus et dépenses du 1er janvier au 31 décembre {{ $year }} · {{ $report['channel_label'] }}. Le PDF reprend tous les graphiques et la liste complète des produits vendus.</p>
        </div>
        <div class="mr-exports">
            <a class="mr-export is-primary" href="{{ $exportUrl('pdf') }}"><span class="material-icons" aria-hidden="true">picture_as_pdf</span>PDF</a>
            <a class="mr-export" href="{{ $exportUrl('xlsx') }}"><span class="material-icons" aria-hidden="true">grid_on</span>Excel</a>
            <a class="mr-export" href="{{ $exportUrl('csv') }}"><span class="material-icons" aria-hidden="true">description</span>CSV produits</a>
        </div>
    </header>

    <form method="GET" class="mr-filters">
        <div class="mr-field"><span>Année</span>
            <div class="mr-years">@foreach($years as $option)<a href="{{ route('finance.management-reports.annual', ['year' => $option, 'channel' => $filters['channel']]) }}" class="{{ $option === $year ? 'is-active' : '' }}">{{ $option }}</a>@endforeach</div>
        </div>
        <input type="hidden" name="year" value="{{ $year }}">
        <div class="mr-field">
            <label for="mr-channel">Canal de vente</label>
            <select id="mr-channel" name="channel" onchange="this.form.submit()">
                <option value="all" @selected($filters['channel'] === 'all')>Tous les canaux</option>
                <option value="shop" @selected($filters['channel'] === 'shop')>Ventes boutiques</option>
                <option value="wholesale" @selected($filters['channel'] === 'wholesale')>Ventes grossistes</option>
            </select>
        </div>
        <a class="mr-submit" style="display:inline-flex;align-items:center;gap:6px;text-decoration:none;color:#fff" href="{{ route('finance.management-reports.expenses', ['year' => $year]) }}"><span class="material-icons" aria-hidden="true" style="font-size:18px">receipt_long</span>Fiche des dépenses {{ $year }}</a>
    </form>

    <section class="mr-kpis" aria-label="Indicateurs clés">
        <article class="mr-kpi"><small>Recette de l’année {{ $year }}</small><strong>{{ $money($report['revenue']) }}</strong><span>commandes livrées</span></article>
        <article class="mr-kpi is-gold"><small>Commandes livrées</small><strong>{{ number_format($report['orders'], 0, ',', ' ') }}</strong><span>panier moyen {{ $money($report['average_basket']) }}</span></article>
        <article class="mr-kpi is-gold"><small>Unités vendues</small><strong>{{ number_format($report['units'], 0, ',', ' ') }}</strong><span>{{ $report['product_count'] }} produit(s) différent(s)</span></article>
        <article class="mr-kpi {{ $growth !== null && $growth < 0 ? '' : 'is-green' }}"><small>Évolution vs {{ $year - 1 }}</small><strong class="{{ $growth === null ? '' : ($growth >= 0 ? 'mr-pos' : 'mr-neg') }}">{{ $growth === null ? '—' : ($growth >= 0 ? '+' : '').number_format($growth, 1, ',', ' ').' %' }}</strong><span>{{ $year - 1 }} : {{ $money($report['previous_revenue']) }}</span></article>
        <article class="mr-kpi is-gold"><small>Meilleur mois</small><strong>{{ $report['best_month'] ? $report['best_month']->long_label : '—' }}</strong><span>{{ $report['best_month'] ? $money($report['best_month']->revenue) : 'aucune vente' }}</span></article>
        <article class="mr-kpi"><small>Dépenses nettes</small><strong>{{ $money($report['expenses']['net_total']) }}</strong><span>{{ $report['expenses']['count'] }} sortie(s) de caisse</span></article>
        <article class="mr-kpi {{ $report['balance'] >= 0 ? 'is-green' : '' }}"><small>Écart recettes − dépenses</small><strong class="{{ $report['balance'] >= 0 ? 'mr-pos' : 'mr-neg' }}">{{ $money($report['balance']) }}</strong><span>indicatif, hors stock et créances</span></article>
        <article class="mr-kpi is-gold"><small>Produit n°1</small><strong style="font-size:18px">{{ $report['top_products']->first()?->name ?? '—' }}</strong><span>{{ $report['top_products']->first() ? number_format($report['top_products']->first()->qty, 0, ',', ' ').' unités' : '' }}</span></article>
    </section>

    <section class="mr-card">
        <h2><span class="material-icons" aria-hidden="true">bar_chart</span>Recette de l’année {{ $year }} par mois</h2>
        @include('finance.management-reports.partials.column-chart', ['items' => $report['months'], 'valueKey' => 'revenue', 'height' => 200, 'color' => '#8c1d1b'])
    </section>

    <section class="mr-card">
        <h2><span class="material-icons" aria-hidden="true">compare_arrows</span>Recettes et dépenses, mois par mois</h2>
        @include('finance.management-reports.partials.column-chart', ['items' => $report['months'], 'valueKey' => 'revenue', 'value2Key' => 'expenses', 'height' => 180, 'color' => '#8c1d1b', 'color2' => '#d6ae63'])
        <div class="mr-legend"><span><i style="background:#8c1d1b"></i>Recette</span><span><i style="background:#d6ae63"></i>Dépenses</span></div>
    </section>

    <div class="mr-grid">
        <section class="mr-card">
            <h2><span class="material-icons" aria-hidden="true">storefront</span>Recette par canal de vente</h2>
            @include('finance.management-reports.partials.bar-list', ['items' => $channels, 'valueKey' => 'amount', 'suffix' => ' F', 'noteKey' => 'note', 'palette' => ['#8c1d1b', '#d6ae63']])
        </section>
        <section class="mr-card">
            <h2><span class="material-icons" aria-hidden="true">receipt_long</span>Dépenses par nature</h2>
            @if($report['expenses']['by_category']->isEmpty())
                <p class="mr-empty">Aucune dépense enregistrée sur l’année.</p>
            @else
                @include('finance.management-reports.partials.bar-list', ['items' => $report['expenses']['by_category']->take(8), 'valueKey' => 'amount', 'suffix' => ' F', 'palette' => $palette])
            @endif
        </section>
    </div>

    <section class="mr-card">
        <h2><span class="material-icons" aria-hidden="true">emoji_events</span>Top 10 des produits vendus <small>en quantité</small></h2>
        @if($report['top_products']->isEmpty())
            <p class="mr-empty">Aucun produit vendu sur l’année.</p>
        @else
            @include('finance.management-reports.partials.bar-list', ['items' => $report['top_products'], 'labelKey' => 'name', 'valueKey' => 'qty', 'suffix' => ' u.', 'palette' => $palette])
        @endif
    </section>

    <section class="mr-card">
        <h2><span class="material-icons" aria-hidden="true">calendar_month</span>Tableau mensuel</h2>
        <div class="mr-table-wrap">
            <table class="mr-table">
                <thead><tr><th>Mois</th><th class="num">Commandes</th><th class="num">Boutiques</th><th class="num">Grossistes</th><th class="num">Recette</th><th class="num">Dépenses</th><th class="num">Écart</th></tr></thead>
                <tbody>
                    @foreach($report['months'] as $month)
                        <tr><td>{{ $month->long_label }}</td><td class="num">{{ number_format($month->orders, 0, ',', ' ') }}</td><td class="num">{{ $money($month->shop_revenue) }}</td><td class="num">{{ $money($month->wholesale_revenue) }}</td><td class="num"><b>{{ $money($month->revenue) }}</b></td><td class="num">{{ $money($month->expenses) }}</td><td class="num {{ $month->balance >= 0 ? 'mr-pos' : 'mr-neg' }}">{{ $money($month->balance) }}</td></tr>
                    @endforeach
                </tbody>
                <tfoot><tr><td>Total {{ $year }}</td><td class="num">{{ number_format($report['orders'], 0, ',', ' ') }}</td><td class="num">{{ $money($report['shop_revenue']) }}</td><td class="num">{{ $money($report['wholesale_revenue']) }}</td><td class="num">{{ $money($report['revenue']) }}</td><td class="num">{{ $money($report['expenses']['total']) }}</td><td class="num">{{ $money($report['revenue'] - $report['expenses']['total']) }}</td></tr></tfoot>
            </table>
        </div>
    </section>

    <section class="mr-card">
        <h2><span class="material-icons" aria-hidden="true">inventory_2</span>Recette de l’année {{ $year }} · tous les produits vendus <input type="search" class="mr-search" placeholder="Rechercher un produit" data-mr-product-search aria-label="Rechercher un produit"></h2>
        <div class="mr-table-wrap">
            <table class="mr-table">
                <thead><tr><th>N°</th><th>Produit</th><th class="num">Quantité</th><th class="num">Commandes</th><th class="num">Prix moyen</th><th class="num">Montant</th><th class="num">Part</th></tr></thead>
                <tbody>
                    @forelse($report['products'] as $product)
                        <tr data-mr-product="{{ mb_strtolower($product->name) }}"><td>{{ $product->rank }}</td><td>{{ $product->name }}</td><td class="num"><b>{{ number_format($product->qty, 0, ',', ' ') }}</b></td><td class="num">{{ number_format($product->orders, 0, ',', ' ') }}</td><td class="num">{{ $money($product->average_price) }}</td><td class="num">{{ $money($product->amount) }}</td><td class="num">{{ number_format($product->share, 1, ',', ' ') }} %</td></tr>
                    @empty
                        <tr><td colspan="7" class="mr-empty">Aucun produit vendu sur l’année.</td></tr>
                    @endforelse
                </tbody>
                @if($report['products']->isNotEmpty())
                    <tfoot><tr><td colspan="2">Total · {{ $report['product_count'] }} produit(s)</td><td class="num">{{ number_format($report['units'], 0, ',', ' ') }}</td><td></td><td></td><td class="num">{{ $money($report['products_amount']) }}</td><td class="num">100 %</td></tr></tfoot>
                @endif
            </table>
        </div>
    </section>

    <p class="mr-note"><span class="material-icons" aria-hidden="true">info</span>Recette : commandes livrées dans l’année, selon la même règle que l’audit des ventes. Dépenses : sorties d’argent du journal de caisse, diminuées des retours en caisse.@if(($report['expenses']['historical_count'] ?? 0) > 0) <b>Dont {{ number_format($report['expenses']['historical_total'], 0, ',', ' ') }} F ({{ $report['expenses']['historical_count'] }} ligne(s))</b> issus du registre historique : dépenses payées avant la mise en place du système, reprises du fichier Excel de la comptabilité. Elles ne passent pas par la caisse générale et n’en modifient pas le solde.@endif L’écart recettes − dépenses est indicatif : il ne tient pas compte de la valeur du stock ni des créances.</p>
</main>
@include('finance.management-reports.partials.web-styles')
<script>
(function(){var search=document.querySelector('[data-mr-product-search]');if(!search)return;search.addEventListener('input',function(){var q=search.value.trim().toLowerCase();document.querySelectorAll('[data-mr-product]').forEach(function(row){row.hidden=q!==''&&row.dataset.mrProduct.indexOf(q)===-1})})})();
</script>
@endsection
