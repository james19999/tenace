@extends('layouts.admin')

@php
    $money = fn ($value) => number_format((int) $value, 0, ',', ' ').' F';
    $activeImports = $imports->whereNull('cancelled_at');
@endphp

@section('content')
<main class="mr-page">
    <header class="mr-hero">
        <div>
            <span class="mr-kicker"><span class="material-icons" aria-hidden="true">history_edu</span>DIRECTION GÉNÉRALE · COMPTABILITÉ</span>
            <h1>Dépenses historiques</h1>
            <p>Dépenses payées avant la mise en place du système, reprises du fichier Excel de la comptabilité. Elles apparaissent dans la fiche globale des dépenses et le rapport général de l’année, <b>sans toucher à la caisse générale</b> : cet argent a déjà été dépensé.</p>
        </div>
        <div class="mr-exports">
            <a class="mr-export is-primary" href="{{ route('finance.management-reports.expenses') }}"><span class="material-icons" aria-hidden="true">receipt_long</span>Fiche globale des dépenses</a>
        </div>
    </header>

    @if(session('success'))<div class="hx-flash is-ok" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="hx-flash is-error" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

    <section class="mr-kpis" aria-label="Synthèse">
        <article class="mr-kpi"><small>Total du registre</small><strong>{{ $money($totalAmount) }}</strong><span>{{ $totalLines }} dépense(s)</span></article>
        <article class="mr-kpi is-gold"><small>Mois couverts</small><strong>{{ $months->count() }}</strong><span>{{ $months->isNotEmpty() ? $months->first()->label.' → '.$months->last()->label : 'aucun import' }}</span></article>
        <article class="mr-kpi is-green"><small>Imports actifs</small><strong>{{ $activeImports->count() }}</strong><span>{{ $imports->count() - $activeImports->count() }} annulé(s)</span></article>
        <article class="mr-kpi is-gold"><small>Caisse générale</small><strong>Inchangée</strong><span>aucun mouvement de caisse créé</span></article>
    </section>

    @if($canManage)
        <section class="mr-card">
            <h2><span class="material-icons" aria-hidden="true">upload_file</span>Importer un fichier Excel <small>une feuille par mois : DATE · DESIGNATIONS · P.U · QUANTITE · MONTANT · TOTAL</small></h2>
            <form method="POST" action="{{ route('finance.historical-expenses.preview') }}" enctype="multipart/form-data" class="hx-upload">
                @csrf
                <label class="hx-file"><span>Fichier (.xlsx)</span><input type="file" name="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required></label>
                <label><span>Année des feuilles</span><input type="number" name="year" min="2015" max="2100" value="{{ old('year', now()->year) }}" required><small>utilisée seulement si le fichier ne contient aucune date</small></label>
                <button class="mr-submit" type="submit"><span class="material-icons" aria-hidden="true">preview</span>Étape 1 : voir l’aperçu</button>
            </form>
            <p class="hx-help">Rien n’est enregistré à cette étape. La page suivante affiche en haut le bouton <b>« Confirmer l’import »</b>, avec les totaux par mois, les corrections appliquées et le classement par nature. Un mois déjà importé ne peut pas l’être une deuxième fois.</p>
        </section>
    @endif

    @if($imports->isNotEmpty())
        <section class="mr-card">
            <h2><span class="material-icons" aria-hidden="true">inventory</span>Imports</h2>
            <div class="mr-table-wrap">
                <table class="mr-table">
                    <thead><tr><th>Référence</th><th>Fichier</th><th>Période</th><th class="num">Dépenses</th><th class="num">Montant</th><th>Importé par</th><th>État</th></tr></thead>
                    <tbody>
                        @foreach($imports as $import)
                            <tr @class(['hx-cancelled' => $import->cancelled_at])>
                                <td><b>{{ $import->reference }}</b></td>
                                <td>{{ $import->file_name }}</td>
                                <td>{{ \Carbon\Carbon::parse($import->period_start)->format('d/m/Y') }} → {{ \Carbon\Carbon::parse($import->period_end)->format('d/m/Y') }}</td>
                                <td class="num">{{ $import->line_count }}</td>
                                <td class="num"><b>{{ $money($import->total_amount) }}</b></td>
                                <td>{{ $import->imported_by_name ?? '—' }}<small>{{ \Carbon\Carbon::parse($import->created_at)->format('d/m/Y H:i') }}</small></td>
                                <td>
                                    @if($import->cancelled_at)
                                        <span class="hx-chip is-off">Annulé</span><small>{{ $import->cancelled_by_name }} · {{ \Carbon\Carbon::parse($import->cancelled_at)->format('d/m/Y') }} · {{ $import->cancel_reason }}</small>
                                    @else
                                        <span class="hx-chip is-on">Actif</span>
                                        @if($canManage)
                                            <details class="hx-cancel">
                                                <summary>Annuler l’import</summary>
                                                <form method="POST" action="{{ route('finance.historical-expenses.cancel', $import->id) }}">
                                                    @csrf
                                                    <input type="text" name="reason" minlength="5" maxlength="500" required placeholder="Motif (ex. : mauvais fichier)">
                                                    <button type="submit">Confirmer l’annulation</button>
                                                </form>
                                            </details>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if($months->isNotEmpty())
        <section class="mr-card">
            <h2><span class="material-icons" aria-hidden="true">calendar_month</span>Dépenses par mois</h2>
            <nav class="mr-years hx-months" aria-label="Mois">
                @foreach($months as $month)
                    <a href="{{ route('finance.historical-expenses.index', ['mois' => $month->key]) }}" @class(['is-active' => $month->key === $selectedMonth])>{{ $month->label }}<small>{{ $money($month->amount) }}</small></a>
                @endforeach
            </nav>
            <form method="GET" class="hx-line-filters">
                <input type="hidden" name="mois" value="{{ $selectedMonth }}">
                <input type="search" name="q" value="{{ $search }}" placeholder="Rechercher une désignation">
                <select name="nature"><option value="">Toutes les natures</option>@foreach($categories as $item)<option value="{{ $item }}" @selected($category === $item)>{{ $item }}</option>@endforeach</select>
                <button class="mr-submit" type="submit">Filtrer</button>
            </form>
            <div class="mr-table-wrap">
                <table class="mr-table hx-lines">
                    <thead><tr><th>Date</th><th>Désignation</th><th>P.U</th><th>Quantité</th><th>Nature</th><th class="num">Montant</th></tr></thead>
                    <tbody>
                        @forelse($lines as $line)
                            @if($line->is_heading)
                                <tr class="hx-heading"><td>{{ \Carbon\Carbon::parse($line->spent_on)->format('d/m/Y') }}</td><td colspan="5">{{ $line->designation }}<small>titre de groupe dans le fichier · sans montant</small></td></tr>
                            @else
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($line->spent_on)->format('d/m/Y') }}</td>
                                    <td>{{ $line->designation }}@if($line->details)<small>Détails : {{ $line->details }}</small>@endif @if($line->group_label && ! str_contains($line->designation, $line->group_label))<small>Groupe : {{ $line->group_label }}</small>@endif @if($line->note)<small class="hx-note">{{ $line->note }}</small>@endif</td>
                                    <td>{{ $line->unit_price ?? '—' }}</td>
                                    <td>{{ $line->quantity ?? '—' }}</td>
                                    <td>
                                        @if($canManage)
                                            <form method="POST" action="{{ route('finance.historical-expenses.category', $line->id) }}" class="hx-category">
                                                @csrf @method('PATCH')
                                                <select name="category" aria-label="Nature de {{ $line->designation }}" onchange="this.form.submit()">@foreach($categories as $item)<option value="{{ $item }}" @selected($line->category === $item)>{{ $item }}</option>@endforeach</select>
                                                <noscript><button type="submit">OK</button></noscript>
                                            </form>
                                        @else
                                            {{ $line->category }}
                                        @endif
                                    </td>
                                    <td class="num"><b>{{ $money($line->amount) }}</b></td>
                                </tr>
                            @endif
                        @empty
                            <tr><td colspan="6" class="mr-empty">Aucune dépense ne correspond à ce filtre.</td></tr>
                        @endforelse
                    </tbody>
                    @if($lines->where('is_heading', false)->isNotEmpty())
                        <tfoot><tr><td colspan="5">Total affiché</td><td class="num">{{ $money($lines->where('is_heading', false)->sum('amount')) }}</td></tr></tfoot>
                    @endif
                </table>
            </div>
        </section>
    @elseif(! $canManage)
        <div class="mr-card mr-empty">Aucune dépense historique n’a encore été importée.</div>
    @endif
</main>
@include('finance.management-reports.partials.web-styles')
@include('finance.management-reports.partials.historical-styles')
@endsection
