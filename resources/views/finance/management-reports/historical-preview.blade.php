@extends('layouts.admin')

@php
    $money = fn ($value) => number_format((int) $value, 0, ',', ' ').' F';
    $blocked = $conflicts->isNotEmpty();
    $palette = ['#8c1d1b', '#b5473f', '#d6ae63', '#9b6e2e', '#5a0e10', '#c97a4a', '#7d8597', '#e0c48a'];
@endphp

@section('content')
<main class="mr-page">
    <header class="mr-hero">
        <div>
            <span class="mr-kicker"><span class="material-icons" aria-hidden="true">preview</span>DÉPENSES HISTORIQUES · APERÇU AVANT IMPORT</span>
            <h1>{{ $fileName }}</h1>
            <p>{{ $parsed['count'] }} dépenses du {{ \Carbon\Carbon::parse($parsed['period_start'])->format('d/m/Y') }} au {{ \Carbon\Carbon::parse($parsed['period_end'])->format('d/m/Y') }}. Rien n’est encore enregistré. Vérifie les totaux, puis confirme l’import.</p>
        </div>
    </header>

    <section class="mr-kpis" aria-label="Synthèse">
        <article class="mr-kpi"><small>Total à importer</small><strong>{{ $money($parsed['total']) }}</strong><span>{{ $parsed['count'] }} dépense(s)</span></article>
        <article class="mr-kpi is-gold"><small>Mois</small><strong>{{ count($parsed['months']) }}</strong><span>{{ $parsed['months'][0]['label'] }} → {{ end($parsed['months'])['label'] }}</span></article>
        <article class="mr-kpi is-gold"><small>Corrections et remarques</small><strong>{{ count($parsed['warnings']) }}</strong><span>détaillées ci-dessous</span></article>
        <article class="mr-kpi is-green"><small>Caisse générale</small><strong>Inchangée</strong><span>aucun mouvement de caisse</span></article>
    </section>

    <div class="hx-confirm-bar">
        <div>
            <strong>{{ $blocked ? 'Import impossible : mois déjà importés' : 'Étape 2 sur 2 : vérifie puis confirme' }}</strong>
            <span>{{ $parsed['count'] }} dépenses · {{ $money($parsed['total']) }} · la caisse générale ne sera pas modifiée</span>
        </div>
        <div class="hx-confirm-actions">
            <a class="hx-secondary" href="{{ route('finance.historical-expenses.index') }}">Annuler</a>
            @unless($blocked)
                <form method="POST" action="{{ route('finance.historical-expenses.store') }}" data-hx-confirm>
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <button class="mr-submit" type="submit"><span class="material-icons" aria-hidden="true">task_alt</span>Confirmer l’import</button>
                </form>
            @endunless
        </div>
    </div>

    @if($blocked)
        <div class="hx-flash is-error" role="alert">Ces mois sont déjà dans le registre : <b>{{ $conflicts->pluck('label')->implode(', ') }}</b>. Pour éviter les doublons, annule d’abord l’import existant, ou retire ces feuilles du fichier.</div>
    @endif

    <div class="mr-grid">
        <section class="mr-card">
            <h2><span class="material-icons" aria-hidden="true">calendar_month</span>Totaux par mois</h2>
            <div class="mr-table-wrap">
                <table class="mr-table">
                    <thead><tr><th>Mois</th><th class="num">Dépenses</th><th class="num">Total retenu</th><th class="num">TOTAL du fichier</th></tr></thead>
                    <tbody>
                        @foreach($parsed['months'] as $month)
                            <tr @class(['hx-conflict' => $conflicts->contains('key', $month['key'])])>
                                <td><b>{{ $month['label'] }}</b><small>feuille « {{ $month['sheet'] }} »</small></td>
                                <td class="num">{{ $month['count'] }}</td>
                                <td class="num"><b>{{ $money($month['total']) }}</b></td>
                                <td class="num">
                                    @if($month['file_total'] === null) — @elseif($month['file_total'] === $month['total'])<span class="hx-chip is-on">{{ $money($month['file_total']) }} ✓</span>@else<span class="hx-chip is-warn">{{ $money($month['file_total']) }}</span><small>écart {{ $money($month['total'] - $month['file_total']) }}</small>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr><td>Total</td><td class="num">{{ $parsed['count'] }}</td><td class="num">{{ $money($parsed['total']) }}</td><td></td></tr></tfoot>
                </table>
            </div>
        </section>
        <section class="mr-card">
            <h2><span class="material-icons" aria-hidden="true">donut_small</span>Classement par nature <small>modifiable après l’import</small></h2>
            @include('finance.management-reports.partials.bar-list', ['items' => $categoriesSummary->map(fn ($c) => (object) ['label' => $c->label, 'amount' => $c->amount, 'note' => ' · '.$c->count.' ligne(s)']), 'valueKey' => 'amount', 'suffix' => ' F', 'noteKey' => 'note', 'palette' => $palette])
        </section>
    </div>

    @if($parsed['warnings'] !== [])
        <section class="mr-card">
            <h2><span class="material-icons" aria-hidden="true">rule</span>Corrections appliquées et remarques</h2>
            <ul class="hx-warnings">@foreach($parsed['warnings'] as $warning)<li>{{ $warning }}</li>@endforeach</ul>
            <p class="hx-help">Les lignes sans montant sont gardées comme détails de la ligne au-dessus (ex. : TVM, Visite, Assurance sous « Mutation voiture »), ou comme titre des lignes qui suivent (ex. : « Paiement de loyer »). Elles ne sont jamais comptées deux fois.</p>
        </section>
    @endif

    <section class="mr-card">
        <h2><span class="material-icons" aria-hidden="true">list_alt</span>Lignes lues dans le fichier</h2>
        @foreach($parsed['months'] as $month)
            <details class="hx-month">
                <summary><b>{{ $month['label'] }}</b> · {{ $month['count'] }} dépense(s) · {{ $money($month['total']) }}</summary>
                <div class="mr-table-wrap">
                    <table class="mr-table hx-lines">
                        <thead><tr><th>Date</th><th>Désignation</th><th>Nature</th><th class="num">Montant</th></tr></thead>
                        <tbody>
                            @foreach($linesByMonth->get($month['key'], collect()) as $line)
                                @if($line['is_heading'])
                                    <tr class="hx-heading"><td>{{ \Carbon\Carbon::parse($line['spent_on'])->format('d/m/Y') }}</td><td colspan="3">{{ $line['designation'] }}<small>titre de groupe · sans montant</small></td></tr>
                                @else
                                    <tr>
                                        <td>{{ \Carbon\Carbon::parse($line['spent_on'])->format('d/m/Y') }}</td>
                                        <td>{{ $line['designation'] }}@if($line['details'])<small>Détails : {{ $line['details'] }}</small>@endif @if($line['note'])<small class="hx-note">{{ $line['note'] }}</small>@endif</td>
                                        <td>{{ $line['category'] }}</td>
                                        <td class="num"><b>{{ $money($line['amount']) }}</b></td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @endforeach
    </section>

    <div class="hx-actions">
        <a class="hx-secondary" href="{{ route('finance.historical-expenses.index') }}">Annuler</a>
        @unless($blocked)
            <form method="POST" action="{{ route('finance.historical-expenses.store') }}" data-hx-confirm>
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <button class="mr-submit" type="submit"><span class="material-icons" aria-hidden="true">task_alt</span>Confirmer l’import de {{ $money($parsed['total']) }}</button>
            </form>
        @endunless
    </div>
</main>
@include('finance.management-reports.partials.web-styles')
@include('finance.management-reports.partials.historical-styles')
<script>
(function(){var sent=false;document.querySelectorAll('[data-hx-confirm]').forEach(function(form){form.addEventListener('submit',function(event){if(sent){event.preventDefault();return}sent=true;document.querySelectorAll('[data-hx-confirm] button').forEach(function(b){b.disabled=true;b.lastChild.textContent='Import en cours…'})})})})();
</script>
@endsection
