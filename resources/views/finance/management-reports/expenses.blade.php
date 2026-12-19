@extends('layouts.admin')

@php
    $money = fn ($value) => number_format((int) $value, 0, ',', ' ').' F';
    $palette = ['#8c1d1b', '#b5473f', '#d6ae63', '#9b6e2e', '#5a0e10', '#c97a4a', '#7d8597', '#e0c48a'];
    $exportUrl = fn (string $format) => route('finance.management-reports.expenses.export', $filters['query'] + ['format' => $format]);
    $visibleRows = $report['rows']->sortByDesc(fn ($row) => $row->occurred_at->timestamp)->take(300);
@endphp

@section('content')
<main class="mr-page">
    <header class="mr-hero">
        <div>
            <span class="mr-kicker"><span class="material-icons" aria-hidden="true">receipt_long</span>DIRECTION GÉNÉRALE · COMPTABILITÉ</span>
            <h1>Fiche globale des dépenses{{ $filters['mode'] === 'year' ? ' '.$filters['year'] : '' }}</h1>
            <p>Tout ce qui a été dépensé {{ $filters['label'] }} · {{ $filters['location_name'] }}. Exporte la fiche en PDF pour l’imprimer, ou en Excel pour la retravailler.</p>
        </div>
        <div class="mr-exports">
            <a class="mr-export is-primary" href="{{ $exportUrl('pdf') }}"><span class="material-icons" aria-hidden="true">picture_as_pdf</span>PDF</a>
            <a class="mr-export" href="{{ $exportUrl('xlsx') }}"><span class="material-icons" aria-hidden="true">grid_on</span>Excel</a>
            <a class="mr-export" href="{{ $exportUrl('csv') }}"><span class="material-icons" aria-hidden="true">description</span>CSV</a>
            <a class="mr-export" href="{{ route('finance.historical-expenses.index') }}"><span class="material-icons" aria-hidden="true">history_edu</span>Dépenses historiques</a>
        </div>
    </header>

    @if($errors->any())<div class="alert alert-danger mt-3">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

    <form method="GET" class="mr-filters" data-mr-expense-filters>
        <div class="mr-field"><span>Période</span>
            <div class="mr-toggle" role="radiogroup">
                <label><input type="radio" name="mode" value="year" @checked($filters['mode'] === 'year')>Par année</label>
                <label><input type="radio" name="mode" value="range" @checked($filters['mode'] === 'range')>De date à date</label>
            </div>
        </div>
        <div class="mr-field" data-mode-field="year" @if($filters['mode'] !== 'year') hidden @endif>
            <label for="mr-year">Année</label>
            <select id="mr-year" name="year">@foreach($years as $year)<option value="{{ $year }}" @selected($filters['year'] === $year)>{{ $year }}</option>@endforeach</select>
        </div>
        <div class="mr-field" data-mode-field="range" @if($filters['mode'] !== 'range') hidden @endif>
            <label for="mr-from">Du</label><input id="mr-from" type="date" name="from" value="{{ $filters['from']->toDateString() }}">
        </div>
        <div class="mr-field" data-mode-field="range" @if($filters['mode'] !== 'range') hidden @endif>
            <label for="mr-to">Au</label><input id="mr-to" type="date" name="to" value="{{ $filters['to']->toDateString() }}">
        </div>
        <div class="mr-field">
            <label for="mr-location">Point de vente</label>
            <select id="mr-location" name="location_id"><option value="">Tous les points de vente</option>@foreach($locations as $location)<option value="{{ $location->id }}" @selected($filters['location_id'] === $location->id)>{{ $location->name }}</option>@endforeach</select>
        </div>
        <button class="mr-submit" type="submit">Afficher</button>
    </form>

    <section class="mr-kpis" aria-label="Synthèse">
        <article class="mr-kpi"><small>Total des sorties</small><strong>{{ $money($report['total']) }}</strong><span>{{ $report['count'] }} opération(s)</span></article>
        <article class="mr-kpi is-gold"><small>Retours en caisse</small><strong>{{ $money($report['returns_total']) }}</strong><span>avances et achats restitués</span></article>
        <article class="mr-kpi is-green"><small>Dépenses nettes</small><strong>{{ $money($report['net_total']) }}</strong><span>sorties − retours</span></article>
        <article class="mr-kpi is-gold"><small>Plus grosse dépense</small><strong>{{ $report['largest'] ? $money($report['largest']->amount) : '—' }}</strong><span>{{ $report['largest'] ? $report['largest']->category.' · '.$report['largest']->occurred_at->format('d/m/Y') : 'aucune' }}</span></article>
    </section>

    @if($report['count'] === 0)
        <div class="mr-card mr-empty">Aucune sortie d’argent n’est enregistrée dans le journal de caisse sur cette période.</div>
    @else
        <section class="mr-card">
            <h2><span class="material-icons" aria-hidden="true">bar_chart</span>Évolution des dépenses <small>montant payé chaque mois</small></h2>
            @include('finance.management-reports.partials.column-chart', ['items' => $report['by_month'], 'valueKey' => 'amount', 'height' => 190, 'color' => '#8c1d1b'])
        </section>

        <div class="mr-grid">
            <section class="mr-card">
                <h2><span class="material-icons" aria-hidden="true">donut_small</span>Par nature de dépense</h2>
                @include('finance.management-reports.partials.bar-list', ['items' => $report['by_category']->map(fn ($c) => (object) ['label' => $c->label, 'amount' => $c->amount, 'note' => ' · '.number_format($c->share, 1, ',', ' ').' %']), 'valueKey' => 'amount', 'suffix' => ' F', 'noteKey' => 'note', 'palette' => $palette])
            </section>
            <section class="mr-card">
                <h2><span class="material-icons" aria-hidden="true">storefront</span>Par point de vente</h2>
                @include('finance.management-reports.partials.bar-list', ['items' => $report['by_location'], 'valueKey' => 'amount', 'suffix' => ' F', 'palette' => array_reverse($palette)])
            </section>
        </div>

        <section class="mr-card">
            <h2><span class="material-icons" aria-hidden="true">list_alt</span>Détail des dépenses <small>{{ $report['count'] > 300 ? '300 plus récentes affichées · l’export contient tout' : $report['count'].' opération(s)' }}</small></h2>
            <div class="mr-table-wrap">
                <table class="mr-table">
                    <thead><tr><th>Date</th><th>Référence</th><th>Nature</th><th>Description</th><th>Point de vente</th><th class="num">Montant</th></tr></thead>
                    <tbody>
                        @foreach($visibleRows as $row)
                            <tr>
                                <td>{{ $row->occurred_at->format('d/m/Y') }}<small>{{ $row->historical ? 'historique' : $row->occurred_at->format('H:i') }}</small></td>
                                <td>{{ $row->reference }}</td>
                                <td>{{ $row->category }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($row->description, 120) }}@if($row->beneficiary)<small>Bénéficiaire : {{ $row->beneficiary }}</small>@endif</td>
                                <td>{{ $row->historical ? 'Siège · historique' : ($row->location ?: 'Caisse générale / siège') }}</td>
                                <td class="num"><b>{{ $money($row->amount) }}</b></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr><td colspan="5">Total des sorties sur la période</td><td class="num">{{ $money($report['total']) }}</td></tr></tfoot>
                </table>
            </div>
        </section>
    @endif

    <p class="mr-note"><span class="material-icons" aria-hidden="true">info</span>Source : journal de caisse. Sont comptées toutes les sorties d’argent : dépenses validées, salaires, primes, fournisseurs, avances et prêts au personnel, emprunts, tontines, remboursements clients et manques de caisse validés.@if(($report['historical_count'] ?? 0) > 0)<br><b>Dont {{ number_format($report['historical_total'], 0, ',', ' ') }} F ({{ $report['historical_count'] }} ligne(s))</b> issus du registre historique : dépenses payées avant la mise en place du système, reprises du fichier Excel de la comptabilité. Elles ne passent pas par la caisse générale et n’en modifient pas le solde.@endif</p>
</main>
@include('finance.management-reports.partials.web-styles')
<script>
(function(){var form=document.querySelector('[data-mr-expense-filters]');if(!form)return;var sync=function(){var mode=form.querySelector('input[name="mode"]:checked').value;form.querySelectorAll('[data-mode-field]').forEach(function(field){var on=field.dataset.modeField===mode;field.hidden=!on;field.querySelectorAll('input,select').forEach(function(input){input.disabled=!on})})};form.querySelectorAll('input[name="mode"]').forEach(function(radio){radio.addEventListener('change',sync)});sync()})();
</script>
@endsection
