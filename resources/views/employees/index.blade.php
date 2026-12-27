@extends('layouts.admin')

@section('content')
<main class="container-fluid employee-crm">
    <header class="ec-heading">
        <div><span class="ec-eyebrow">ÉQUIPE TENACOS</span><h1>Dossiers employés</h1><p>Coordonnées, salaire du mois et commissions à payer pour chaque membre de l’équipe.</p></div>
        <a class="btn btn-outline-primary" href="{{ route('useradminlist') }}"><span class="material-icons">manage_accounts</span>Comptes et accès</a>
    </header>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <section class="ec-stats"><article><span>Employés actifs</span><strong>{{ number_format($activeCount) }}</strong></article><article><span>Comptes désactivés</span><strong>{{ number_format($inactiveCount) }}</strong></article><article><span>Résultats affichés</span><strong>{{ $employees->total() }}</strong></article></section>

    @php
        $fmt = fn ($v) => number_format((int) $v, 0, ',', ' ').' F';
        $payrollTotals = array_merge(['salary' => 0, 'salary_remaining' => 0, 'salaried' => 0, 'commission_due' => 0, 'commission_earned' => 0, 'sales_bonus' => 0, 'performance_bonus' => 0], $payrollTotals ?? []);
        $payrollRows = $payrollRows ?? [];
        $month = $month ?? now()->startOfMonth();
    @endphp
    <section class="ec-pay">
        <div class="ec-pay-head">
            <div><h2>Ce que l’entreprise doit à l’équipe</h2><p>Salaires de {{ $month->translatedFormat('F Y') }} (payés en {{ $month->copy()->addMonthNoOverflow()->translatedFormat('F Y') }}) pour les employés dont le salaire est configuré, et commissions sur commandes livrées des responsables boutique et du manager pas encore versées.</p></div>
            <form method="GET" action="{{ route('employees.index') }}" class="ec-month">
                @foreach(['q','role','status'] as $keep)@if(!empty($filters[$keep]))<input type="hidden" name="{{ $keep }}" value="{{ $filters[$keep] }}">@endif @endforeach
                <label>Mois<input type="month" class="form-control" name="month" value="{{ $month->format('Y-m') }}" onchange="this.form.submit()"></label>
            </form>
        </div>
        <div class="ec-stats ec-stats-pay">
            <article><span>Salaires du mois</span><strong>{{ $fmt($payrollTotals['salary']) }}</strong><small>{{ $payrollTotals['salaried'] }} employé(s) avec salaire configuré</small></article>
            <article><span>Salaires restant à verser</span><strong>{{ $fmt($payrollTotals['salary_remaining']) }}</strong><small>avances du mois et versements de {{ $month->copy()->addMonthNoOverflow()->translatedFormat('F') }} déduits</small></article>
            <article><span>Commissions à payer</span><strong>{{ $fmt($payrollTotals['commission_due']) }}</strong><small>{{ $fmt($payrollTotals['commission_earned']) }} gagnées ce mois · ventes livrées {{ $fmt($payrollTotals['sales_bonus']) }} · performance {{ $fmt($payrollTotals['performance_bonus']) }}</small></article>
            <article class="is-total"><span>Total à payer</span><strong>{{ $fmt($payrollTotals['salary_remaining'] + $payrollTotals['commission_due']) }}</strong><small>reste salaires + commissions</small></article>
        </div>
    </section>

    <section class="ec-card">
        <form class="ec-filters" method="GET" action="{{ route('employees.index') }}">
            <label class="ec-search">Rechercher<input class="form-control" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nom, téléphone, poste ou service"></label>
            <label>Rôle<select class="form-control" name="role"><option value="">Tous les rôles</option>@foreach($roles as $key=>$label)<option value="{{ $key }}" @selected(($filters['role'] ?? '')===$key)>{{ $label }}</option>@endforeach</select></label>
            <label>État du compte<select class="form-control" name="status"><option value="">Tous</option><option value="active" @selected(($filters['status'] ?? '')==='active')>Actif</option><option value="inactive" @selected(($filters['status'] ?? '')==='inactive')>Désactivé</option></select></label>
            <div class="ec-filter-actions"><button class="btn btn-primary">Filtrer</button><a class="btn btn-light" href="{{ route('employees.index') }}">Effacer</a></div>
        </form>

        <div class="table-responsive"><table class="table ec-table"><thead><tr><th>Employé</th><th>Poste / service</th><th>Téléphone</th><th>Rôle du compte</th><th>Boutique confiée</th><th>Salaire {{ $month->translatedFormat('M Y') }}</th><th>Commissions à payer</th><th>État</th><th></th></tr></thead><tbody>
            @forelse($employees as $employee)
                <tr><td><strong>{{ $employee->name }}</strong><small>{{ $employee->email }}</small></td><td>{{ $employee->employeeProfile?->job_title ?? 'Poste non renseigné' }}<small>{{ $employee->employeeProfile?->department ?? 'Service non renseigné' }}</small></td><td>{{ $employee->phone ?: '—' }}</td><td>{{ $roles[$employee->user_type] ?? 'Autre' }}</td><td>{{ $employee->responsibleStockLocations->pluck('name')->join(', ') ?: 'Aucune' }}</td>
                    @php $pay = isset($payrollRows[$employee->id]) ? array_merge(['salary' => null, 'salary_remaining' => 0, 'is_manager' => false, 'commission_due' => 0, 'commission_earned' => 0, 'sales_bonus' => 0, 'performance_bonus' => 0], $payrollRows[$employee->id]) : null; @endphp
                    <td>@if($pay && $pay['salary'] !== null)<strong>{{ $fmt($pay['salary']) }}</strong><small>
                        @if($pay['salary_remaining'] > 0)
                            <span class="ec-pill is-due">Reste {{ $fmt($pay['salary_remaining']) }}</span>
                        @else
                            <span class="ec-pill is-paid">Payé</span>
                        @endif
                        @if(($pay['salary_advanced'] ?? 0) > 0)
                            <span class="ec-pill is-advance">Avance {{ $fmt($pay['salary_advanced']) }}</span>
                        @endif
                        @if(!empty($pay['presence']) && ($pay['presence_adjustment'] ?? 0) !== 0)
                            <span class="ec-presence">
                                Contractuel {{ $fmt($pay['base_salary'] ?? 0) }} · présence {{ $pay['presence_adjustment'] > 0 ? '+' : '−' }} {{ $fmt(abs($pay['presence_adjustment'])) }}
                                @if($pay['presence']['absence_deduction'])<br>Absences ({{ $pay['presence']['absent_days'] }} j) : − {{ $fmt($pay['presence']['absence_deduction']) }}@endif
                                @if($pay['presence']['late_deduction'])<br>Retards : − {{ $fmt($pay['presence']['late_deduction']) }}@endif
                                @if($pay['presence']['overtime_amount'])<br>Heures sup validées : + {{ $fmt($pay['presence']['overtime_amount']) }}@endif
                                @if($pay['presence']['prize_amount'])<br>Prix d’assiduité : + {{ $fmt($pay['presence']['prize_amount']) }}@endif
                            </span>
                        @endif
                    </small>@else<span class="ec-muted">Non configuré</span>@endif</td>
                    <td>@if($pay && ($pay['is_manager'] || $pay['performance_bonus'] > 0))@if($pay['commission_due'] > 0)<span class="ec-pill is-due ec-pill-lg">À payer {{ $fmt($pay['commission_due']) }}</span>@else<strong>{{ $fmt(0) }}</strong>@endif<small>
                        @if($pay['commission_earned'] === 0)
                            Aucune prime ce mois
                        @elseif($pay['commission_due'] === 0)
                            <span class="ec-pill is-paid">Versée</span>
                        @else
                            sur {{ $fmt($pay['commission_earned']) }} gagnées
                        @endif
                        @if($pay['sales_bonus'] > 0)
                            <br>Prime sur ventes livrées : {{ $fmt($pay['sales_bonus']) }}
                        @endif
                        @if($pay['performance_bonus'] > 0)
                            <br>Prime de performance ajoutée au salaire : {{ $fmt($pay['performance_bonus']) }}
                        @endif
                    </small>@else<span class="ec-muted">—</span>@endif</td><td><span class="ec-status {{ $employee->active ? 'is-active' : 'is-inactive' }}">{{ $employee->active ? 'Actif' : 'Désactivé' }}</span></td><td><a class="btn btn-sm btn-outline-primary" href="{{ route('employees.show',$employee->employeeProfile->tracking_id) }}">Ouvrir le dossier</a></td></tr>
            @empty<tr><td colspan="9" class="ec-empty">Aucun employé ne correspond à cette recherche.</td></tr>@endforelse
        </tbody></table></div>
        <div class="ec-pagination">{{ $employees->onEachSide(1)->links() }}</div>
    </section>
</main>
<style>
.employee-crm{max-width:1500px;padding:clamp(14px,2vw,28px);color:var(--app-text)}.ec-heading{display:flex;justify-content:space-between;align-items:center;gap:20px;margin-bottom:20px}.ec-eyebrow{font-size:11px;letter-spacing:.08em;font-weight:800;color:var(--app-primary)}.ec-heading h1{margin:5px 0;font-size:clamp(25px,3vw,34px);font-weight:850}.ec-heading p{max-width:780px;margin:0;color:var(--app-muted);line-height:1.55}.ec-heading .btn{display:flex;align-items:center;gap:7px;white-space:nowrap}.ec-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:16px}.ec-stats article,.ec-card{background:var(--app-surface);border:1px solid color-mix(in srgb,var(--app-text) 14%,var(--app-surface));border-radius:var(--app-radius);padding:clamp(14px,2vw,22px)}.ec-stats article span,.ec-stats article strong{display:block}.ec-stats article span{color:var(--app-muted);font-size:13px}.ec-stats article strong{margin-top:5px;color:var(--app-primary);font-size:25px}.ec-filters{display:grid;grid-template-columns:minmax(220px,1.6fr) minmax(160px,.8fr) minmax(150px,.7fr) auto;align-items:end;gap:10px;margin-bottom:16px}.ec-filters label{display:block;margin:0;color:var(--app-text);font-size:13px;font-weight:700}.ec-filters .form-control{margin-top:5px}.ec-filter-actions{display:flex;gap:7px}.ec-table{min-width:1040px;margin:0;color:var(--app-text)}.ec-table th{background:color-mix(in srgb,var(--app-primary) 7%,var(--app-surface));color:var(--app-muted);font-size:11px;text-transform:uppercase;white-space:nowrap}.ec-table td{vertical-align:middle}.ec-table td strong,.ec-table td small{display:block}.ec-table td small{margin-top:3px;color:var(--app-muted)}.ec-status{display:inline-block;padding:5px 9px;border-radius:20px;font-size:12px;font-weight:700}.ec-status.is-active{background:#e8f5eb;color:#187b36}.ec-status.is-inactive{background:#f2e9e9;color:#8a3434}.ec-pay{margin-bottom:16px}.ec-pay-head{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;margin-bottom:10px}.ec-pay-head h2{margin:0;font-size:19px;font-weight:800}.ec-pay-head p{margin:4px 0 0;color:var(--app-muted);font-size:13px}.ec-month label{margin:0;font-size:13px;font-weight:700}.ec-month .form-control{margin-top:5px;min-width:170px}.ec-stats-pay article small{display:block;margin-top:4px;color:var(--app-muted);font-size:12px}.ec-stats-pay article.is-total{border-color:var(--app-primary)}.ec-due{color:#b45309}.ec-ok{color:#187b36;font-weight:700}.ec-muted{color:var(--app-muted)}.ec-table td{white-space:normal}.ec-pill{display:inline-block;margin:4px 4px 0 0;padding:4px 10px;border-radius:999px;font-size:12.5px;font-weight:800;line-height:1.3;white-space:nowrap}.ec-pill.is-due{background:#fff1e0;color:#b45309;border:1px solid #f6c98f}.ec-pill.is-paid{background:#e8f5eb;color:#187b36;border:1px solid #b5dfc0}.ec-pill.is-advance{background:#e8f0fb;color:#1d4f91;border:1px solid #bcd0ee}.ec-pill-lg{font-size:14px;padding:5px 12px}html[data-app-theme=dark] .ec-pill.is-due{background:#3a2a14;color:#f7b968;border-color:#6b4a1d}html[data-app-theme=dark] .ec-pill.is-paid{background:#173322;color:#7fd39a;border-color:#2b5a3b}html[data-app-theme=dark] .ec-pill.is-advance{background:#16263d;color:#8fb6ec;border-color:#2c4870}.ec-presence{display:block;margin-top:4px;font-size:12px;line-height:1.45;color:var(--app-muted)}.ec-empty{text-align:center;padding:30px!important;color:var(--app-muted)}.ec-pagination{display:flex;justify-content:center;overflow-x:auto;margin-top:14px}.ec-pagination .pagination{flex-wrap:wrap;justify-content:center}.ec-pagination .page-link{color:var(--app-primary)}.ec-pagination .page-item.active .page-link{background:var(--app-primary);border-color:var(--app-primary);color:var(--app-primary-contrast)}
@media(max-width:800px){.ec-filters{grid-template-columns:repeat(2,minmax(0,1fr))}.ec-heading{align-items:flex-start}}
@media(max-width:560px){.ec-pay-head{display:block}.ec-month{margin-top:10px}.employee-crm{padding:12px 9px}.ec-heading{display:block}.ec-heading .btn{margin-top:12px;width:max-content}.ec-filters{grid-template-columns:minmax(0,1fr)}.ec-filter-actions .btn{flex:1}}
</style>
@endsection
