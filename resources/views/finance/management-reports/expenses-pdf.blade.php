@php
    $money = fn ($value) => number_format((int) $value, 0, ',', ' ').' F';
    $docTitle = $filters['mode'] === 'year' ? 'Fiche globale des dépenses '.$filters['year'] : 'Fiche globale des dépenses';
    $docKicker = 'TENACE TOGO · DIRECTION GÉNÉRALE · COMPTABILITÉ';
    $docSubtitle = 'Toutes les sorties d’argent '.($filters['mode'] === 'year' ? 'de l’année '.$filters['year'] : $filters['label']).' · '.$filters['location_name'];
    $docMeta = [
        'Période' => $filters['from']->format('d/m/Y').' → '.$filters['to']->format('d/m/Y'),
        'Référence' => $reference,
        'Édité le' => $generatedAt->format('d/m/Y à H:i'),
        'Édité par' => $generatedBy,
    ];
    $palette = ['#8c1d1b', '#b5473f', '#d6ae63', '#9b6e2e', '#5a0e10', '#c97a4a', '#7d8597', '#e0c48a'];
    $months = $report['by_month'];
@endphp
@extends('finance.management-reports.pdf-layout')

@section('content')
    <table class="kpis">
        <tr>
            <td><span>Total des sorties</span><strong>{{ $money($report['total']) }}</strong><small>{{ $report['count'] }} opération(s)</small></td>
            <td class="gold"><span>Retours en caisse</span><strong>{{ $money($report['returns_total']) }}</strong><small>avances et achats restitués</small></td>
            <td class="green"><span>Dépenses nettes</span><strong>{{ $money($report['net_total']) }}</strong><small>sorties − retours</small></td>
            <td class="gold"><span>Plus grosse dépense</span><strong>{{ $report['largest'] ? $money($report['largest']->amount) : '—' }}</strong><small>{{ $report['largest'] ? \Illuminate\Support\Str::limit($report['largest']->category.' · '.$report['largest']->occurred_at->format('d/m/Y'), 40) : 'aucune' }}</small></td>
        </tr>
    </table>

    @if($report['count'] === 0)
        <p class="note">Aucune dépense n’est enregistrée sur cette période (journal de caisse et registre historique).</p>
    @else
        <h2 class="section">Évolution des dépenses <small>· montant payé chaque mois</small></h2>
        <table class="panel"><tr><td>
            @include('finance.management-reports.partials.column-chart', ['items' => $months, 'valueKey' => 'amount', 'height' => 120, 'color' => '#8c1d1b'])
        </td></tr></table>

        <h2 class="section">Répartition par nature de dépense</h2>
        <table class="panel"><tr><td>
            @include('finance.management-reports.partials.bar-list', ['items' => $report['by_category']->map(fn ($c) => (object) ['label' => $c->label, 'amount' => $c->amount, 'note' => ' · '.number_format($c->share, 1, ',', ' ').' %']), 'valueKey' => 'amount', 'suffix' => ' F', 'noteKey' => 'note', 'palette' => $palette])
        </td></tr></table>

        <table style="width:100%;margin-top:4px;">
            <tr>
                <td style="width:50%;padding:0 6px 0 0;vertical-align:top;border:0;">
                    <h2 class="section">Par mois</h2>
                    <table class="data">
                        <thead><tr><th>Mois</th><th class="num">Opérations</th><th class="num">Montant</th></tr></thead>
                        <tbody>@foreach($months as $month)<tr><td>{{ $month->long_label }}</td><td class="num">{{ $month->count }}</td><td class="num">{{ $money($month->amount) }}</td></tr>@endforeach</tbody>
                        <tfoot><tr><td>Total</td><td class="num">{{ $report['count'] }}</td><td class="num">{{ $money($report['total']) }}</td></tr></tfoot>
                    </table>
                </td>
                <td style="width:50%;padding:0 0 0 6px;vertical-align:top;border:0;">
                    <h2 class="section">Par point de vente</h2>
                    <table class="data">
                        <thead><tr><th>Point de vente</th><th class="num">Opérations</th><th class="num">Montant</th></tr></thead>
                        <tbody>@foreach($report['by_location'] as $location)<tr><td>{{ $location->label }}</td><td class="num">{{ $location->count }}</td><td class="num">{{ $money($location->amount) }}</td></tr>@endforeach</tbody>
                    </table>
                    <h2 class="section">Par nature</h2>
                    <table class="data">
                        <thead><tr><th>Nature</th><th class="num">Part</th><th class="num">Montant</th></tr></thead>
                        <tbody>@foreach($report['by_category'] as $category)<tr><td>{{ $category->label }}</td><td class="num">{{ number_format($category->share, 1, ',', ' ') }} %</td><td class="num">{{ $money($category->amount) }}</td></tr>@endforeach</tbody>
                    </table>
                </td>
            </tr>
        </table>

        <div class="page-break"></div>
        <h2 class="section">Détail de toutes les dépenses <small>· {{ $report['count'] }} opération(s), du {{ $filters['from']->format('d/m/Y') }} au {{ $filters['to']->format('d/m/Y') }}</small></h2>
        <table class="data">
            <thead><tr><th style="width:11%">Date</th><th style="width:14%">Référence</th><th style="width:16%">Nature</th><th>Description</th><th style="width:13%">Point de vente</th><th class="num" style="width:12%">Montant</th></tr></thead>
            <tbody>
                @foreach($report['rows'] as $row)
                    <tr>
                        <td>{{ $row->occurred_at->format('d/m/Y') }}<br><span class="muted">{{ $row->historical ? 'historique' : $row->occurred_at->format('H:i') }}</span></td>
                        <td>{{ $row->reference }}</td>
                        <td>{{ $row->category }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($row->description, 140) }}@if($row->beneficiary)<br><span class="muted">Bénéficiaire : {{ $row->beneficiary }}</span>@endif</td>
                        <td>{{ $row->historical ? 'Siège · historique' : ($row->location ?: 'Caisse générale / siège') }}</td>
                        <td class="num">{{ $money($row->amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="5">Total des sorties</td><td class="num">{{ $money($report['total']) }}</td></tr>
                @if($report['returns_total'] > 0)
                    <tr><td colspan="5">Retours en caisse</td><td class="num">− {{ $money($report['returns_total']) }}</td></tr>
                    <tr><td colspan="5">Dépenses nettes</td><td class="num">{{ $money($report['net_total']) }}</td></tr>
                @endif
            </tfoot>
        </table>
    @endif

    <p class="note">Source : journal de caisse TENACE (sorties vers l’extérieur : dépenses validées, salaires, primes, fournisseurs, avances, prêts, emprunts, tontines, remboursements et manques de caisse validés). Les retours en caisse correspondent aux avances et achats de matériel restitués.@if(($report['historical_count'] ?? 0) > 0)<br><b>Dont {{ number_format($report['historical_total'], 0, ',', ' ') }} F ({{ $report['historical_count'] }} ligne(s))</b> issus du registre historique : dépenses payées avant la mise en place du système, reprises du fichier Excel de la comptabilité. Elles ne passent pas par la caisse générale et n’en modifient pas le solde.@endif</p>

    <table class="signature">
        <tr>
            <td>Préparé par<div class="line">{{ $generatedBy }}</div></td>
            <td>Visa de la Direction Générale<div class="line">&nbsp;</div></td>
        </tr>
    </table>
@endsection
