@extends('layouts.admin')

@section('content')
@php
    $money = fn ($amount) => number_format((int) $amount, 0, ',', ' ').' F';
    $isToday = $date->isToday();
    $previous = $date->copy()->subDay()->toDateString();
    $next = $date->copy()->addDay();
@endphp
<main class="dds-page">
    <header class="dds-hero">
        <div>
            <a href="{{ route('finance.dashboard') }}"><span class="material-icons" aria-hidden="true">arrow_back</span> Comptabilité</a>
            <span class="dds-kicker">DIRECTION GÉNÉRALE · RÉSUMÉ DU JOUR</span>
            <h1>{{ $isToday ? 'Aujourd’hui' : ucfirst($date->translatedFormat('l')) }}, {{ $date->translatedFormat('d F Y') }}</h1>
            <p>Ventes livrées, dépenses, argent remis par les boutiques et état des compartiments, sur une seule page.</p>
        </div>
        <form class="dds-date" method="GET">
            <a class="dds-date-step" href="{{ route('finance.daily-summary.index', ['date' => $previous]) }}" aria-label="Jour précédent"><span class="material-icons" aria-hidden="true">chevron_left</span></a>
            <input type="date" name="date" value="{{ $date->toDateString() }}" max="{{ now()->toDateString() }}" onchange="this.form.submit()" aria-label="Choisir le jour">
            @if($next->lte(now()->startOfDay()))
                <a class="dds-date-step" href="{{ route('finance.daily-summary.index', ['date' => $next->toDateString()]) }}" aria-label="Jour suivant"><span class="material-icons" aria-hidden="true">chevron_right</span></a>
            @else
                <span class="dds-date-step is-disabled" aria-hidden="true"><span class="material-icons">chevron_right</span></span>
            @endif
        </form>
    </header>

    <section class="dds-kpis" aria-label="Chiffres clés">
        <article class="is-primary"><span class="material-icons" aria-hidden="true">storefront</span><div><small>Chiffre d’affaires livré</small><strong>{{ $money($sales_total) }}</strong><em>{{ $shops_reached }} / {{ $sales->count() }} boutique(s) à l’objectif @if($wholesale['amount'] > 0) · grossiste {{ $money($wholesale['amount']) }} @endif</em></div></article>
        <article><span class="material-icons" aria-hidden="true">receipt_long</span><div><small>Dépenses payées</small><strong>{{ $money($payments_total) }}</strong><em>{{ $payments->count() }} paiement(s) · {{ $validated_expenses->count() }} dépense(s) validée(s)</em></div></article>
        <article><span class="material-icons" aria-hidden="true">savings</span><div><small>Argent remis par les boutiques</small><strong>{{ $money($received_total) }}</strong><em>{{ $received_remittances->count() }} remise(s) reçue(s) · {{ $money($pending_total) }} en route</em></div></article>
        <article><span class="material-icons" aria-hidden="true">account_balance</span><div><small>Caisse générale (actuelle)</small><strong>{{ $money($cash_balance) }}</strong><em>{{ $money($unallocated_balance) }} non réparti</em></div></article>
    </section>

    @if($awaiting_director_count > 0)
        <a class="dds-alert" href="{{ route('finance.expenses.index') }}"><span class="material-icons" aria-hidden="true">pending_actions</span><span><strong>{{ $awaiting_director_count }} dépense(s) attendent ta décision</strong> pour un total de {{ $money($awaiting_director_total) }}.</span><span class="material-icons" aria-hidden="true">arrow_forward</span></a>
    @endif

    <section class="dds-panel">
        <header><div><span class="dds-kicker">VENTES</span><h2>Chiffre d’affaires livré par boutique</h2><p>Commandes livrées ce jour. Objectif : {{ $money(\App\Services\DailyShopPerformanceBonusService::DAILY_TARGET) }} par boutique.</p></div><strong class="dds-panel-total">{{ $money($sales_total) }}</strong></header>
        @forelse($sales as $shop)
            <div class="dds-shop">
                <div class="dds-shop-name"><strong>{{ $shop['name'] }}</strong>@if($shop['reached'])<span class="dds-badge is-success">Objectif atteint</span>@endif</div>
                <div class="dds-bar"><span style="width: {{ $shop['progress'] }}%"></span></div>
                <div class="dds-shop-figures"><strong>{{ $money($shop['amount']) }}</strong><small>{{ number_format($shop['progress'], 1, ',', ' ') }} %</small></div>
            </div>
        @empty
            <p class="dds-empty">Aucune boutique active.</p>
        @endforelse
        @if($wholesale['count'] > 0)
            <div class="dds-shop is-wholesale">
                <div class="dds-shop-name"><strong>Ventes grossiste</strong><span class="dds-badge">{{ $wholesale['count'] }} commande(s)</span></div>
                <div></div>
                <div class="dds-shop-figures"><strong>{{ $money($wholesale['amount']) }}</strong><small>hors objectif</small></div>
            </div>
        @endif
    </section>

    <div class="dds-columns">
        <section class="dds-panel">
            <header><div><span class="dds-kicker">DÉPENSES</span><h2>Payées ce jour</h2><p>Argent réellement sorti pour des dépenses.</p></div><strong class="dds-panel-total">{{ $money($payments_total) }}</strong></header>
            @forelse($payments as $payment)
                <div class="dds-line">
                    <div><strong>{{ $payment->expense?->category_name ?: 'Dépense' }}</strong><small>{{ $payment->expense?->reference }} · {{ \Illuminate\Support\Str::limit($payment->expense?->description ?: $payment->expense?->beneficiary, 60) }}@if($payment->expense?->compartment) · {{ $payment->expense->compartment->name }}@endif</small></div>
                    <strong>{{ $money($payment->amount) }}</strong>
                </div>
            @empty
                <p class="dds-empty">Aucune dépense payée ce jour.</p>
            @endforelse

            <h3 class="dds-subtitle">Validées ce jour <span>{{ $money($validated_total) }}</span></h3>
            @forelse($validated_expenses as $expense)
                <div class="dds-line">
                    <div><strong>{{ $expense->category_name ?: 'Dépense' }}</strong><small>{{ $expense->reference }} · {{ $expense->location?->name ?? 'Direction' }} · demandée par {{ $expense->requester?->name ?? '—' }}</small></div>
                    <div class="dds-line-right"><strong>{{ $money($expense->amount) }}</strong><span class="dds-badge {{ $expense->status === 'paid' ? 'is-success' : '' }}">{{ ['authorized_to_pay' => 'À payer', 'partially_paid' => 'Payée en partie', 'paid' => 'Payée'][$expense->status] ?? $expense->status }}</span></div>
                </div>
            @empty
                <p class="dds-empty">Aucune dépense validée ce jour.</p>
            @endforelse
        </section>

        <section class="dds-panel">
            <header><div><span class="dds-kicker">REMISES</span><h2>Argent remis par les boutiques</h2><p>Remises reçues à la caisse générale ce jour.</p></div><strong class="dds-panel-total">{{ $money($received_total) }}</strong></header>
            @forelse($received_remittances as $remittance)
                <div class="dds-line">
                    <div><strong>{{ $remittance->location?->name ?? 'Boutique' }}</strong><small>{{ $remittance->reference }} · période du {{ $remittance->period_start?->format('d/m') }} au {{ $remittance->period_end?->format('d/m') }}</small></div>
                    <div class="dds-line-right"><strong>{{ $money($remittance->received_amount ?? $remittance->handed_over_amount) }}</strong>@if($remittance->status === 'discrepancy_open')<span class="dds-badge is-danger">Écart à résoudre</span>@endif</div>
                </div>
            @empty
                <p class="dds-empty">Aucune remise reçue ce jour.</p>
            @endforelse

            <h3 class="dds-subtitle">Encore en route <span>{{ $money($pending_total) }}</span></h3>
            @forelse($pending_remittances as $remittance)
                <div class="dds-line">
                    <div><strong>{{ $remittance->location?->name ?? 'Boutique' }}</strong><small>{{ $remittance->reference }} · {{ $remittance->status === 'in_transit' ? 'en transit' : 'attend le collecteur' }} depuis le {{ $remittance->created_at?->format('d/m') }}</small></div>
                    <strong>{{ $money($remittance->handed_over_amount) }}</strong>
                </div>
            @empty
                <p class="dds-empty">Aucune remise en attente.</p>
            @endforelse
        </section>
    </div>

    <section class="dds-panel">
        <header><div><span class="dds-kicker">COMPARTIMENTS</span><h2>État de la répartition des fonds</h2><p>Solde actuel de chaque compartiment, avec ce qui est entré et sorti ce jour.</p></div><a class="dds-link" href="{{ route('finance.compartments.index') }}">Répartition des fonds <span class="material-icons" aria-hidden="true">arrow_forward</span></a></header>
        <div class="dds-compartments">
            @foreach($compartments as $compartment)
                <article class="{{ $compartment->key === 'dg_remuneration' ? 'is-dg' : '' }}">
                    <small>{{ $compartment->name }} · {{ (int) $compartment->percentage }} %</small>
                    <strong class="{{ $compartment->balance < 0 ? 'is-negative' : '' }}">{{ $money($compartment->balance) }}</strong>
                    <div class="dds-moves"><span class="is-in">+ {{ $money($compartment->today_in) }}</span><span class="is-out">− {{ $money($compartment->today_out) }}</span></div>
                    @if($compartment->key === 'dg_remuneration' && $compartment->balance > 0)<a href="{{ route('finance.director-wallet.index') }}">Transférer vers mon portefeuille →</a>@endif
                </article>
            @endforeach
        </div>
    </section>
</main>

<style>
.dds-page{display:grid;grid-template-columns:minmax(0,1fr);min-width:0;gap:18px;max-width:1240px;margin:0 auto;padding:clamp(12px,2.5vw,28px);color:var(--app-text,#282f3e)}
.dds-hero{display:flex;justify-content:space-between;align-items:flex-end;gap:20px;flex-wrap:wrap;padding:24px 26px;border-radius:18px;background:linear-gradient(120deg,#5a1816,#8c1d1b 60%,#a8322c);color:#fff;box-shadow:0 16px 40px #5a181630}
.dds-hero a,.dds-hero a .material-icons{color:#fff!important}.dds-hero a{display:inline-flex;align-items:center;gap:5px;opacity:.85;font-size:12px;font-weight:700;text-decoration:none}
.dds-hero a .material-icons{font-size:16px}
.dds-hero .dds-kicker{display:block;margin-top:12px;color:#f7dc9a}
.dds-hero h1{margin:6px 0;color:#fff;font-size:clamp(24px,3.4vw,34px);font-weight:850;letter-spacing:-.02em}
.dds-hero p{margin:0;color:#ffffffb8;font-size:14px}
.dds-kicker{color:var(--app-primary,#8c1d1b);font-size:10px;font-weight:900;letter-spacing:.14em}
.dds-date{display:flex;align-items:center;gap:6px;padding:6px;border-radius:12px;background:#ffffff1f}
.dds-date input{height:38px;padding:0 10px;border:0;border-radius:8px;background:#fff;color:#282f3e;font-weight:700}
.dds-date-step{display:grid!important;place-items:center;width:38px;height:38px;border-radius:8px;background:#ffffff26;color:#fff!important}
.dds-date-step.is-disabled{opacity:.35}
.dds-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}
.dds-kpis article{display:flex;gap:13px;padding:18px;border:1px solid var(--app-border,#e6e1df);border-radius:16px;background:var(--app-surface,#fff)}
.dds-kpis article>.material-icons{flex:0 0 42px;height:42px;display:grid;place-items:center;border-radius:12px;background:#8c1d1b14;color:#8c1d1b}
.dds-kpis article.is-primary>.material-icons{background:#8c1d1b;color:#fff}
.dds-kpis div{display:grid;gap:3px;min-width:0}
.dds-kpis small{color:var(--app-muted,#748097);font-size:12px;font-weight:700}
.dds-kpis strong{font-size:22px;font-weight:850;font-variant-numeric:tabular-nums}
.dds-kpis em{color:var(--app-muted,#748097);font-size:11.5px;font-style:normal}
.dds-alert{display:flex;align-items:center;gap:12px;padding:14px 18px;border:1px solid #f0c87a;border-radius:14px;background:#fff8e8;color:#6b4a0f!important;text-decoration:none!important}
.dds-alert span:nth-child(2){flex:1}
.dds-panel{padding:20px 22px;border:1px solid var(--app-border,#e6e1df);border-radius:18px;background:var(--app-surface,#fff)}
.dds-panel>header{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;margin-bottom:14px}
.dds-panel h2{margin:4px 0 3px;font-size:18px;font-weight:800}
.dds-panel header p{margin:0;color:var(--app-muted,#748097);font-size:12.5px}
.dds-panel-total{font-size:20px;font-weight:850;white-space:nowrap;font-variant-numeric:tabular-nums}
.dds-shop{display:grid;grid-template-columns:minmax(150px,1.1fr) 2fr minmax(120px,auto);align-items:center;gap:16px;padding:11px 0;border-top:1px solid var(--app-border,#eee)}
.dds-shop-name{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.dds-bar{height:9px;border-radius:999px;background:#8c1d1b14;overflow:hidden}
.dds-bar span{display:block;height:100%;border-radius:inherit;background:linear-gradient(90deg,#8c1d1b,#c9473d)}
.dds-shop-figures{display:grid;justify-items:end}
.dds-shop-figures strong{font-variant-numeric:tabular-nums}
.dds-shop-figures small{color:var(--app-muted,#748097);font-size:11px}
.dds-shop.is-wholesale{opacity:.85}
.dds-badge{display:inline-block;padding:3px 8px;border-radius:999px;background:#eef0f4;color:#5b6475;font-size:10.5px;font-weight:800;white-space:nowrap}
.dds-badge.is-success{background:#e3f4ea;color:#1f7a45}
.dds-badge.is-danger{background:#fde8e6;color:#a2271f}
.dds-columns{display:grid;grid-template-columns:1fr 1fr;gap:18px;align-items:start}
.dds-line{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:10px 0;border-top:1px solid var(--app-border,#eee)}
.dds-line>div:first-child{display:grid;gap:2px;min-width:0}
.dds-line small{color:var(--app-muted,#748097);font-size:11.5px}
.dds-line strong{font-variant-numeric:tabular-nums;white-space:nowrap}
.dds-line-right{display:grid;justify-items:end;gap:3px}
.dds-subtitle{display:flex;justify-content:space-between;margin:18px 0 4px;color:var(--app-muted,#748097);font-size:12px;font-weight:850;letter-spacing:.06em;text-transform:uppercase}
.dds-subtitle span{color:var(--app-text,#282f3e)}
.dds-empty{margin:0;padding:12px 0;border-top:1px solid var(--app-border,#eee);color:var(--app-muted,#748097);font-size:13px}
.dds-link{display:inline-flex;align-items:center;gap:4px;color:var(--app-primary,#8c1d1b);font-size:13px;font-weight:800;white-space:nowrap}
.dds-link .material-icons{font-size:16px}
.dds-compartments{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.dds-compartments article{display:grid;gap:5px;padding:14px;border:1px solid var(--app-border,#eee);border-radius:14px;background:var(--app-surface-alt,#faf8f7)}
.dds-compartments article.is-dg{border-color:#d6ae63;background:#fffaf0}
.dds-compartments small{color:var(--app-muted,#748097);font-size:11.5px;font-weight:700}
.dds-compartments strong{font-size:18px;font-weight:850;font-variant-numeric:tabular-nums}
.dds-compartments strong.is-negative{color:#b3261e}
.dds-compartments a{color:#8a6420;font-size:12px;font-weight:800}
.dds-moves{display:flex;gap:10px;font-size:11.5px;font-weight:700}
.dds-moves .is-in{color:#1f7a45}
.dds-moves .is-out{color:#a2271f}
@media(max-width:1100px){.dds-kpis,.dds-compartments{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:820px){.dds-columns{grid-template-columns:1fr}.dds-shop{grid-template-columns:1fr auto}.dds-bar{grid-column:1/-1;grid-row:2}}
@media(max-width:560px){.dds-kpis{grid-template-columns:1fr 1fr;gap:8px}.dds-kpis article{flex-direction:column;gap:8px;padding:12px}.dds-kpis article>.material-icons{flex:0 0 auto;width:34px;height:34px;font-size:18px}.dds-kpis strong{font-size:17px;overflow-wrap:anywhere}.dds-kpis small{font-size:11px}.dds-kpis em{font-size:10.5px}.dds-compartments{grid-template-columns:1fr 1fr;gap:8px}.dds-compartments article{padding:11px}.dds-compartments article.is-dg{grid-column:1/-1}.dds-compartments strong{font-size:15px;overflow-wrap:anywhere}.dds-compartments small{font-size:10.5px}.dds-hero{padding:20px}.dds-panel{padding:16px}.dds-panel>header{flex-direction:column}}
</style>
@endsection
