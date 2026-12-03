@extends('layouts.admin')

@section('content')
<main class="shop-performance-page">
    <header class="shop-performance-heading">
        <div><span>SUIVI DES BOUTIQUES</span><h1>Performance et primes journalières</h1><p>Chiffre d’affaires des commandes livrées, progression de l’objectif et primes par bénéficiaire.</p></div>
        <div class="shop-performance-target"><small>Objectif par boutique et par jour</small><strong>{{ number_format(\App\Services\DailyShopPerformanceBonusService::DAILY_TARGET,0,',',' ') }} F CFA</strong></div>
    </header>

    <form class="shop-performance-filters" method="GET">
        <label>Journée à consulter<input type="date" name="date" value="{{ $date->toDateString() }}"></label>
        <label>Mois d’historique<input type="month" name="month" value="{{ $month->format('Y-m') }}"></label>
        <button type="submit" class="btn btn-primary">Afficher</button>
    </form>

    <section class="shop-performance-grid" aria-label="Résultats du jour">
        @forelse($daily as $row)
            @php($progress = $row->daily_target > 0 ? min(100, round($row->sales_total / $row->daily_target * 100, 1)) : 0)
            <article class="shop-performance-card">
                <div class="shop-performance-card-head"><h2>{{ $row->shop_name }}</h2><span class="shop-performance-badge {{ $row->target_reached ? 'reached' : '' }}">{{ $row->target_reached ? 'Objectif atteint' : 'En cours' }}</span></div>
                <small>Chiffre d’affaires livré le {{ $date->format('d/m/Y') }}</small>
                <strong class="shop-performance-sales">{{ number_format($row->sales_total,0,',',' ') }} F</strong>
                <div class="shop-performance-bar"><span style="width:{{ $progress }}%"></span></div>
                <div class="shop-performance-meta"><b>{{ number_format($progress,1,',',' ') }} %</b><span>{{ max(0, (int) $row->daily_target - (int) $row->sales_total) ? number_format(max(0, (int) $row->daily_target - (int) $row->sales_total),0,',',' ').' F restants' : 'Objectif atteint' }}</span></div>
                <div class="shop-performance-card-footer"><span>Primes comptabilisées</span><strong>{{ number_format($row->bonus_total,0,',',' ') }} F CFA</strong></div>
            </article>
        @empty
            <div class="shop-performance-empty">Aucune boutique n’a encore de vente livrée enregistrée pour cette journée.</div>
        @endforelse
    </section>

    <section class="shop-performance-panel">
        <div class="shop-performance-panel-head"><div><h2>Bénéficiaires du {{ $date->format('d/m/Y') }}</h2><p>Les primes sont attribuées lorsque la boutique atteint son objectif journalier.</p></div></div>
        <div class="table-responsive"><table class="table shop-performance-table"><thead><tr><th>Boutique</th><th>Employé</th><th>Profil</th><th>Objectif atteint</th><th>Prime du jour</th></tr></thead><tbody>
            @forelse($beneficiaries as $beneficiary)
                <tr><td>{{ $beneficiary->shop_name }}</td><td><strong>{{ $beneficiary->employee_name }}</strong></td><td>{{ $beneficiary->user_type === 'MNG' ? (\Illuminate\Support\Str::contains(\Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii((string) $beneficiary->job_title)), 'big manager') ? 'Big Manager' : 'Responsable boutique') : ($beneficiary->user_type === 'SCR' ? 'Secrétaire' : 'SAV') }}</td><td>{{ $beneficiary->target_reached ? 'Oui' : 'Non' }}</td><td><strong>{{ number_format($beneficiary->bonus_amount,0,',',' ') }} F</strong></td></tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted">Aucun bénéficiaire rattaché aux boutiques pour cette date.</td></tr>
            @endforelse
        </tbody></table></div>
    </section>

    <section class="shop-performance-panel">
        <div class="shop-performance-panel-head"><div><h2>Historique du mois · {{ $month->format('m/Y') }}</h2><p>Une ligne par boutique et par jour, avec le chiffre d’affaires et les primes distribuables.</p></div></div>
        <div class="table-responsive"><table class="table shop-performance-table"><thead><tr><th>Date</th><th>Boutique</th><th>Chiffre livré</th><th>Objectif</th><th>État</th><th>Total des primes</th></tr></thead><tbody>
            @forelse($history as $row)
                <tr><td>{{ \Carbon\Carbon::parse($row->bonus_date)->format('d/m/Y') }}</td><td><strong>{{ $row->shop_name }}</strong></td><td>{{ number_format($row->sales_total,0,',',' ') }} F</td><td>{{ number_format($row->daily_target,0,',',' ') }} F</td><td>{{ $row->target_reached ? 'Atteint' : 'Non atteint' }}</td><td>{{ number_format($row->bonus_total,0,',',' ') }} F</td></tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted">L’historique de ce mois apparaîtra avec les ventes validées.</td></tr>
            @endforelse
        </tbody></table></div>
    </section>
</main>
<style>
.shop-performance-page{max-width:1500px;margin:0 auto;padding:clamp(12px,2vw,24px);color:var(--app-text)}.shop-performance-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:18px;margin-bottom:18px;padding:clamp(18px,3vw,28px);border:1px solid var(--app-border);border-radius:var(--app-radius);background:linear-gradient(120deg,var(--app-surface),color-mix(in srgb,var(--app-primary) 7%,var(--app-surface)))}.shop-performance-heading>div:first-child>span{color:var(--app-primary);font-size:11px;font-weight:850;letter-spacing:.09em}.shop-performance-heading h1{margin:6px 0;font-size:clamp(24px,3vw,34px);font-weight:850}.shop-performance-heading p,.shop-performance-panel-head p{margin:0;color:var(--app-muted)}.shop-performance-target{display:grid;gap:5px;flex:none;padding:12px 15px;border:1px solid var(--app-border);border-radius:10px;background:var(--app-surface)}.shop-performance-target small{color:var(--app-muted);font-weight:700}.shop-performance-target strong{color:var(--app-primary);font-size:20px}.shop-performance-filters{display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;margin-bottom:18px;padding:15px;background:var(--app-surface);border:1px solid var(--app-border);border-radius:var(--app-radius)}.shop-performance-filters label{display:grid;gap:5px;margin:0;color:var(--app-muted);font-size:12px;font-weight:750}.shop-performance-filters input{min-width:200px;min-height:40px;padding:7px 10px;border:1px solid var(--app-border);border-radius:8px;background:var(--app-surface);color:var(--app-text)}.shop-performance-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,310px),1fr));gap:12px;margin-bottom:18px}.shop-performance-card,.shop-performance-panel{min-width:0;padding:clamp(15px,2vw,22px);border:1px solid var(--app-border);border-radius:var(--app-radius);background:var(--app-surface)}.shop-performance-card-head{display:flex;justify-content:space-between;align-items:center;gap:10px}.shop-performance-card h2{margin:0;font-size:18px;font-weight:820}.shop-performance-badge{padding:6px 9px;border-radius:999px;background:color-mix(in srgb,#e17a16 12%,var(--app-surface));color:#9a4c08;font-size:11px;font-weight:800}.shop-performance-badge.reached{background:color-mix(in srgb,#1f9b59 13%,var(--app-surface));color:#16814a}.shop-performance-card>small{display:block;margin-top:12px;color:var(--app-muted)}.shop-performance-sales{display:block;margin:2px 0 10px;color:var(--app-primary);font-size:clamp(27px,4vw,36px);font-weight:900}.shop-performance-bar{height:10px;overflow:hidden;border-radius:99px;background:color-mix(in srgb,var(--app-text) 12%,var(--app-surface))}.shop-performance-bar span{display:block;height:100%;border-radius:inherit;background:var(--app-primary)}.shop-performance-meta{display:flex;justify-content:space-between;gap:10px;margin-top:7px}.shop-performance-meta b{color:var(--app-primary)}.shop-performance-meta span{color:var(--app-muted)}.shop-performance-card-footer{display:flex;justify-content:space-between;gap:12px;margin-top:15px;padding-top:12px;border-top:1px solid var(--app-border)}.shop-performance-card-footer span{color:var(--app-muted)}.shop-performance-card-footer strong{color:var(--app-primary)}.shop-performance-empty{grid-column:1/-1;padding:24px;text-align:center;color:var(--app-muted);background:var(--app-surface);border:1px dashed var(--app-border);border-radius:var(--app-radius)}.shop-performance-panel{margin-bottom:16px}.shop-performance-panel-head{margin-bottom:12px}.shop-performance-panel-head h2{margin:0 0 4px;font-size:19px;font-weight:820}.shop-performance-table{min-width:680px;margin:0;color:var(--app-text)}.shop-performance-table th{color:var(--app-muted);font-size:11px;text-transform:uppercase;background:color-mix(in srgb,var(--app-primary) 6%,var(--app-surface))}.shop-performance-table td{vertical-align:middle}
@media(max-width:620px){.shop-performance-heading{align-items:stretch;flex-direction:column}.shop-performance-target{align-self:flex-start}.shop-performance-filters{align-items:stretch;flex-direction:column}.shop-performance-filters input{width:100%;min-width:0}.shop-performance-filters .btn{width:100%}.shop-performance-meta,.shop-performance-card-footer{align-items:flex-start;flex-direction:column}}
</style>
@endsection
