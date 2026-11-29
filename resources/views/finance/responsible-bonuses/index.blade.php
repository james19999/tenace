@extends('layouts.admin')

@section('content')
<main class="responsible-bonuses-page">
    <header class="rb-heading">
        <div>
            <span class="rb-eyebrow">SUIVI DE LA RÉMUNÉRATION</span>
            <h1>Primes des responsables</h1>
            <p>Primes calculées sur les commandes livrées depuis le 1er novembre 2026.</p>
        </div>
        <form method="GET" action="{{ route('finance.responsible-bonuses.index') }}" class="rb-period-filter">
            <label for="bonus-month">Mois à consulter</label>
            <input id="bonus-month" type="month" name="month" min="2026-11" value="{{ $month->format('Y-m') }}" required>
            <button type="submit">Afficher</button>
        </form>
    </header>

    @if(session('info'))<div class="rb-notice" role="status">{{ session('info') }}</div>@endif

    <section class="rb-kpis" aria-label="Résumé des primes">
        <article><span>Responsables suivis</span><strong>{{ number_format($totals['managers']) }}</strong></article>
        <article><span>Primes calculées</span><strong>{{ number_format($totals['earned'], 0, ',', ' ') }} F</strong></article>
        <article><span>Déjà versées</span><strong>{{ number_format($totals['paid'], 0, ',', ' ') }} F</strong></article>
        <article class="rb-kpi-balance"><span>Reste à verser</span><strong>{{ number_format($totals['remaining'], 0, ',', ' ') }} F</strong></article>
    </section>

    <section class="rb-panel">
        <div class="rb-panel-heading">
            <div><h2>Résultat par responsable</h2><p>{{ $month->translatedFormat('F Y') }} · commandes livrées uniquement</p></div>
            <span class="rb-currency">Montants en FCFA</span>
        </div>

        <div class="table-responsive rb-table-wrap">
            <table class="rb-table">
                <thead><tr><th>Responsable</th><th>Profil et périmètre</th><th>Commandes livrées</th><th>Ventes livrées</th><th>Prime calculée</th><th>Déjà versée</th><th>Reste à verser</th><th></th></tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td><strong>{{ $row['employee']->name }}</strong><small>{{ $row['employee']->employeeProfile?->job_title ?: 'Poste non renseigné' }}</small></td>
                            <td><span class="rb-profile">{{ $row['profile'] }}</span><small>{{ $row['scope'] }}</small></td>
                            <td>{{ number_format($row['sales_count']) }}</td>
                            <td>{{ number_format($row['sales_total'], 0, ',', ' ') }} F</td>
                            <td><strong>{{ number_format($row['earned'], 0, ',', ' ') }} F</strong></td>
                            <td>{{ number_format($row['paid'], 0, ',', ' ') }} F</td>
                            <td><strong class="{{ $row['remaining'] > 0 ? 'rb-unpaid' : 'rb-settled' }}">{{ number_format($row['remaining'], 0, ',', ' ') }} F</strong></td>
                            <td>@if($row['employee']->employeeProfile?->tracking_id)<a class="rb-detail-link" href="{{ route('employees.payroll.index', $row['employee']->employeeProfile->tracking_id) }}">Voir la paie</a>@else<span class="rb-muted">—</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="rb-empty">Aucun responsable MNG n’est enregistré.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="rb-footnote">Le Big Manager est calculé sur les ventes livrées de l’entreprise. Chaque responsable boutique est calculé sur les livraisons rattachées à sa boutique. Une prime déjà versée est affichée séparément.</p>
    </section>
</main>

<style>
.responsible-bonuses-page{max-width:1500px;margin:0 auto;padding:clamp(14px,2vw,28px);color:var(--app-text,#29313d)}
.rb-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:22px;margin:0 0 20px}.rb-eyebrow{color:var(--app-primary,#84211f);font-size:11px;font-weight:850;letter-spacing:.13em}.rb-heading h1{margin:5px 0;font-size:clamp(25px,3vw,35px);font-weight:850}.rb-heading p,.rb-panel-heading p{margin:0;color:var(--app-muted,#788396);font-size:13px}
.rb-period-filter{display:flex;align-items:end;gap:8px;padding:12px;border:1px solid #e1e4e9;background:#fff}.rb-period-filter label{display:grid;gap:5px;margin:0;color:#687386;font-size:11px;font-weight:750}.rb-period-filter input{height:40px;padding:6px 10px;border:1px solid #d8dde5;color:var(--app-text,#29313d)}.rb-period-filter button{height:40px;padding:0 15px;border:1px solid var(--app-primary,#84211f);background:var(--app-primary,#84211f);color:#fff;font-weight:750}
.rb-notice{padding:12px 15px;margin-bottom:15px;border:1px solid #ead9b7;background:#fff8eb;color:#725526}.rb-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:16px}.rb-kpis article{display:grid;align-content:start;gap:8px;min-width:0;padding:15px;border:1px solid #e0e4ea;background:#fff}.rb-kpis article span{color:#788396;font-size:11px;font-weight:700}.rb-kpis article strong{font-size:clamp(17px,1.7vw,23px);line-height:1.25;overflow-wrap:anywhere}.rb-kpis .rb-kpi-balance{border-top:3px solid var(--app-primary,#84211f)}
.rb-panel{border:1px solid #e0e4ea;background:#fff}.rb-panel-heading{display:flex;justify-content:space-between;align-items:center;gap:15px;padding:18px 18px 14px}.rb-panel-heading h2{margin:0 0 4px;font-size:19px;font-weight:800}.rb-currency{padding:6px 9px;background:#f5f6f8;color:#687386;font-size:11px;font-weight:750;white-space:nowrap}.rb-table-wrap{width:100%}.rb-table{width:100%;min-width:900px;border-collapse:collapse}.rb-table th{padding:11px 12px;background:#f6f7f9;color:#727b8a;font-size:10px;font-weight:800;text-align:left;text-transform:uppercase;white-space:nowrap}.rb-table td{padding:13px 12px;border-top:1px solid #eceef2;font-size:12px;vertical-align:middle;white-space:nowrap}.rb-table td:first-child strong,.rb-table td small{display:block}.rb-table td small{margin-top:4px;color:#7b8492;font-size:10px;white-space:normal}.rb-profile{display:inline-block;padding:4px 7px;background:#f8eded;color:#84211f;font-size:10px;font-weight:800}.rb-detail-link{color:var(--app-primary,#84211f);font-weight:750}.rb-unpaid{color:#a04435}.rb-settled{color:#427753}.rb-muted{color:#8a9099}.rb-empty{padding:30px!important;text-align:center;color:#788396}.rb-footnote{margin:0;padding:13px 16px;border-top:1px solid #eceef2;color:#788396;font-size:11px;line-height:1.5}
@media(max-width:900px){.rb-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:650px){.responsible-bonuses-page{padding:12px 9px}.rb-heading{align-items:stretch;flex-direction:column;gap:13px}.rb-period-filter{display:grid;grid-template-columns:1fr auto;align-items:end}.rb-period-filter label{grid-column:1/-1}.rb-period-filter input{width:100%;min-width:0}.rb-kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}.rb-kpis article{padding:11px}.rb-kpis article strong{font-size:17px}.rb-panel-heading{align-items:flex-start;padding:14px 12px}.rb-panel-heading h2{font-size:17px}.rb-currency{font-size:10px}.rb-footnote{padding:12px}}
</style>
@endsection
