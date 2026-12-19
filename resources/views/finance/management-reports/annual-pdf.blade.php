@php
    $money = fn ($value) => number_format((int) $value, 0, ',', ' ').' F';
    $year = $report['year'];
    $docTitle = 'Rapport général de l’année '.$year;
    $docKicker = 'TENACE TOGO · DIRECTION GÉNÉRALE · BILAN ANNUEL';
    $docSubtitle = 'Recette, produits vendus et dépenses du 1er janvier au 31 décembre '.$year.' · '.$report['channel_label'];
    $docMeta = [
        'Exercice' => (string) $year,
        'Référence' => $reference,
        'Édité le' => $generatedAt->format('d/m/Y à H:i'),
        'Édité par' => $generatedBy,
    ];
    $palette = ['#8c1d1b', '#b5473f', '#d6ae63', '#9b6e2e', '#5a0e10', '#c97a4a', '#7d8597', '#e0c48a'];
    $growth = $report['growth'];
    $channels = collect([
        (object) ['label' => 'Ventes boutiques', 'amount' => $report['shop_revenue'], 'note' => $report['revenue'] > 0 ? ' · '.number_format($report['shop_revenue'] / $report['revenue'] * 100, 1, ',', ' ').' %' : ''],
        (object) ['label' => 'Ventes grossistes', 'amount' => $report['wholesale_revenue'], 'note' => $report['revenue'] > 0 ? ' · '.number_format($report['wholesale_revenue'] / $report['revenue'] * 100, 1, ',', ' ').' %' : ''],
    ]);
@endphp
@extends('finance.management-reports.pdf-layout')

@section('content')
    <table class="kpis">
        <tr>
            <td><span>Recette de l’année {{ $year }}</span><strong>{{ $money($report['revenue']) }}</strong><small>commandes livrées</small></td>
            <td class="gold"><span>Commandes livrées</span><strong>{{ number_format($report['orders'], 0, ',', ' ') }}</strong><small>panier moyen {{ $money($report['average_basket']) }}</small></td>
            <td class="gold"><span>Unités vendues</span><strong>{{ number_format($report['units'], 0, ',', ' ') }}</strong><small>{{ $report['product_count'] }} produit(s) différent(s)</small></td>
            <td class="{{ $growth !== null && $growth < 0 ? '' : 'green' }}"><span>Évolution vs {{ $year - 1 }}</span><strong class="{{ $growth === null ? '' : ($growth >= 0 ? 'pos' : 'neg') }}">{{ $growth === null ? '—' : ($growth >= 0 ? '+' : '').number_format($growth, 1, ',', ' ').' %' }}</strong><small>{{ $year - 1 }} : {{ $money($report['previous_revenue']) }}</small></td>
        </tr>
    </table>
    <table class="kpis" style="margin-top:5px;">
        <tr>
            <td class="gold"><span>Meilleur mois</span><strong>{{ $report['best_month'] ? $report['best_month']->long_label : '—' }}</strong><small>{{ $report['best_month'] ? $money($report['best_month']->revenue) : 'aucune vente' }}</small></td>
            <td><span>Dépenses nettes</span><strong>{{ $money($report['expenses']['net_total']) }}</strong><small>{{ $report['expenses']['count'] }} sortie(s) de caisse</small></td>
            <td class="{{ $report['balance'] >= 0 ? 'green' : '' }}"><span>Écart recettes − dépenses</span><strong class="{{ $report['balance'] >= 0 ? 'pos' : 'neg' }}">{{ $money($report['balance']) }}</strong><small>indicatif, hors stock et créances</small></td>
            <td class="gold"><span>Produit n°1</span><strong style="font-size:10px">{{ $report['top_products']->first()?->name ?? '—' }}</strong><small>{{ $report['top_products']->first() ? number_format($report['top_products']->first()->qty, 0, ',', ' ').' unités' : '' }}</small></td>
        </tr>
    </table>

    <h2 class="section">Recette de l’année {{ $year }} par mois</h2>
    <table class="panel"><tr><td>
        @include('finance.management-reports.partials.column-chart', ['items' => $report['months'], 'valueKey' => 'revenue', 'height' => 120, 'color' => '#8c1d1b'])
    </td></tr></table>

    <h2 class="section">Recettes et dépenses, mois par mois</h2>
    <table class="panel"><tr><td>
        @include('finance.management-reports.partials.column-chart', ['items' => $report['months'], 'valueKey' => 'revenue', 'value2Key' => 'expenses', 'height' => 110, 'color' => '#8c1d1b', 'color2' => '#d6ae63'])
        <div class="legend"><i style="background:#8c1d1b;margin-left:0"></i>Recette<i style="background:#d6ae63"></i>Dépenses</div>
    </td></tr></table>

    <table style="width:100%;">
        <tr>
            <td style="width:50%;padding:0 6px 0 0;vertical-align:top;border:0;">
                <h2 class="section">Recette par canal de vente</h2>
                <table class="panel"><tr><td>
                    @include('finance.management-reports.partials.bar-list', ['items' => $channels, 'valueKey' => 'amount', 'suffix' => ' F', 'noteKey' => 'note', 'palette' => ['#8c1d1b', '#d6ae63']])
                </td></tr></table>
            </td>
            <td style="width:50%;padding:0 0 0 6px;vertical-align:top;border:0;">
                <h2 class="section">Dépenses par nature</h2>
                <table class="panel"><tr><td>
                    @if($report['expenses']['by_category']->isEmpty())
                        <span class="muted">Aucune dépense enregistrée.</span>
                    @else
                        @include('finance.management-reports.partials.bar-list', ['items' => $report['expenses']['by_category']->take(6), 'valueKey' => 'amount', 'suffix' => ' F', 'palette' => $palette])
                    @endif
                </td></tr></table>
            </td>
        </tr>
    </table>

    <div class="page-break"></div>
    <h2 class="section">Top 10 des produits vendus <small>· en quantité</small></h2>
    <table class="panel"><tr><td>
        @if($report['top_products']->isEmpty())
            <span class="muted">Aucun produit vendu sur l’année.</span>
        @else
            @include('finance.management-reports.partials.bar-list', ['items' => $report['top_products'], 'labelKey' => 'name', 'valueKey' => 'qty', 'suffix' => ' u.', 'palette' => $palette])
        @endif
    </td></tr></table>

    <h2 class="section">Tableau mensuel de l’année {{ $year }}</h2>
    <table class="data">
        <thead><tr><th>Mois</th><th class="num">Commandes</th><th class="num">Boutiques</th><th class="num">Grossistes</th><th class="num">Recette</th><th class="num">Dépenses</th><th class="num">Écart</th></tr></thead>
        <tbody>
            @foreach($report['months'] as $month)
                <tr>
                    <td>{{ $month->long_label }}</td>
                    <td class="num">{{ number_format($month->orders, 0, ',', ' ') }}</td>
                    <td class="num">{{ $money($month->shop_revenue) }}</td>
                    <td class="num">{{ $money($month->wholesale_revenue) }}</td>
                    <td class="num"><b>{{ $money($month->revenue) }}</b></td>
                    <td class="num">{{ $money($month->expenses) }}</td>
                    <td class="num {{ $month->balance >= 0 ? 'pos' : 'neg' }}">{{ $money($month->balance) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td>Total {{ $year }}</td>
                <td class="num">{{ number_format($report['orders'], 0, ',', ' ') }}</td>
                <td class="num">{{ $money($report['shop_revenue']) }}</td>
                <td class="num">{{ $money($report['wholesale_revenue']) }}</td>
                <td class="num">{{ $money($report['revenue']) }}</td>
                <td class="num">{{ $money($report['expenses']['total']) }}</td>
                <td class="num">{{ $money($report['revenue'] - $report['expenses']['total']) }}</td>
            </tr>
        </tfoot>
    </table>

    <h2 class="section">Recette de l’année {{ $year }} · tous les produits vendus <small>· {{ $report['product_count'] }} produit(s), {{ number_format($report['units'], 0, ',', ' ') }} unité(s)</small></h2>
    <table class="data">
        <thead><tr><th style="width:6%">N°</th><th>Produit</th><th class="num">Quantité</th><th class="num">Commandes</th><th class="num">Prix moyen</th><th class="num">Montant</th><th class="num">Part</th></tr></thead>
        <tbody>
            @forelse($report['products'] as $product)
                <tr>
                    <td>{{ $product->rank }}</td>
                    <td>{{ $product->name }}</td>
                    <td class="num"><b>{{ number_format($product->qty, 0, ',', ' ') }}</b></td>
                    <td class="num">{{ number_format($product->orders, 0, ',', ' ') }}</td>
                    <td class="num">{{ $money($product->average_price) }}</td>
                    <td class="num">{{ $money($product->amount) }}</td>
                    <td class="num">{{ number_format($product->share, 1, ',', ' ') }} %</td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">Aucun produit vendu sur l’année.</td></tr>
            @endforelse
        </tbody>
        @if($report['products']->isNotEmpty())
            <tfoot><tr><td colspan="2">Total</td><td class="num">{{ number_format($report['units'], 0, ',', ' ') }}</td><td></td><td></td><td class="num">{{ $money($report['products_amount']) }}</td><td class="num">100 %</td></tr></tfoot>
        @endif
    </table>

    <p class="note">Recette : commandes livrées dans l’année (montant hors frais pour les ventes grossistes, total facturé pour les ventes boutiques), selon la même règle que l’audit des ventes. Montant produits : quantités × prix unitaires. Dépenses : sorties d’argent du journal de caisse, diminuées des retours en caisse.@if(($report['expenses']['historical_count'] ?? 0) > 0) <b>Dont {{ number_format($report['expenses']['historical_total'], 0, ',', ' ') }} F ({{ $report['expenses']['historical_count'] }} ligne(s))</b> issus du registre historique : dépenses payées avant la mise en place du système, reprises du fichier Excel de la comptabilité. Elles ne passent pas par la caisse générale et n’en modifient pas le solde.@endif L’écart recettes − dépenses est indicatif : il ne tient pas compte de la valeur du stock ni des créances.</p>

    <table class="signature">
        <tr>
            <td>Préparé par<div class="line">{{ $generatedBy }}</div></td>
            <td>Visa de la Direction Générale<div class="line">&nbsp;</div></td>
        </tr>
    </table>
@endsection
