@extends('layouts.admin')

@section('content')
<main class="employee-self-service">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('info'))<div class="alert alert-info">{{ session('info') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <header class="ess-heading"><div><span>MON ESPACE PERSONNEL</span><h1>{{ $activePage === 'purchases' ? 'Achats de matériel' : 'Bonjour '.$employee->name }}</h1><p>{{ $activePage === 'purchases' ? 'Envoie les besoins d’achat au DG, puis joins les reçus après avoir reçu les fonds.' : 'Ton salaire, tes demandes et tes remboursements réunis au même endroit.' }}</p></div><div class="ess-heading-actions"><small><span class="material-icons" aria-hidden="true">storefront</span>{{ $employeeShopLocation?->name ?? 'Boutique non renseignée' }}</small>@if($activePage === 'payroll')<a class="ess-primary-link" href="#ess-new-advance"><span class="material-icons" aria-hidden="true">add</span>Faire une demande</a>@endif</div></header>

    @if($activePage === 'payroll')
        <a class="ess-mystery-teaser" href="{{ route('employee-mystery-box.index') }}">
            <span class="ess-mystery-stars" aria-hidden="true"></span>
            <span class="ess-mystery-gift" aria-hidden="true">
                <svg viewBox="0 0 64 64"><defs><linearGradient id="essGiftBody" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#c13a33"/><stop offset="1" stop-color="#6d1113"/></linearGradient><linearGradient id="essGiftGold" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#b8893f"/><stop offset=".5" stop-color="#f7dc9a"/><stop offset="1" stop-color="#b8893f"/></linearGradient></defs><rect x="12" y="30" width="40" height="27" rx="2" fill="url(#essGiftBody)"/><rect x="9" y="22" width="46" height="10" rx="2" fill="url(#essGiftBody)"/><rect x="29" y="22" width="6" height="35" fill="url(#essGiftGold)"/><path d="M32 22C26 11 15 13 19 20c2 3 8 3 13 2zM32 22c6-11 17-9 13-2-2 3-8 3-13 2z" fill="url(#essGiftGold)"/><circle cx="32" cy="21.5" r="3" fill="#f7dc9a"/></svg>
            </span>
            <span class="ess-mystery-copy"><small>MA BOÎTE MYSTÈRE — RÉCOMPENSES DE FIN D’ANNÉE 2026</small><strong>Ta récompense t’attend dans la <em>boîte mystère</em></strong><span>Enveloppe, vivres, congés ou retraite stratégique : découvre les avantages que la Direction Générale t’a attribués.</span></span>
            <span class="ess-mystery-cta">Découvrir ma récompense <span class="material-icons" aria-hidden="true">arrow_forward</span></span>
        </a>
        <style>
        .ess-mystery-teaser{position:relative;isolation:isolate;display:flex;align-items:center;gap:18px;overflow:hidden;margin:0 0 16px;padding:18px 22px;border:1px solid #d6ae6355;border-radius:16px;background:radial-gradient(ellipse at 12% 50%,#5a1816 0,#2a0b0c 55%,#170708 100%);color:#fff;text-decoration:none!important;box-shadow:0 14px 34px #3a0d0c40;transition:transform .25s,box-shadow .25s}
        .ess-mystery-teaser:hover{transform:translateY(-2px);box-shadow:0 18px 40px #3a0d0c5c;color:#fff}
        .ess-mystery-teaser:before{position:absolute;z-index:-1;content:"";inset:0;background:linear-gradient(105deg,transparent 30%,#f7dc9a1f 45%,transparent 60%);background-size:250% 100%;animation:ess-mystery-shine 5s ease-in-out infinite}
        .ess-mystery-stars{position:absolute;z-index:-1;inset:0;background-image:radial-gradient(1px 1px at 20% 30%,#fff9 50%,transparent),radial-gradient(1px 1px at 63% 18%,#f7dc9acc 50%,transparent),radial-gradient(1.5px 1.5px at 82% 70%,#fff8 50%,transparent),radial-gradient(1px 1px at 42% 80%,#f7dc9a99 50%,transparent),radial-gradient(1px 1px at 91% 25%,#fff7 50%,transparent),radial-gradient(1.5px 1.5px at 33% 12%,#f7dc9aaa 50%,transparent);animation:ess-mystery-twinkle 3.5s ease-in-out infinite}
        .ess-mystery-gift{position:relative;flex:0 0 58px;width:58px;height:58px;display:grid;place-items:center;border-radius:50%;background:radial-gradient(circle,#f7dc9a40 0,transparent 70%)}
        .ess-mystery-gift svg{width:50px;height:50px;filter:drop-shadow(0 6px 10px #0006);animation:ess-mystery-bounce 2.6s ease-in-out infinite}
        .ess-mystery-copy{display:grid;gap:3px;flex:1;min-width:0}
        .ess-mystery-copy small{color:#e2c07c;font-size:10px;font-weight:850;letter-spacing:.14em}
        .ess-mystery-copy strong{font-size:17px;line-height:1.25;font-weight:800}
        .ess-mystery-copy strong em{font-family:Georgia,'Times New Roman',serif;font-style:italic;font-weight:700;background:linear-gradient(90deg,#d6ae63,#fbe7b0,#d6ae63);-webkit-background-clip:text;background-clip:text;color:transparent}
        .ess-mystery-copy>span{color:#f3e6e2b3;font-size:12.5px;line-height:1.45}
        .ess-mystery-cta{display:inline-flex;align-items:center;gap:6px;flex:0 0 auto;padding:10px 16px;border-radius:999px;background:linear-gradient(115deg,#c99a4c,#f7dc9a 50%,#c99a4c);background-size:200% 100%;color:#3a0d0c;font-size:13px;font-weight:850;box-shadow:0 6px 16px #d6ae6340;transition:background-position .5s}
        .ess-mystery-teaser:hover .ess-mystery-cta{background-position:100% 0}
        .ess-mystery-cta .material-icons{font-size:17px;transition:transform .25s}
        .ess-mystery-teaser:hover .ess-mystery-cta .material-icons{transform:translateX(3px)}
        @keyframes ess-mystery-shine{0%,100%{background-position:120% 0}50%{background-position:-20% 0}}
        @keyframes ess-mystery-twinkle{50%{opacity:.45}}
        @keyframes ess-mystery-bounce{0%,100%{transform:translateY(0) rotate(-3deg)}50%{transform:translateY(-4px) rotate(3deg)}}
        @media(max-width:640px){.ess-mystery-teaser{flex-wrap:wrap;padding:16px}.ess-mystery-copy{min-width:calc(100% - 80px)}.ess-mystery-copy strong{font-size:15px}.ess-mystery-cta{width:100%;justify-content:center}}
        @media(prefers-reduced-motion:reduce){.ess-mystery-teaser *,.ess-mystery-teaser:before{animation:none!important}}
        </style>
    @endif

    @if($activePage==='payroll')
    @include('attendance.partials.my-month')
    <section class="ess-summary" aria-label="Résumé de ta situation">
        <article class="ess-summary-salary"><span class="ess-summary-icon material-icons" aria-hidden="true">payments</span><div>
            <span>{{ $hasSalesBonus ? 'Salaire + prime disponible ce mois · report inclus' : 'Salaire disponible ce mois · report inclus' }}</span>
            <strong>{{ $currentPeriod ? number_format($currentPeriod->salary_amount + $currentSalesBonus + $dailySalaryBonusMonthTotal,0,',',' ').' F CFA' : ($profile->monthly_salary ? number_format($profile->monthly_salary + $currentSalesBonus + $dailySalaryBonusMonthTotal,0,',',' ').' F CFA' : ($hasSalesBonus || $dailySalaryBonusMonthTotal > 0 ? number_format($currentSalesBonus + $dailySalaryBonusMonthTotal,0,',',' ').' F CFA' : 'À renseigner')) }}</strong>
            <small>
                @if($hasSalesBonus && $profile->monthly_salary)
                    Salaire du mois : {{ number_format($currentPeriod ? max(0,$currentPeriod->salary_amount - $currentPeriod->carry_forward_in) : $profile->monthly_salary,0,',',' ') }} F CFA · prime sur ventes livrées : {{ number_format($currentSalesBonus,0,',',' ') }} F CFA · prime de performance ajoutée au salaire : {{ number_format($dailySalaryBonusMonthTotal,0,',',' ') }} F CFA (prime sur ventes dont {{ number_format($currentSalesBonusPaid,0,',',' ') }} F déjà versés)
                    @if($currentPeriod && $currentPeriod->carry_forward_in > 0)
                        · report : {{ number_format($currentPeriod->carry_forward_in,0,',',' ') }} F CFA
                    @endif
                @elseif($hasSalesBonus)
                    Prime cumulée sur les commandes livrées ce mois : {{ number_format($currentSalesBonus,0,',',' ') }} F CFA. Le salaire contractuel reste à renseigner.
                @endif
                @if($profile->monthly_salary)
                <br>
                @if($profile->salary_effective_from)
                    Salaire mensuel contractuel : {{ number_format($profile->monthly_salary,0,',',' ') }} F CFA. @if($currentPeriod && $currentPeriod->period_start->greaterThan(now()))<strong>Exceptionnellement, ton salaire de {{ $currentPeriod->period_start->translatedFormat('F Y') }} est débloqué dès l’ouverture des boîtes mystère.</strong> Le solde de décembre non retiré y est reporté. @else Le salaire est disponible dès le début du mois. @endif
                @else
                    Demande à l’administration de renseigner ton salaire.
                @endif
                @endif
            </small>
        </div></article>
        <article class="ess-summary-available"><span class="ess-summary-icon material-icons" aria-hidden="true">account_balance_wallet</span><div><span>Solde salarial disponible</span><strong>{{ number_format($availableForAdvance,0,',',' ') }} F CFA</strong><small>Après déduction des versements, des avances déjà remises et des demandes en attente.</small></div></article>
    </section>

    @if($dailyShopPerformance && $dailyShopPerformance['shops']->isNotEmpty())
        <section class="ess-card ess-daily-performance" aria-label="Performance de la boutique">
            <div class="ess-card-head"><span class="ess-section-icon material-icons" aria-hidden="true">trending_up</span><div><span class="ess-section-kicker">PERFORMANCE DE LA BOUTIQUE · {{ \Carbon\Carbon::parse($dailyShopPerformance['date'])->format('d/m/Y') }}</span><h2>Objectif du jour</h2><p>Le chiffre d’affaires se met à jour avec les commandes livrées et validées. Le bonus du jour est comptabilisé séparément.</p></div></div>
            @if($dailyShopPerformance['shops']->count() === 1)
                @php
                    $dailyShop = $dailyShopPerformance['shops']->first();
                @endphp
                <div class="ess-daily-shop-name">{{ $dailyShop['shop_name'] }}</div>
                <div class="ess-daily-main-metric"><div><span>Chiffre d’affaires livré aujourd’hui</span><strong>{{ number_format($dailyShop['sales'],0,',',' ') }} F</strong></div><span class="ess-daily-status {{ $dailyShop['reached'] ? 'is-reached' : '' }}">{{ $dailyShop['reached'] ? 'Objectif atteint' : 'Objectif en cours' }}</span></div>
                <div class="ess-daily-progress" role="progressbar" aria-valuenow="{{ min(100, (int) $dailyShop['progress']) }}" aria-valuemin="0" aria-valuemax="100"><span style="width:{{ min(100, $dailyShop['progress']) }}%"></span></div>
                <div class="ess-daily-progress-meta"><strong>{{ number_format($dailyShop['progress'],1,',',' ') }} % atteint</strong><span>{{ $dailyShop['remaining'] ? number_format($dailyShop['remaining'],0,',',' ').' F restants' : 'Objectif atteint' }}</span></div>
                <div class="ess-daily-facts"><div><span>Objectif journalier</span><strong>{{ number_format($dailyShop['target'],0,',',' ') }} F CFA</strong></div><div><span>Bonus du jour</span><strong>{{ number_format($dailyShop['bonus'],0,',',' ') }} F CFA</strong></div></div>
            @else
                <div class="ess-daily-main-metric"><div><span>Chiffre d’affaires livré aujourd’hui · toutes les boutiques</span><strong>{{ number_format($dailyShopPerformance['sales'],0,',',' ') }} F</strong></div><span class="ess-daily-status {{ $dailyShopPerformance['remaining'] === 0 ? 'is-reached' : '' }}">{{ $dailyShopPerformance['remaining'] === 0 ? 'Objectifs atteints' : 'Suivi des boutiques' }}</span></div>
                <div class="ess-daily-progress" role="progressbar" aria-valuenow="{{ min(100, (int) $dailyShopPerformance['progress']) }}" aria-valuemin="0" aria-valuemax="100"><span style="width:{{ min(100, $dailyShopPerformance['progress']) }}%"></span></div>
                <div class="ess-daily-progress-meta"><strong>{{ number_format($dailyShopPerformance['progress'],1,',',' ') }} % de l’objectif cumulé</strong><span>{{ number_format($dailyShopPerformance['remaining'],0,',',' ') }} F restants</span></div>
                <div class="ess-daily-shop-grid">@foreach($dailyShopPerformance['shops'] as $dailyShop)<article><strong>{{ $dailyShop['shop_name'] }}</strong><span>{{ number_format($dailyShop['sales'],0,',',' ') }} F / {{ number_format($dailyShop['target'],0,',',' ') }} F</span><small>{{ $dailyShop['reached'] ? 'Objectif atteint' : number_format($dailyShop['remaining'],0,',',' ').' F restants' }} · Bonus : {{ number_format($dailyShop['bonus'],0,',',' ') }} F</small></article>@endforeach</div>
            @endif
            <div class="ess-daily-monthly-goal">
                <div class="ess-daily-monthly-heading"><strong>Objectif mensuel de la boutique</strong><span>{{ number_format($dailyShopPerformance['monthly_sales'],0,',',' ') }} F / {{ number_format($dailyShopPerformance['monthly_target'],0,',',' ') }} F</span></div>
                <div class="ess-daily-progress" role="progressbar" aria-label="Avancement de l’objectif mensuel" aria-valuenow="{{ min(100, (int) $dailyShopPerformance['monthly_progress']) }}" aria-valuemin="0" aria-valuemax="100"><span style="width:{{ min(100, $dailyShopPerformance['monthly_progress']) }}%"></span></div>
                <div class="ess-daily-progress-meta"><strong>{{ number_format($dailyShopPerformance['monthly_progress'],1,',',' ') }} % atteint</strong><span>{{ $dailyShopPerformance['monthly_remaining'] ? number_format($dailyShopPerformance['monthly_remaining'],0,',',' ').' F restants' : 'Objectif mensuel atteint' }}</span></div>
            </div>
            <div class="ess-daily-month"><span>Total des primes de performance enregistrées ce mois</span><strong>{{ number_format($dailyShopBonusMonthTotal,0,',',' ') }} F CFA</strong></div>
            @if($dailyShopPerformance['bonus'] > 0)
                @if(!$dailyShopBonusRequest || in_array($dailyShopBonusRequest->status, ['rejected', 'cancelled'], true))
                    <div class="ess-daily-claim"><div><strong>Prime disponible aujourd’hui : {{ number_format($dailyShopPerformance['bonus'],0,',',' ') }} F CFA</strong><span>Choisis comment tu souhaites la recevoir.</span></div><form method="POST" action="{{ route('employees.self-service.daily-bonus.store') }}" data-employee-bonus-confirm-action="cash" data-bonus-amount="{{ $dailyShopPerformance['bonus'] }}">@csrf<input type="hidden" name="payout_method" value="cash"><button type="submit">Réclamer ma prime à la caisse</button></form><form method="POST" action="{{ route('employees.self-service.daily-bonus.store') }}" data-employee-bonus-confirm-action="salary" data-bonus-amount="{{ $dailyShopPerformance['bonus'] }}">@csrf<input type="hidden" name="payout_method" value="salary"><button type="submit" class="is-secondary">Ajouter à mon salaire</button></form></div>
                @else
                    @php
                        $dailyRequestStatusLabel = ['requested'=>'Demande envoyée au caissier général','added_to_salary'=>'Ajoutée au salaire de ce mois','paid'=>'Payée par le caissier général','rejected'=>'Demande refusée','cancelled'=>'Demande annulée'][$dailyShopBonusRequest->status] ?? 'Demande enregistrée';
                    @endphp
                    <p class="ess-daily-claim-status"><strong>{{ $dailyRequestStatusLabel }}</strong> · {{ number_format($dailyShopBonusRequest->amount,0,',',' ') }} F CFA @if($dailyShopBonusRequest->cashier_note) · {{ $dailyShopBonusRequest->cashier_note }}@endif</p>
                    @if($dailyShopBonusRequest->status === 'requested' && $dailyShopBonusRequest->payout_method === 'cash')<form method="POST" action="{{ route('employees.self-service.daily-bonus.cancel', $dailyShopBonusRequest->id) }}" data-employee-bonus-confirm-action="cancel" data-bonus-amount="{{ $dailyShopBonusRequest->amount }}">@csrf<button class="ess-daily-cancel" type="submit">Annuler ma demande</button></form>@endif
                @endif
            @endif
            @if($unclaimedDailyBonuses->isNotEmpty())
                @php $currentMonthStart = now()->startOfMonth()->toDateString(); @endphp
                <div class="ess-unclaimed-bonuses">
                    <div class="ess-unclaimed-head"><div><strong>Primes des jours précédents à réclamer</strong><span>Choisis comment recevoir chaque prime : faire la demande de retrait, ou l’ajouter à ton salaire. Elles restent disponibles 60 jours.</span></div><b>{{ number_format($unclaimedDailyBonuses->sum('bonus_amount'),0,',',' ') }} F CFA</b></div>
                    @foreach($unclaimedDailyBonuses as $unclaimed)
                        @php $unclaimedDate = \Carbon\Carbon::parse($unclaimed->bonus_date)->toDateString(); @endphp
                        <article>
                            <div><strong>{{ number_format($unclaimed->bonus_amount,0,',',' ') }} F CFA</strong><span>{{ \Carbon\Carbon::parse($unclaimedDate)->translatedFormat('l d/m/Y') }} · {{ $unclaimed->shops }}</span></div>
                            <div class="ess-unclaimed-actions">
                                <form method="POST" action="{{ route('employees.self-service.daily-bonus.store') }}" data-employee-bonus-confirm-action="cash" data-bonus-amount="{{ $unclaimed->bonus_amount }}">@csrf<input type="hidden" name="payout_method" value="cash"><input type="hidden" name="bonus_date" value="{{ $unclaimedDate }}"><button type="submit">Réclamer ma prime</button></form>
                                @if($unclaimedDate >= $currentMonthStart)
                                    <form method="POST" action="{{ route('employees.self-service.daily-bonus.store') }}" data-employee-bonus-confirm-action="salary" data-bonus-amount="{{ $unclaimed->bonus_amount }}">@csrf<input type="hidden" name="payout_method" value="salary"><input type="hidden" name="bonus_date" value="{{ $unclaimedDate }}"><button type="submit" class="is-secondary">Ajouter à mon salaire</button></form>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
                <style>.ess-unclaimed-bonuses{margin-top:14px;padding:14px;border:1px solid var(--app-border);border-left:3px solid var(--app-primary);border-radius:10px}.ess-unclaimed-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:6px}.ess-unclaimed-head>div{display:grid;gap:3px}.ess-unclaimed-head span{color:var(--app-muted);font-size:12px}.ess-unclaimed-head>b{color:var(--app-primary);font-size:18px;white-space:nowrap}.ess-unclaimed-bonuses article{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 0;border-top:1px solid var(--app-border)}.ess-unclaimed-bonuses article>div:first-child{display:grid;gap:3px;min-width:0}.ess-unclaimed-bonuses article span{color:var(--app-muted);font-size:12px;overflow-wrap:anywhere}.ess-unclaimed-actions{display:flex;flex-wrap:wrap;gap:8px}.ess-unclaimed-actions form{margin:0}.ess-unclaimed-actions button{padding:8px 12px;border:1px solid var(--app-primary);border-radius:7px;background:var(--app-primary);color:#fff;font-weight:750}.ess-unclaimed-actions button.is-secondary{background:transparent;color:var(--app-primary)}@media(max-width:560px){.ess-unclaimed-bonuses article{flex-direction:column;align-items:stretch}.ess-unclaimed-actions form,.ess-unclaimed-actions button{width:100%}}</style>
            @endif
            <div class="employee-bonus-confirm" data-employee-bonus-confirm aria-hidden="true"><div class="employee-bonus-confirm-card" role="dialog" aria-modal="true" aria-labelledby="employee-bonus-confirm-title"><button type="button" data-employee-bonus-close aria-label="Fermer">×</button><span class="material-icons" aria-hidden="true">payments</span><h2 id="employee-bonus-confirm-title">Confirmer ton choix</h2><p data-employee-bonus-copy></p><div><button type="button" data-employee-bonus-close>Retour</button><button type="button" data-employee-bonus-submit>Confirmer</button></div></div></div>
            @if($dailyShopPerformanceHistory->isNotEmpty())
                <details class="ess-daily-history"><summary>Historique journalier du mois</summary><div class="table-responsive"><table class="table ess-table"><thead><tr><th>Date</th><th>Boutique(s)</th><th>Ventes livrées</th><th>Prime comptabilisée</th></tr></thead><tbody>@foreach($dailyShopPerformanceHistory as $dailyHistory)<tr><td>{{ \Carbon\Carbon::parse($dailyHistory->bonus_date)->format('d/m/Y') }}</td><td>{{ $dailyHistory->shops }}</td><td>{{ number_format($dailyHistory->sales_total,0,',',' ') }} F</td><td>{{ number_format($dailyHistory->bonus_amount,0,',',' ') }} F</td></tr>@endforeach</tbody></table></div></details>
            @endif
            @if($dailyShopBonusRequestHistory->isNotEmpty())
                <details class="ess-daily-history"><summary>Suivi des choix et paiements de primes · 60 dernières demandes</summary><div class="table-responsive"><table class="table ess-table"><thead><tr><th>Date</th><th>Montant</th><th>Choix</th><th>État</th><th>Traité par / date</th><th></th></tr></thead><tbody>@foreach($dailyShopBonusRequestHistory as $bonusRequest)<tr><td>{{ \Carbon\Carbon::parse($bonusRequest->bonus_date)->format('d/m/Y') }}</td><td>{{ number_format($bonusRequest->amount,0,',',' ') }} F</td><td>{{ $bonusRequest->payout_method === 'cash' ? 'Caisse générale' : 'Salaire du mois' }}</td><td>{{ ['requested'=>'En attente du caissier','added_to_salary'=>'Ajoutée au salaire','paid'=>'Payée','rejected'=>'Refusée','cancelled'=>'Annulée par l’employé'][$bonusRequest->status] ?? $bonusRequest->status }}@if($bonusRequest->cashier_note)<small class="d-block">{{ $bonusRequest->cashier_note }}</small>@endif</td><td>{{ $bonusRequest->status === 'cancelled' ? 'Annulée par '.($bonusRequest->handler_name ?: 'toi') : ($bonusRequest->handler_name ?: '—') }}{{ $bonusRequest->handled_at ? ' · '.\Carbon\Carbon::parse($bonusRequest->handled_at)->format('d/m/Y H:i') : '' }}</td><td>@if($bonusRequest->status === 'requested' && $bonusRequest->payout_method === 'cash')<form method="POST" action="{{ route('employees.self-service.daily-bonus.cancel', $bonusRequest->id) }}" data-employee-bonus-confirm-action="cancel" data-bonus-amount="{{ $bonusRequest->amount }}">@csrf<button type="submit" class="ess-daily-cancel">Annuler</button></form>@endif</td></tr>@endforeach</tbody></table></div></details>
            @endif
            <style>.ess-daily-claim{display:flex;align-items:center;flex-wrap:wrap;gap:9px;margin-top:12px;padding:14px;border:1px solid var(--app-border);border-radius:10px}.ess-daily-claim>div{display:grid;gap:3px;flex:1 1 100%}.ess-daily-claim>div strong{color:var(--app-primary)}.ess-daily-claim>div span,.ess-daily-claim-status{color:var(--app-muted);font-size:13px}.ess-daily-claim form{margin:0}.ess-daily-claim button,.ess-daily-cancel{padding:9px 13px;border:1px solid var(--app-primary);border-radius:7px;background:var(--app-primary);color:#fff;font-weight:750}.ess-daily-claim button.is-secondary,.ess-daily-cancel{background:transparent;color:var(--app-primary)}.ess-daily-claim-status{margin:12px 0 0}.ess-daily-claim-status strong{color:var(--app-primary)}.ess-daily-monthly-goal{display:grid;gap:8px;margin-top:18px;padding:14px;border:1px solid var(--app-border);border-radius:9px}.ess-daily-monthly-heading{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap}.ess-daily-monthly-heading span{color:var(--app-muted)}.employee-bonus-confirm{position:fixed;inset:0;z-index:1200;display:none;place-items:center;padding:18px;background:#10182899}.employee-bonus-confirm.is-open{display:grid}.employee-bonus-confirm-card{position:relative;width:min(440px,100%);padding:26px;background:var(--app-surface,#fff);border:1px solid var(--app-border,#ddd);border-radius:12px;box-shadow:0 20px 60px #0003;color:var(--app-text,#283142)}.employee-bonus-confirm-card>[data-employee-bonus-close]{position:absolute;right:12px;top:8px;border:0;background:none;font-size:26px}.employee-bonus-confirm-card>.material-icons{color:var(--app-primary)}.employee-bonus-confirm-card h2{margin:12px 0}.employee-bonus-confirm-card p{color:var(--app-muted)}.employee-bonus-confirm-card>div{display:flex;justify-content:flex-end;gap:8px;margin-top:20px}.employee-bonus-confirm-card>div button{padding:9px 14px;border:1px solid var(--app-border);border-radius:6px;background:transparent;font-weight:750}.employee-bonus-confirm-card>div [data-employee-bonus-submit]{border-color:var(--app-primary);background:var(--app-primary);color:#fff}</style>
            <script>(function(){if(window.__employeeBonusChoiceModal)return;window.__employeeBonusChoiceModal=true;var form=null,modal=document.querySelector('[data-employee-bonus-confirm]'),copy=modal&&modal.querySelector('[data-employee-bonus-copy]');if(!modal)return;var fmt=function(v){return new Intl.NumberFormat('fr-FR').format(Number(v)||0)};document.addEventListener('submit',function(e){var f=e.target.closest('[data-employee-bonus-confirm-action]');if(!f)return;e.preventDefault();form=f;var a=f.dataset.employeeBonusConfirmAction,amount=fmt(f.dataset.bonusAmount)+' F CFA';copy.textContent=a==='cash'?'Envoyer une demande de '+amount+' au caissier général ? Tu pourras l’annuler tant qu’il ne l’a pas traitée.':a==='salary'?'Confirmer l’ajout de '+amount+' au salaire de ce mois ? Ce choix sera enregistré immédiatement.':'Annuler ta demande de '+amount+' ? Elle sera retirée de la file et le caissier ne pourra plus la traiter.';modal.classList.add('is-open');modal.setAttribute('aria-hidden','false')});modal.querySelectorAll('[data-employee-bonus-close]').forEach(function(b){b.addEventListener('click',function(){modal.classList.remove('is-open');modal.setAttribute('aria-hidden','true');form=null})});modal.querySelector('[data-employee-bonus-submit]').addEventListener('click',function(){if(form)form.submit()})})();</script>
        </section>
    @endif

    @if($employee->user_type === 'LVS')
        <section class="ess-card ess-bonus-card" aria-label="Prime hebdomadaire">
            <div class="ess-card-head"><span class="ess-section-icon material-icons" aria-hidden="true">workspace_premium</span><div><span class="ess-section-kicker">PRIME LIVREUR · DU LUNDI AU SAMEDI</span><h2>Ta prime cette semaine</h2><p>Le montant évolue avec tes livraisons éligibles, ta rapidité et ta présence. C’est une estimation jusqu’à la validation du manager.</p></div></div>
            <div class="ess-bonus-total"><span>Prime estimée à ce stade</span><strong>{{ number_format($courierBonusEstimate,0,',',' ') }} F CFA</strong><small>Semaine du {{ \Carbon\Carbon::parse($courierBonusWeek->week_start)->format('d/m') }} au {{ \Carbon\Carbon::parse($courierBonusWeek->week_end)->format('d/m/Y') }} · actualisée à l’ouverture de cette page</small></div>
            <p class="ess-bonus-note"><span class="material-icons" aria-hidden="true">info</span>Après la fin de la semaine, le responsable boutique vérifie les résultats et le manager valide le montant. Si tu as droit à une prime, tu recevras une notification pour demander son retrait à la caisse générale.</p>

            @if($courierPayoutOptions->isNotEmpty())
                <div class="ess-bonus-withdrawals"><h3>Primes prêtes au retrait</h3>
                    @foreach($courierPayoutOptions as $payoutOption)
                        <article><div><strong>{{ number_format($payoutOption->total_amount,0,',',' ') }} F CFA</strong><span>Semaine du {{ \Carbon\Carbon::parse($payoutOption->week_start)->format('d/m') }} au {{ \Carbon\Carbon::parse($payoutOption->week_end)->format('d/m/Y') }}</span>@if($payoutOption->payout_status === 'rejected' && $payoutOption->manager_note)<small>À corriger : {{ $payoutOption->manager_note }}</small>@endif</div><form method="POST" action="{{ route('employees.self-service.bonus-payouts.store', $payoutOption->id) }}" onsubmit="const b=this.querySelector('button');if(b)b.disabled=true">@csrf<button class="ess-bonus-request-button"><span class="material-icons" aria-hidden="true">payments</span>{{ $payoutOption->payout_status === 'rejected' ? 'Renvoyer la demande' : 'Demander le retrait' }}</button></form></article>
                    @endforeach
                </div>
            @endif

            @if($courierPayoutHistory->isNotEmpty())
                <div class="ess-bonus-withdrawals">
                    <h3>Suivi de mes retraits</h3>
                    @foreach($courierPayoutHistory as $payoutHistory)
                        @php
                            $payoutStatusLabel = match ($payoutHistory->status) {
                                'requested' => 'En attente du caissier général',
                                'approved' => 'À retirer à la caisse générale',
                                'paid' => 'Argent remis',
                                'rejected' => 'Demande à corriger',
                                default => 'En cours',
                            };
                        @endphp
                        <article>
                            <div>
                                <strong>{{ number_format($payoutHistory->amount, 0, ',', ' ') }} F CFA</strong>
                                <span>Semaine du {{ \Carbon\Carbon::parse($payoutHistory->week_start)->format('d/m') }} au {{ \Carbon\Carbon::parse($payoutHistory->week_end)->format('d/m/Y') }}</span>
                                @if($payoutHistory->manager_note)
                                    <small>{{ $payoutHistory->manager_note }}</small>
                                @endif
                                @if($payoutHistory->status === 'paid')
                                    <a class="ess-bonus-receipt-link" href="{{ route('courier-bonuses.payouts.receipt', $payoutHistory->id) }}" target="_blank" rel="noopener">
                                        <span class="material-icons" aria-hidden="true">print</span>Imprimer les deux bons
                                    </a>
                                @endif
                            </div>
                            <b class="ess-status ess-status-{{ $payoutHistory->status }}">{{ $payoutStatusLabel }}</b>
                        </article>
                    @endforeach
                </div>
            @elseif($courierPayoutOptions->isEmpty())
                <p class="ess-empty ess-bonus-empty">Après la fin de la semaine et la validation du manager, tu pourras demander ton retrait ici. Le caissier général devra autoriser ta demande ; tu pourras ensuite retirer l’argent à la caisse générale.</p>
            @endif
        </section>
    @endif

    <section class="ess-card ess-request-card" id="ess-new-advance"><div class="ess-card-head"><span class="ess-section-icon material-icons" aria-hidden="true">request_quote</span><div><span class="ess-section-kicker">BESOIN D’ARGENT</span><h2>Demander une avance ou un prêt</h2><p>Choisis le type de demande et indique le montant. La Direction te répondra ici.</p></div></div>
        <form class="ess-request-form" method="POST" action="{{ route('employees.self-service.advances.store') }}" onsubmit="const b=this.querySelector('button:not([type]),button[type=submit]');if(b){b.disabled=true}return true">@csrf<input type="hidden" name="submission_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            <label>Type de demande<select class="form-control" name="advance_type" id="ess-advance-type" required><option value="salary_advance">Avance sur salaire</option><option value="loan">Prêt à rembourser séparément</option></select></label>
            <label>Montant demandé (F CFA)<input class="form-control" id="ess-advance-amount" data-salary-max="{{ $salaryAdvanceRemainingCap }}" type="number" name="amount" min="1" max="{{ $salaryAdvanceRemainingCap > 0 ? $salaryAdvanceRemainingCap : '' }}" step="1" required><small id="ess-advance-cap">@if($salaryAdvanceMonthlyCap > 0)Plafond d’avance du mois : {{ number_format($salaryAdvanceMonthlyCap,0,',',' ') }} F CFA (30 % du salaire mensuel). Il reste {{ number_format($salaryAdvanceRemainingCap,0,',',' ') }} F CFA demandables, même si ton solde salarial disponible est nul.@else Le salaire mensuel contractuel n’est pas encore renseigné ou actif ; une avance ne peut pas être calculée. La demande de prêt reste possible.@endif</small></label>
            <label>Motif<textarea class="form-control" name="reason" rows="3" maxlength="2000" required placeholder="Explique brièvement le motif de ta demande"></textarea></label>
            <button class="btn btn-primary">Envoyer ma demande</button>
        </form>
        <script>
            (function(){const type=document.getElementById('ess-advance-type'),amount=document.getElementById('ess-advance-amount'),note=document.getElementById('ess-advance-cap'),form=amount&&amount.form,submit=form&&form.querySelector('button:not([type]),button[type=submit]');if(!type||!amount||!note)return;const salaryMax=Number(amount.dataset.salaryMax||0);const format=n=>new Intl.NumberFormat('fr-FR').format(n);const update=()=>{if(type.value==='loan'){amount.removeAttribute('max');note.textContent='Le prêt sera suivi séparément et devra être remboursé.';if(submit)submit.disabled=false;}else{if(salaryMax>0)amount.max=String(salaryMax);else amount.removeAttribute('max');note.textContent=salaryMax>0?'Il reste '+format(salaryMax)+' F CFA demandables ce mois-ci (plafond total : 30 % du salaire contractuel), même si ton solde salarial disponible est nul.':'Le salaire mensuel contractuel n’est pas renseigné ou actif. La demande de prêt reste possible.';if(submit)submit.disabled=salaryMax<1;}};type.addEventListener('change',update);update();})();
        </script>
    </section>

    <div class="ess-records-grid">
    <section class="ess-card ess-record-card"><div class="ess-card-head"><span class="ess-section-icon material-icons" aria-hidden="true">history</span><div><span class="ess-section-kicker">SUIVI</span><h2>Mes demandes</h2><p>Avances et prêts soumis à la Direction.</p></div></div>
        <div class="ess-request-list">
            @forelse($advanceRequests as $advanceRequest)
                @php
                    $statusLabel = match ($advanceRequest->status) {
                        'awaiting_finance' => 'En attente de décision',
                        'awaiting_director' => 'En attente du DG',
                        'authorized_to_pay' => 'Acceptée · argent à récupérer',
                        'partially_paid' => 'Partiellement remise',
                        'paid' => 'Payée',
                        'rejected' => 'Refusée',
                        'cancelled' => 'Annulée',
                        default => 'En cours',
                    };
                @endphp
                <article><div><strong>{{ $advanceRequest->reference }} · {{ $advanceRequest->staff_advance_type === 'loan' ? 'Prêt' : 'Avance sur salaire' }}</strong><span>{{ $advanceRequest->description }}</span><small>Demandée le {{ $advanceRequest->submitted_at?->format('d/m/Y') ?? $advanceRequest->created_at->format('d/m/Y') }} · demandé : {{ number_format($advanceRequest->amount,0,',',' ') }} F CFA · déjà remis : {{ number_format($advanceRequest->paid_amount,0,',',' ') }} F CFA</small></div><b class="ess-status ess-status-{{ $advanceRequest->status }}">{{ $statusLabel }}</b></article>
                @if($advanceRequest->finance_comment)<p class="ess-comment">Commentaire : {{ $advanceRequest->finance_comment }}</p>@endif
                @if($advanceRequest->director_comment)<p class="ess-comment">Décision de la Direction : {{ $advanceRequest->director_comment }}</p>@endif
            @empty<p class="ess-empty">Tu n’as pas encore envoyé de demande d’avance.</p>@endforelse
        </div>
    </section>

    <section class="ess-card ess-record-card"><div class="ess-card-head"><span class="ess-section-icon material-icons" aria-hidden="true">account_balance</span><div><span class="ess-section-kicker">REMBOURSEMENTS</span><h2>Mes prêts</h2><p>Montant reçu, remboursements et solde restant.</p></div></div>
        @forelse($personalLoans as $loan)<article class="ess-loan"><div><strong>{{ $loan->reference }}</strong><span>{{ $loan->reason ?: 'Prêt au personnel' }} · accordé le {{ $loan->granted_on?->format('d/m/Y') }}</span>@if($loan->repayment_method === 'salary_percent')<small>Retenue automatique : {{ number_format((float)$loan->repayment_value,2,',',' ') }} % du salaire chaque mois.</small>@elseif($loan->repayment_method === 'fixed_amount')<small>Retenue automatique : {{ number_format((int)$loan->repayment_value,0,',',' ') }} F CFA par mois.</small>@endif @foreach($loan->repayments as $repayment)<small>{{ $repayment->employee_payroll_payment_id ? 'Retenue sur salaire' : 'Remboursement reçu' }} du {{ $repayment->received_at->format('d/m/Y') }} : {{ number_format($repayment->amount,0,',',' ') }} F CFA</small>@endforeach</div><div class="ess-loan-balance"><small>Montant reçu</small><strong>{{ number_format($loan->amount,0,',',' ') }} F</strong><small>Remboursé : {{ number_format($loan->repaid_amount,0,',',' ') }} F · reste dû</small><strong>{{ number_format(max(0,$loan->amount-$loan->repaid_amount),0,',',' ') }} F</strong></div></article>
        @empty<p class="ess-empty">Aucun prêt à rembourser n’est enregistré dans ton dossier.</p>@endforelse
    </section>
    </div>

    <section class="ess-card ess-salary-card"><div class="ess-card-head"><span class="ess-section-icon material-icons" aria-hidden="true">calendar_month</span><div><span class="ess-section-kicker">HISTORIQUE</span><h2>Suivi des salaires</h2><p>Salaires versés, avances prises et montant restant pour chaque mois.</p></div></div>
        <div class="table-responsive"><table class="table ess-table"><thead><tr><th>Mois</th><th>Salaire + report</th>@if($hasSalesBonus)<th>Prime ventes livrées</th><th>Prime déjà versée</th>@endif<th>Avances payées</th><th>Retenue prêts</th><th>Net remis</th><th>Solde restant</th></tr></thead><tbody>
            @forelse($periods as $period)
                @php
                    $salesBonusApplies = $period->period_start->gte(\Carbon\Carbon::parse(\App\Services\EmployeeSalesBonusService::BONUS_START_DATE));
                    $salaryPaid = (int) $period->payments->where('kind', 'salary')->sum('amount');
                    $loanDeducted = (int) $period->payments->where('kind', 'salary')->sum('loan_deduction_amount');
                    $salaryNetPaid = (int) $period->payments->where('kind', 'salary')->sum(fn ($payment) => $payment->net_amount ?? $payment->amount);
                    $linkedAdvancePaymentIds = $period->staffAdvances->pluck('employee_payroll_payment_id')->filter()->map(fn ($id) => (int) $id)->all();
                    $advancePaid = (int) $period->staffAdvances->where('advance_type', 'salary_advance')->whereNull('voided_at')->sum('amount') + (int) $period->payments->where('kind', 'advance')->whereNotIn('id', $linkedAdvancePaymentIds)->sum('amount');
                @endphp
                <tr><td>{{ $period->period_start->translatedFormat('F Y') }}</td><td>{{ number_format($period->salary_amount,0,',',' ') }} F @if($period->carry_forward_in>0)<small class="d-block">dont {{ number_format($period->carry_forward_in,0,',',' ') }} F reportés</small>@endif</td>@if($hasSalesBonus)<td>{{ $salesBonusApplies ? number_format($period->sales_bonus_amount,0,',',' ').' F' : '—' }}</td><td>{{ $salesBonusApplies ? number_format($period->sales_bonus_paid,0,',',' ').' F' : '—' }}</td>@endif<td>{{ number_format($advancePaid,0,',',' ') }} F</td><td>{{ number_format($loanDeducted,0,',',' ') }} F</td><td>{{ number_format($salaryNetPaid,0,',',' ') }} F</td><td><strong>{{ number_format(max(0,$period->salary_amount+$period->sales_bonus_amount+(int)($period->daily_performance_bonus_amount??0)-$salaryPaid-$advancePaid-$period->carried_forward_out),0,',',' ') }} F</strong></td></tr>
            @empty<tr><td colspan="{{ $hasSalesBonus ? 8 : 6 }}" class="ess-empty">Aucun mois de salaire n’est encore configuré dans ton dossier.</td></tr>@endforelse
        </tbody></table></div>
    </section>

    @else
    <div class="ess-material-page">
        @php
            $materialCurrentStep = 1;
            $materialStepMessage = 'Commence par décrire le prochain besoin d’achat.';
            if ($purchaseRequests->contains(fn ($item) => $item->status === 'funds_issued')) {
                $materialCurrentStep = 3;
                $materialStepMessage = 'Des fonds ont été remis : termine l’achat et transmets les reçus.';
            } elseif ($purchaseRequests->contains(fn ($item) => $item->status === 'assigned')) {
                $materialCurrentStep = 1;
                $materialStepMessage = 'Une demande doit être complétée avant de pouvoir être validée.';
            } elseif ($purchaseRequests->contains(fn ($item) => $item->status === 'awaiting_director')) {
                $materialCurrentStep = 2;
                $materialStepMessage = 'La demande a été envoyée. Le DG doit valider et remettre les fonds.';
            } elseif ($purchaseRequests->contains(fn ($item) => $item->status === 'submitted_for_review')) {
                $materialCurrentStep = 3;
                $materialStepMessage = 'Les reçus sont transmis ; le DG procède au contrôle final.';
            } elseif (! $canCreatePurchases && $purchaseRequests->isNotEmpty() && $purchaseRequests->every(fn ($item) => $item->status === 'closed')) {
                $materialCurrentStep = 4;
                $materialStepMessage = 'Tous les achats transmis sont contrôlés et clôturés.';
            }
        @endphp
        <div class="ess-material-progress" role="status"><span class="material-icons">{{ $materialCurrentStep === 4 ? 'task_alt' : 'my_location' }}</span><div><strong>{{ $materialCurrentStep === 4 ? 'Parcours terminé' : 'Étape '.$materialCurrentStep.' en cours' }}</strong><p>{{ $materialStepMessage }}</p></div></div>
        @if($canCreatePurchases)
            <a class="ess-create-purchase-button" href="#ess-new-purchase-form"><span class="material-icons ess-create-purchase-icon" aria-hidden="true">add</span><span class="ess-create-purchase-label">Créer un achat</span></a>
        @else
            @if($purchaseSetting?->assignee)
                <div class="ess-material-access-note"><span class="material-icons">info</span><p>Tu peux consulter les dossiers déjà confiés. La création des demandes est réservée au responsable désigné : <strong>{{ $purchaseSetting->assignee->name }}</strong>.</p></div>
            @else
                <div class="ess-material-access-note"><span class="material-icons">info</span><p>Tu peux consulter les dossiers déjà confiés. La création des demandes est réservée au responsable désigné par le DG.</p></div>
            @endif
        @endif
        <section class="ess-material-steps" aria-label="Étapes d’un achat de matériel">
            <article class="{{ $materialCurrentStep === 1 ? 'is-current' : ($materialCurrentStep > 1 ? 'is-complete' : '') }}" @if($materialCurrentStep === 1) aria-current="step" @endif><span class="ess-step-number">@if($materialCurrentStep > 1)<span class="material-icons">done</span>@else 1 @endif</span><div><strong>Décris le besoin</strong><small>Indique les articles et le montant estimé.</small></div>@if($materialCurrentStep === 1)<em>En cours</em>@endif</article>
            <article class="{{ $materialCurrentStep === 2 ? 'is-current' : ($materialCurrentStep > 2 ? 'is-complete' : '') }}" @if($materialCurrentStep === 2) aria-current="step" @endif><span class="ess-step-number">@if($materialCurrentStep > 2)<span class="material-icons">done</span>@else 2 @endif</span><div><strong>Validation du DG</strong><small>Les fonds sont remis après validation.</small></div>@if($materialCurrentStep === 2)<em>En cours</em>@endif</article>
            <article class="{{ $materialCurrentStep === 3 ? 'is-current' : ($materialCurrentStep > 3 ? 'is-complete' : '') }}" @if($materialCurrentStep === 3) aria-current="step" @endif><span class="ess-step-number">@if($materialCurrentStep > 3)<span class="material-icons">done</span>@else 3 @endif</span><div><strong>Achat et reçus</strong><small>Déclare les dépenses et joins les preuves.</small></div>@if($materialCurrentStep === 3)<em>En cours</em>@endif</article>
        </section>

        @if($canCreatePurchases)
            <section class="ess-material-card ess-material-new" id="ess-new-purchase-form">
                <div class="ess-material-card-heading"><span class="material-icons">add_shopping_cart</span><div><h2>Nouvelle demande d’achat</h2><p>Tu es le responsable désigné. Tu peux envoyer chaque nouveau besoin ici ; le DG validera le montant avant la remise des fonds.</p></div></div>
                <form class="ess-material-form" method="POST" action="{{ route('employees.self-service.purchases.store') }}">@csrf
                    <label>Objet de l’achat<input class="form-control" name="title" maxlength="160" required value="{{ old('title') }}" placeholder="Ex. fournitures pour la boutique"></label>
                    <label>Montant estimé <span>(F CFA)</span><input class="form-control" type="number" name="requested_amount" min="1" required value="{{ old('requested_amount') }}" placeholder="Ex. 25 000"></label>
                    <label class="ess-material-wide">Articles et quantités<textarea class="form-control" name="needed_items" rows="3" maxlength="5000" required placeholder="Ex. 2 chaises, 1 rallonge électrique…">{{ old('needed_items') }}</textarea></label>
                    <div class="ess-material-submit"><small>La demande sera envoyée au DG. Aucun argent ne sera débité avant son accord.</small><button class="btn btn-primary"><span class="material-icons">send</span> Envoyer la demande</button></div>
                </form>
            </section>
        @endif

        <section class="ess-material-card">
            <div class="ess-material-list-heading"><div><h2>Suivi de mes achats</h2><p>Retrouve ici les décisions du DG et les actions à faire.</p></div><span class="ess-count">{{ $purchaseRequests->count() }} dossier{{ $purchaseRequests->count() > 1 ? 's' : '' }}</span></div>
            @if($purchaseRequests->isEmpty())
                <div class="ess-material-empty"><span class="material-icons">inventory_2</span><strong>Aucun dossier pour le moment</strong><p>@if($canCreatePurchases)Tes demandes et leur avancement apparaîtront ici.@elseLe DG ne t’a pas encore confié d’achat de matériel.@endif</p></div>
            @else
            @foreach($purchaseRequests as $purchase)
                @php
                    $purchaseStatus = [
                        'assigned' => ['À compléter', 'pencil'],
                        'awaiting_director' => ['En attente du DG', 'schedule'],
                        'funds_issued' => ['Fonds remis · achat à effectuer', 'payments'],
                        'submitted_for_review' => ['Reçus envoyés · contrôle du DG', 'hourglass_top'],
                        'closed' => ['Achat clôturé', 'task_alt'],
                    ][$purchase->status] ?? ['En cours', 'info'];
                    if ($purchase->status === 'submitted_for_review') {
                        $purchaseStatus = $purchase->receipt_received_at
                            ? (((int) $purchase->returned_amount > 0 && !$purchase->returned_received_at) ? ['Reçus reçus · attente du reliquat', 'payments'] : ['Reçus reçus · contrôle du DG', 'hourglass_top'])
                            : ['Reçus envoyés · attente du caissier', 'schedule'];
                    }
                @endphp
                <article class="ess-material-request">
                    <div class="ess-material-request-top"><div><span class="ess-material-reference">{{ $purchase->reference }}</span><h3>{{ $purchase->title }}</h3></div><span class="ess-material-status status-{{ $purchase->status }}"><span class="material-icons">{{ $purchaseStatus[1] }}</span>{{ $purchaseStatus[0] }}</span></div>
                    <div class="ess-material-amounts"><div><small>Montant demandé</small><strong>{{ number_format($purchase->requested_amount,0,',',' ') }} F</strong></div>@if($purchase->cash_issued)<div><small>Argent remis</small><strong>{{ number_format($purchase->cash_issued,0,',',' ') }} F</strong></div>@endif @if($purchase->spent_amount !== null)<div><small>Dépensé · reliquat</small><strong>{{ number_format($purchase->spent_amount,0,',',' ') }} F · {{ number_format($purchase->returned_amount,0,',',' ') }} F</strong></div>@endif</div>
                    <div class="ess-purchase-trace" aria-label="Traçabilité de la demande">
                        <span>Demande envoyée le {{ $purchase->submitted_at?->format('d/m/Y à H:i') ?? $purchase->created_at?->format('d/m/Y à H:i') ?? '—' }}</span>
                        @if($purchase->approved_at)<span>DG {{ $purchase->approver?->name ?? '—' }} · accord le {{ $purchase->approved_at->format('d/m/Y à H:i') }} · {{ number_format((int) $purchase->approved_amount,0,',',' ') }} F autorisés</span>@endif
                        @if($purchase->issued_at)<span>Fonds remis par {{ $purchase->issuer?->name ?? 'le caissier général' }} le {{ $purchase->issued_at->format('d/m/Y à H:i') }}</span>@endif
                        @if($purchase->report_submitted_at)<span>Reçus envoyés le {{ $purchase->report_submitted_at->format('d/m/Y à H:i') }}</span>@endif
                        @if($purchase->receipt_received_at)<span>Reçus reçus et confirmés par {{ $purchase->receiptReceiver?->name ?? 'le caissier général' }} le {{ $purchase->receipt_received_at->format('d/m/Y à H:i') }}</span>@endif
                        @if((int) $purchase->returned_amount > 0 && $purchase->returned_received_at)<span>Reliquat de {{ number_format((int) $purchase->returned_amount,0,',',' ') }} F reçu par {{ $purchase->returnedReceiver?->name ?? 'le caissier général' }} le {{ $purchase->returned_received_at->format('d/m/Y à H:i') }}</span>@elseif((int) $purchase->returned_amount > 0)<span>Reliquat de {{ number_format((int) $purchase->returned_amount,0,',',' ') }} F déclaré · en attente de réception par le caissier général</span>@endif
                        @if($purchase->reviewed_at)<span>Contrôle DG {{ $purchase->reviewer?->name ?? '' }} · {{ $purchase->reviewed_at->format('d/m/Y à H:i') }}</span>@endif
                    </div>
                    @if($purchase->needed_items)<div class="ess-material-detail"><small>Articles prévus</small><p>{{ $purchase->needed_items }}</p></div>@endif
                    @if($purchase->assignment_notes)<div class="ess-material-note"><strong>Consignes</strong><p>{{ $purchase->assignment_notes }}</p></div>@endif
                    @if($purchase->review_note)<div class="ess-material-note"><strong>Message du DG</strong><p>{{ $purchase->review_note }}</p></div>@endif
                    @if($purchase->status==='assigned')
                        <form class="ess-material-action" method="POST" action="{{ route('employees.self-service.purchases.estimate',$purchase) }}">@csrf
                            <label>Articles à acheter<textarea class="form-control" name="needed_items" rows="3" required placeholder="Précise les articles et les quantités">{{ old('needed_items') }}</textarea></label>
                            <label>Montant estimé (F CFA)<input class="form-control" type="number" name="requested_amount" min="1" value="{{ old('requested_amount') }}" required></label>
                            <button class="btn btn-primary">Envoyer au DG</button>
                        </form>
                    @endif
                    @if($purchase->status==='funds_issued')
                        <form class="ess-material-action ess-material-report" method="POST" enctype="multipart/form-data" action="{{ route('employees.self-service.purchases.report',$purchase) }}">@csrf
                            <label>Montant réellement dépensé (F CFA)<input class="form-control" type="number" name="spent_amount" min="0" max="{{ $purchase->cash_issued }}" required></label>
                            <label>Détail utile<textarea class="form-control" name="report_note" rows="2" maxlength="3000" placeholder="Précision facultative sur les achats"></textarea></label>
                            <div class="ess-receipt-choice ess-material-wide">
                                <div class="ess-receipt-option ess-camera-option"><span class="material-icons">photo_camera</span><strong>Prendre une photo</strong><small>La caméra s’ouvrira directement dans cette page.</small><button class="btn btn-outline-primary ess-camera-open" type="button"><span class="material-icons">videocam</span> Ouvrir la caméra</button><div class="ess-camera-panel" hidden><video class="ess-camera-video" playsinline autoplay muted></video><canvas class="ess-camera-canvas" hidden></canvas><div class="ess-camera-controls"><button class="btn btn-primary ess-camera-take" type="button"><span class="material-icons">photo_camera</span> Capturer</button><button class="btn btn-light ess-camera-close" type="button">Fermer</button></div></div><input type="file" name="receipt_photos[]" accept="image/*" multiple class="ess-receipt-camera" hidden><span class="ess-camera-feedback" aria-live="polite"></span></div>
                                <label class="ess-receipt-option"><span class="material-icons">attach_file</span><strong>Choisir des fichiers</strong><small>Tu peux joindre plusieurs photos ou PDF.</small><input type="file" name="receipt_photos[]" accept="image/*,.pdf" multiple class="ess-receipt-files"></label>
                                <small class="ess-receipt-selection" aria-live="polite">Ajoute au moins une photo ou un reçu.</small>
                            </div>
                            <button class="btn btn-primary"><span class="material-icons">upload</span> Envoyer les reçus au caissier général</button>
                        </form>
                    @endif
                    @if($purchase->receipt_paths)<div class="ess-material-receipts">@foreach($purchase->receipt_paths as $index=>$path)<a href="{{ route('employees.self-service.purchases.receipt',[$purchase,$index]) }}" target="_blank" rel="noopener"><span class="material-icons">description</span> Reçu {{ $loop->iteration }}</a>@endforeach</div>@endif
                </article>
            @endforeach
            @endif
        </section>
    </div>
    @endif
</main>
<style>
.employee-self-service{max-width:1180px;margin:auto;padding:clamp(14px,2vw,28px);color:var(--app-text)}.ess-heading{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:18px}.ess-heading>div>span{font-size:11px;font-weight:850;letter-spacing:.08em;color:var(--app-primary)}.ess-heading h1{margin:5px 0;font-size:clamp(25px,3vw,34px);font-weight:850}.ess-heading p,.ess-card-head p{margin:0;color:var(--app-muted);line-height:1.55}.ess-heading>small{padding:8px 12px;border-radius:999px;background:var(--app-surface);border:1px solid var(--app-border);font-weight:700}.ess-summary{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-bottom:14px}.ess-summary article,.ess-card{min-width:0;padding:clamp(15px,2vw,22px);margin-bottom:14px;background:var(--app-surface);border:1px solid var(--app-border);border-radius:var(--app-radius)}.ess-summary article span,.ess-summary article strong,.ess-summary article small{display:block}.ess-summary article span{font-size:13px;color:var(--app-muted);font-weight:700}.ess-summary article strong{margin:7px 0;color:var(--app-primary);font-size:clamp(21px,3vw,28px)}.ess-summary article small{color:var(--app-muted);line-height:1.5}.ess-card-head{margin-bottom:14px}.ess-card-head h2{margin:0 0 5px;font-size:19px;font-weight:820}.ess-card-head p{font-size:13px}.ess-request-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));align-items:end;gap:12px}.ess-request-form label{margin:0;font-size:13px;font-weight:700}.ess-request-form .form-control{margin-top:5px}.ess-request-form small{display:block;margin-top:5px;color:var(--app-muted);font-weight:400}.ess-request-form button{white-space:nowrap;min-height:40px;grid-column:1/-1}.ess-request-form label:nth-child(3){grid-column:1/-1}.ess-empty{margin:0;padding:14px;color:var(--app-muted);background:color-mix(in srgb,var(--app-text) 4%,var(--app-surface));border-radius:8px}.ess-request-list article,.ess-purchase,.ess-loan{display:flex;justify-content:space-between;align-items:center;gap:14px;padding:13px 0;border-bottom:1px solid var(--app-border)}.ess-request-list article:last-of-type,.ess-purchase:last-child,.ess-loan:last-child{border-bottom:0}.ess-request-list article div,.ess-purchase div,.ess-loan div{min-width:0;width:100%}.ess-request-list strong,.ess-request-list span,.ess-request-list small,.ess-purchase strong,.ess-purchase span,.ess-purchase small,.ess-loan strong,.ess-loan span,.ess-loan small{display:block}.ess-request-list span,.ess-purchase span,.ess-loan span{margin-top:4px;overflow-wrap:anywhere}.ess-request-list small,.ess-purchase small,.ess-loan small{margin-top:4px;color:var(--app-muted)}.ess-status{flex:none;padding:6px 10px;border-radius:999px;background:var(--app-primary-soft);color:var(--app-primary);font-size:12px}.ess-comment{margin:0 0 8px;color:var(--app-muted);font-size:13px}.ess-table{min-width:650px;margin:0;color:var(--app-text)}.ess-table th{color:var(--app-muted);font-size:11px;text-transform:uppercase;background:color-mix(in srgb,var(--app-primary) 6%,var(--app-surface))}.ess-table td{vertical-align:middle}.ess-purchase>span{flex:none;font-weight:800;color:var(--app-primary)}.ess-purchase-form{display:grid;grid-template-columns:minmax(170px,1fr) minmax(160px,.7fr) auto;align-items:end;gap:10px;margin-top:12px;padding:12px;background:color-mix(in srgb,var(--app-primary) 4%,var(--app-surface));border:1px solid var(--app-border);border-radius:10px}.ess-purchase-form label{margin:0;font-size:12px;font-weight:700}.ess-purchase-form .form-control,.ess-purchase-form .form-control-file{display:block;width:100%;margin-top:5px}.ess-purchase-form button{white-space:nowrap}.ess-report-form{grid-template-columns:repeat(2,minmax(0,1fr))}.ess-report-form label:nth-child(3),.ess-report-form button{grid-column:1/-1}.ess-receipts{display:flex;gap:10px;flex-wrap:wrap;margin-top:10px}.ess-receipts a{color:var(--app-primary);font-weight:700}.ess-loan-balance{max-width:230px;padding:10px 14px;background:color-mix(in srgb,var(--app-primary) 5%,var(--app-surface));border-radius:9px}.ess-loan-balance strong{color:var(--app-primary)}
@media(max-width:760px){.ess-request-form{grid-template-columns:1fr 1fr}.ess-request-form label:nth-child(2){grid-column:1/-1}.ess-request-form button{grid-column:1/-1}.ess-purchase-form{grid-template-columns:1fr 1fr}.ess-purchase-form button{grid-column:1/-1}.ess-report-form label:nth-child(3){grid-column:1/-1}}@media(max-width:560px){.employee-self-service{padding:12px 9px}.ess-heading{display:block}.ess-heading>small{display:inline-block;margin-top:10px}.ess-summary{grid-template-columns:1fr}.ess-request-form{grid-template-columns:1fr}.ess-request-form label:nth-child(2),.ess-request-form button{grid-column:auto}.ess-request-list article,.ess-purchase,.ess-loan{align-items:flex-start;flex-direction:column}.ess-purchase-form,.ess-report-form{grid-template-columns:1fr}.ess-report-form label:nth-child(3),.ess-report-form button{grid-column:auto}.ess-loan-balance{max-width:none;width:100%}}

/* Payroll self-service dashboard */
.ess-heading{padding:clamp(18px,3vw,28px);border:1px solid var(--app-border);border-radius:var(--app-radius);background:linear-gradient(115deg,var(--app-surface),color-mix(in srgb,var(--app-primary) 7%,var(--app-surface)));}
.ess-heading h1{letter-spacing:-.035em}.ess-heading-actions{display:flex;align-items:center;justify-content:flex-end;gap:9px;flex-wrap:wrap}.ess-heading-actions>small{display:inline-flex;align-items:center;gap:6px;margin:0}.ess-heading-actions>small .material-icons{font-size:17px;color:var(--app-primary)}.ess-primary-link{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:40px;padding:9px 13px;border-radius:9px;background:var(--app-primary);color:var(--app-primary-contrast)!important;font-size:13px;font-weight:800;text-decoration:none}.ess-primary-link:hover{filter:brightness(.95)}.ess-primary-link .material-icons{font-size:18px}
.ess-summary{grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin:0 0 16px}.ess-summary article{display:flex;align-items:flex-start;gap:14px;min-height:142px;margin:0;padding:clamp(18px,2.4vw,26px);border-radius:var(--app-radius);box-shadow:0 7px 20px color-mix(in srgb,var(--app-text) 5%,transparent)}.ess-summary article>div{min-width:0}.ess-summary article span:not(.ess-summary-icon){font-size:13px;color:var(--app-muted);font-weight:750}.ess-summary article strong{margin:8px 0 7px;color:var(--app-text);font-size:clamp(23px,3vw,31px);letter-spacing:-.035em;line-height:1.15;overflow-wrap:anywhere}.ess-summary article small{font-size:12px;line-height:1.5}.ess-summary .ess-summary-icon,.ess-section-icon{display:grid;place-items:center;flex:none;width:44px;height:44px;border-radius:12px;background:var(--app-primary-soft);color:var(--app-primary);font-size:22px}.ess-summary-available{border-color:var(--app-primary-border)!important}.ess-summary-available strong{color:var(--app-primary)!important}
.ess-card{padding:clamp(17px,2.3vw,24px);border-radius:var(--app-radius);box-shadow:0 5px 18px color-mix(in srgb,var(--app-text) 4%,transparent)}.ess-request-card{scroll-margin-top:20px}.ess-card-head{display:flex;align-items:flex-start;gap:12px;margin-bottom:18px}.ess-card-head>div{min-width:0}.ess-section-icon{width:40px;height:40px;font-size:20px}.ess-section-kicker{display:block;margin:0 0 4px;color:var(--app-primary);font-size:10px;font-weight:850;letter-spacing:.1em}.ess-card-head h2{margin:0 0 4px;font-size:clamp(17px,2vw,20px);letter-spacing:-.02em}.ess-card-head p{max-width:720px;font-size:12px;line-height:1.5}
.ess-request-form{grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:14px}.ess-request-form label{font-size:12px}.ess-request-form .form-control{min-height:43px;border-color:var(--app-border);border-radius:8px;background:var(--app-surface);color:var(--app-text)}.ess-request-form textarea.form-control{min-height:84px}.ess-request-form .form-control:focus{border-color:var(--app-primary);box-shadow:0 0 0 3px var(--app-primary-soft)}.ess-request-form small{font-size:11px;line-height:1.45}.ess-request-form button{grid-column:auto;align-self:end;justify-self:start;min-height:43px;padding:10px 17px;border-radius:8px;font-weight:800}
.ess-records-grid{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,.85fr);align-items:start;gap:14px}.ess-records-grid .ess-card{height:100%}.ess-request-list article,.ess-loan{align-items:flex-start;padding:14px 0}.ess-request-list article>div,.ess-loan>div:first-child{min-width:0}.ess-request-list strong,.ess-loan strong{font-size:13px;line-height:1.4}.ess-request-list span,.ess-loan span{font-size:12px;line-height:1.5;color:var(--app-muted)}.ess-request-list small,.ess-loan small{font-size:11px;line-height:1.5}.ess-status{max-width:180px;text-align:center;line-height:1.35;font-weight:750}.ess-status-awaiting_finance,.ess-status-awaiting_director{background:#fff3dc;color:#915c09}.ess-status-authorized_to_pay,.ess-status-partially_paid{background:var(--app-primary-soft);color:var(--app-primary)}.ess-status-paid{background:#e8f5ed;color:#237344}.ess-status-rejected,.ess-status-cancelled{background:#fbe9e8;color:#a33e39}.ess-loan-balance{min-width:165px;padding:12px 14px;border:1px solid var(--app-border);background:color-mix(in srgb,var(--app-primary) 5%,var(--app-surface))}.ess-loan-balance small{font-size:10px}.ess-loan-balance strong{font-size:17px;color:var(--app-primary)}.ess-salary-card .table-responsive{border:1px solid var(--app-border);border-radius:9px}.ess-table{min-width:700px}.ess-table th{padding:12px 13px;border:0;font-size:10px;letter-spacing:.06em}.ess-table td{padding:13px;font-size:12px;border-color:var(--app-border)}.ess-table td strong{color:var(--app-primary)}
.ess-bonus-card{border-top:3px solid var(--app-primary)}.ess-bonus-total{display:grid;gap:5px;padding:17px 19px;border:1px solid var(--app-border);background:color-mix(in srgb,var(--app-primary) 5%,var(--app-surface))}.ess-bonus-total>span,.ess-bonus-total>small{color:var(--app-muted);font-size:12px}.ess-bonus-total>strong{color:var(--app-primary);font-size:clamp(27px,4vw,38px);font-weight:850;line-height:1.15}.ess-bonus-note{display:flex;align-items:flex-start;gap:7px;margin:11px 0;color:var(--app-muted);font-size:12px;line-height:1.5}.ess-bonus-note .material-icons{flex:none;color:var(--app-primary);font-size:18px}.ess-bonus-withdrawals{margin-top:15px}.ess-bonus-withdrawals h3{margin:0 0 7px;font-size:14px;font-weight:800}.ess-bonus-withdrawals article{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:12px 0;border-top:1px solid var(--app-border)}.ess-bonus-withdrawals article>div{display:grid;gap:4px;min-width:0}.ess-bonus-withdrawals article strong{font-size:14px}.ess-bonus-withdrawals article span,.ess-bonus-withdrawals article small{color:var(--app-muted);font-size:11px;line-height:1.45;overflow-wrap:anywhere}.ess-bonus-request-button{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:42px;padding:9px 14px;border:0;border-radius:8px;background:var(--app-primary);color:#fff;font-weight:800;cursor:pointer}.ess-bonus-request-button:hover{filter:brightness(.93)}.ess-bonus-request-button .material-icons{font-size:18px}.ess-bonus-empty{margin-top:14px}
@media(max-width:560px){.ess-bonus-withdrawals article{align-items:stretch;flex-direction:column}.ess-bonus-withdrawals article form,.ess-bonus-request-button{width:100%}.ess-bonus-total{padding:15px}.ess-bonus-total>strong{font-size:28px}}
@media(max-width:900px){.ess-records-grid{grid-template-columns:1fr}.ess-records-grid .ess-card{height:auto}}
@media(max-width:760px){.ess-heading{align-items:flex-start}.ess-heading-actions{justify-content:flex-start}.ess-summary article{min-height:130px}.ess-request-form{grid-template-columns:1fr 1fr}.ess-request-form label:nth-child(2){grid-column:auto}.ess-request-form label:nth-child(3){grid-column:1/-1}.ess-request-form button{grid-column:1/-1}.ess-records-grid{gap:10px}}
@media(max-width:560px){.ess-heading{padding:16px}.ess-heading-actions{justify-content:flex-start}.ess-heading-actions>small{padding:7px 9px;font-size:11px}.ess-primary-link{min-height:38px;padding:8px 10px}.ess-summary{gap:9px}.ess-summary article{min-height:0;padding:16px;gap:11px}.ess-summary .ess-summary-icon{width:38px;height:38px;border-radius:10px;font-size:20px}.ess-summary article strong{font-size:23px}.ess-card{padding:15px;margin-bottom:10px}.ess-card-head{gap:9px;margin-bottom:14px}.ess-section-icon{width:36px;height:36px;font-size:18px}.ess-request-form{grid-template-columns:1fr;gap:12px}.ess-request-form label:nth-child(2),.ess-request-form label:nth-child(3),.ess-request-form button{grid-column:1}.ess-request-form button{width:100%}.ess-request-list article{gap:9px}.ess-status{max-width:none}.ess-loan{gap:10px}.ess-loan-balance{width:100%;max-width:none}.ess-salary-card .ess-card-head{margin-bottom:12px}}
@media(max-width:560px){.ess-heading{display:flex;align-items:flex-start;flex-direction:column;gap:14px}.ess-heading>div:first-child{width:100%}.ess-heading-actions{display:grid;width:100%;grid-template-columns:minmax(0,1fr) auto;align-items:stretch;gap:8px}.ess-heading-actions>small{justify-content:flex-start;min-width:0;overflow-wrap:anywhere}.ess-primary-link{align-self:stretch}.ess-summary{grid-template-columns:minmax(0,1fr)}.ess-summary article{align-items:center}.ess-summary article strong{font-size:clamp(20px,6vw,23px)}.ess-request-list article>div,.ess-loan>div:first-child{width:100%}.ess-status{align-self:flex-start}.ess-loan-balance{display:grid;grid-template-columns:1fr auto;align-items:center;gap:5px 12px}.ess-loan-balance strong{margin:0;text-align:right}.ess-loan-balance small{margin:0}.ess-salary-card .table-responsive{-webkit-overflow-scrolling:touch}.ess-table th:first-child,.ess-table td:first-child{position:sticky;left:0;z-index:1;background:var(--app-surface);box-shadow:1px 0 0 var(--app-border)}}
@media(max-width:380px){.employee-self-service{padding-inline:7px}.ess-heading{padding:14px}.ess-heading-actions{grid-template-columns:1fr}.ess-heading-actions>small,.ess-primary-link{width:100%;justify-content:center}.ess-summary article{padding:13px;gap:9px}.ess-summary .ess-summary-icon{width:34px;height:34px}.ess-summary article strong{font-size:20px}.ess-card{padding:13px}.ess-request-form button{white-space:normal}.ess-table{min-width:640px}}
</style>
<style>
.ess-material-page{display:grid;gap:16px}.ess-material-progress{display:flex;align-items:center;gap:12px;padding:13px 16px;border:1px solid var(--app-primary-border);border-left:4px solid var(--app-primary);border-radius:10px;background:var(--app-primary-soft);color:var(--app-text)}.ess-material-progress>.material-icons{color:var(--app-primary);font-size:22px}.ess-material-progress strong{display:block;font-size:14px}.ess-material-progress p{margin:3px 0 0;color:var(--app-muted);font-size:13px;line-height:1.4}.ess-material-steps{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.ess-material-steps article{position:relative;display:flex;align-items:center;gap:12px;min-width:0;padding:16px;background:var(--app-surface);border:1px solid var(--app-border);border-radius:var(--app-radius);transition:background .18s,border-color .18s,box-shadow .18s}.ess-material-steps article.is-current{background:var(--app-primary);border-color:var(--app-primary);box-shadow:0 8px 20px color-mix(in srgb,var(--app-primary) 20%,transparent);color:var(--app-primary-contrast)}.ess-material-steps article.is-complete{background:var(--app-primary-soft);border-color:var(--app-primary-border)}.ess-step-number{display:grid;place-items:center;flex:none;width:36px;height:36px;border-radius:10px;background:var(--app-primary-soft);color:var(--app-primary);font-weight:850}.ess-material-steps .is-current .ess-step-number{background:var(--app-primary-contrast);color:var(--app-primary)}.ess-material-steps .is-complete .ess-step-number{background:var(--app-primary);color:var(--app-primary-contrast)}.ess-step-number .material-icons{font-size:19px}.ess-material-steps strong,.ess-material-steps small{display:block}.ess-material-steps strong{font-size:14px}.ess-material-steps small{margin-top:3px;color:var(--app-muted);font-size:12px;line-height:1.4}.ess-material-steps .is-current small{color:color-mix(in srgb,var(--app-primary-contrast) 82%,transparent)}.ess-material-steps em{flex:none;margin-left:auto;padding:5px 8px;border-radius:999px;background:var(--app-primary-contrast);color:var(--app-primary);font-size:10px;font-style:normal;font-weight:850;text-transform:uppercase;letter-spacing:.04em}.ess-material-card{min-width:0;padding:clamp(16px,2.2vw,24px);background:var(--app-surface);border:1px solid var(--app-border);border-radius:var(--app-radius)}.ess-material-card-heading{display:flex;align-items:flex-start;gap:12px;margin-bottom:18px}.ess-material-card-heading>.material-icons{display:grid;place-items:center;flex:none;width:42px;height:42px;border-radius:12px;background:var(--app-primary-soft);color:var(--app-primary);font-size:23px}.ess-material-card-heading h2,.ess-material-list-heading h2{margin:0 0 5px;font-size:20px;font-weight:820}.ess-material-card-heading p,.ess-material-list-heading p{margin:0;color:var(--app-muted);font-size:13px;line-height:1.5}.ess-material-form,.ess-material-action{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;align-items:end}.ess-material-form label,.ess-material-action label{display:block;min-width:0;margin:0;font-size:13px;font-weight:750}.ess-material-form label>span,.ess-material-action label>span{font-weight:500;color:var(--app-muted)}.ess-material-form .form-control,.ess-material-action .form-control,.ess-material-action .form-control-file{display:block;width:100%;margin-top:6px}.ess-material-wide{grid-column:1/-1}.ess-material-submit{grid-column:1/-1;display:flex;justify-content:space-between;align-items:center;gap:14px;padding-top:2px}.ess-material-submit small{color:var(--app-muted);line-height:1.4}.ess-material-submit .btn,.ess-material-action .btn{display:inline-flex;justify-content:center;align-items:center;gap:7px;min-height:42px;white-space:normal}.ess-material-submit .material-icons,.ess-material-action .material-icons{font-size:18px}.ess-material-list-heading{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:10px}.ess-count{flex:none;padding:6px 10px;border:1px solid var(--app-border);border-radius:999px;color:var(--app-muted);font-size:12px;font-weight:750}.ess-material-request{padding:18px 0;border-top:1px solid var(--app-border)}.ess-material-request-top{display:flex;justify-content:space-between;align-items:flex-start;gap:14px}.ess-material-reference{color:var(--app-muted);font-size:11px;font-weight:800;letter-spacing:.06em}.ess-material-request h3{margin:4px 0 0;font-size:17px;font-weight:820;overflow-wrap:anywhere}.ess-material-status{display:inline-flex;align-items:center;gap:5px;flex:none;padding:7px 10px;border-radius:999px;background:var(--app-primary-soft);color:var(--app-primary);font-size:11px;font-weight:800}.ess-material-status .material-icons{font-size:15px}.ess-material-status.status-funds_issued{background:#fff4df;color:#9a5a00}.ess-material-status.status-submitted_for_review{background:#eaf2ff;color:#285b9a}.ess-material-status.status-closed{background:#e9f7ef;color:#187344}.ess-material-amounts{display:flex;flex-wrap:wrap;gap:10px;margin:14px 0}.ess-material-amounts>div{min-width:145px;padding:10px 12px;background:color-mix(in srgb,var(--app-text) 4%,var(--app-surface));border:1px solid var(--app-border);border-radius:9px}.ess-material-amounts small,.ess-material-amounts strong{display:block}.ess-material-amounts small,.ess-material-detail>small{color:var(--app-muted);font-size:11px}.ess-material-amounts strong{margin-top:4px;font-size:15px}.ess-material-detail,.ess-material-note{margin:10px 0;padding:11px 13px;border-radius:9px;background:color-mix(in srgb,var(--app-text) 3%,var(--app-surface));border:1px solid var(--app-border)}.ess-material-detail p,.ess-material-note p{margin:4px 0 0;line-height:1.5;overflow-wrap:anywhere}.ess-material-note{background:var(--app-primary-soft);border-color:var(--app-primary-border)}.ess-material-note strong{font-size:12px}.ess-material-action{margin-top:14px;padding:15px;background:color-mix(in srgb,var(--app-primary) 4%,var(--app-surface));border:1px solid var(--app-border);border-radius:12px}.ess-material-action .btn{grid-column:1/-1;justify-self:start;padding-inline:18px}.ess-material-report .ess-material-wide{grid-column:1/-1}.ess-material-receipts{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}.ess-material-receipts a{display:inline-flex;align-items:center;gap:6px;padding:8px 10px;border:1px solid var(--app-border);border-radius:8px;color:var(--app-primary);font-size:12px;font-weight:750;text-decoration:none}.ess-material-receipts a:hover{background:var(--app-primary-soft)}.ess-material-receipts .material-icons{font-size:17px}.ess-material-empty{display:grid;justify-items:center;gap:7px;padding:32px 14px;text-align:center;color:var(--app-muted);border-top:1px solid var(--app-border)}.ess-material-empty>.material-icons{font-size:30px;color:var(--app-primary)}.ess-material-empty strong{color:var(--app-text);font-size:15px}.ess-material-empty p{margin:0;font-size:13px}
.ess-material-report label:nth-of-type(2){grid-column:2}.ess-receipt-choice{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.ess-receipt-option{position:relative;display:grid!important;grid-template-columns:28px 1fr;align-items:center;column-gap:9px;min-width:0;padding:12px!important;border:1px solid var(--app-border);border-radius:10px;background:var(--app-surface);cursor:pointer}.ess-receipt-option>.material-icons{grid-row:1/3;color:var(--app-primary);font-size:22px}.ess-receipt-option strong{font-size:13px}.ess-receipt-option small{grid-column:2;color:var(--app-muted);font-size:11px;font-weight:500;line-height:1.4}.ess-receipt-option input{grid-column:1/-1;width:100%;margin-top:9px;font-size:12px}.ess-receipt-selection{grid-column:1/-1;color:var(--app-muted);font-size:12px;font-weight:500}
.ess-camera-option{cursor:default}.ess-camera-open{grid-column:1/-1;justify-self:start;display:inline-flex;align-items:center;gap:6px;margin-top:8px}.ess-camera-open .material-icons{font-size:18px}.ess-camera-panel{grid-column:1/-1;width:100%;margin-top:10px}.ess-camera-panel video{display:block;width:100%;max-height:360px;aspect-ratio:4/3;object-fit:cover;border-radius:9px;background:#111}.ess-camera-controls{display:flex;gap:8px;flex-wrap:wrap;margin-top:9px}.ess-camera-controls button{display:inline-flex;align-items:center;gap:6px}.ess-camera-controls .material-icons{font-size:18px}.ess-camera-feedback{grid-column:1/-1;color:var(--app-muted);font-size:12px;font-weight:500;line-height:1.4}
.ess-create-purchase-button{justify-self:start;display:inline-flex!important;align-items:center;justify-content:center;gap:7px;min-height:42px;padding:10px 15px;border:1px solid var(--app-primary);border-radius:9px;background:var(--app-primary);color:#fff!important;font-size:14px!important;font-weight:800;line-height:1.3;text-decoration:none!important;white-space:nowrap;visibility:visible!important;opacity:1!important}.ess-create-purchase-button:hover,.ess-create-purchase-button:focus{color:#fff!important;filter:brightness(.94);text-decoration:none!important}.ess-create-purchase-button .ess-create-purchase-icon{display:inline-block!important;flex:none;color:#fff!important;font-size:18px!important;line-height:1}.ess-create-purchase-button .ess-create-purchase-label{display:inline-block!important;color:#fff!important;font-size:14px!important;line-height:1.3;visibility:visible!important;opacity:1!important}.ess-material-access-note{display:flex;align-items:flex-start;gap:9px;padding:11px 13px;border:1px solid var(--app-border);border-radius:9px;background:var(--app-surface);color:var(--app-muted);font-size:12px;line-height:1.45}.ess-material-access-note>.material-icons{flex:none;color:var(--app-primary);font-size:18px}.ess-material-access-note p{margin:0}.ess-material-access-note strong{color:var(--app-text)}.ess-material-new{scroll-margin-top:24px}
html[data-app-theme="dark"] .ess-material-status.status-funds_issued{background:#49391b;color:#f3d28b}html[data-app-theme="dark"] .ess-material-status.status-submitted_for_review{background:#20364a;color:#acd4f1}html[data-app-theme="dark"] .ess-material-status.status-closed{background:#203d30;color:#a6dfbf}
@media(max-width:760px){.ess-material-steps{grid-template-columns:1fr}.ess-material-steps article{padding:12px}.ess-material-submit{align-items:stretch;flex-direction:column}.ess-material-submit .btn,.ess-material-action .btn{width:100%}.ess-material-report{grid-template-columns:1fr}.ess-material-report label:nth-of-type(2),.ess-material-report .ess-material-wide{grid-column:1}.ess-material-request-top{flex-direction:column}.ess-material-status{white-space:normal}}
@media(max-width:560px){.ess-material-card{padding:14px}.ess-material-form,.ess-material-action{grid-template-columns:1fr}.ess-material-wide,.ess-material-action .btn,.ess-material-report label:nth-of-type(2),.ess-material-report .ess-material-wide{grid-column:1}.ess-material-amounts{display:grid;grid-template-columns:1fr 1fr}.ess-material-amounts>div{min-width:0}.ess-material-list-heading{align-items:flex-start;flex-direction:column}.ess-material-request{padding:15px 0}}
</style>
<style>.ess-purchase-trace{display:grid;gap:5px;margin:12px 0;padding:11px 13px;border:1px solid var(--app-border);border-radius:8px;background:color-mix(in srgb,var(--app-primary) 4%,var(--app-surface));color:var(--app-muted);font-size:11px;line-height:1.5}.ess-purchase-trace span{overflow-wrap:anywhere}</style>
<script>
document.querySelectorAll('.ess-material-report').forEach((form) => {
    const camera = form.querySelector('.ess-receipt-camera');
    const files = form.querySelector('.ess-receipt-files');
    const message = form.querySelector('.ess-receipt-selection');
    const openCamera = form.querySelector('.ess-camera-open');
    const takePhoto = form.querySelector('.ess-camera-take');
    const closeCamera = form.querySelector('.ess-camera-close');
    const cameraPanel = form.querySelector('.ess-camera-panel');
    const video = form.querySelector('.ess-camera-video');
    const canvas = form.querySelector('.ess-camera-canvas');
    const cameraFeedback = form.querySelector('.ess-camera-feedback');
    let cameraStream = null;
    let capturedPhotos = [];
    const updateSelection = () => {
        const count = (camera?.files?.length || 0) + (files?.files?.length || 0);
        if (message) message.textContent = count ? `${count} fichier${count > 1 ? 's' : ''} ajouté${count > 1 ? 's' : ''}.` : 'Ajoute au moins une photo ou un reçu.';
        files?.setCustomValidity(count ? '' : 'Prends une photo ou choisis au moins un fichier.');
    };
    const stopCamera = () => {
        cameraStream?.getTracks().forEach((track) => track.stop());
        cameraStream = null;
        if (video) video.srcObject = null;
        if (cameraPanel) cameraPanel.hidden = true;
    };
    openCamera?.addEventListener('click', async () => {
        if (!navigator.mediaDevices?.getUserMedia) {
            if (cameraFeedback) cameraFeedback.textContent = 'La caméra n’est pas accessible dans ce navigateur. Utilise « Choisir des fichiers ».';
            return;
        }
        try {
            cameraStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false });
            video.srcObject = cameraStream;
            cameraPanel.hidden = false;
            cameraFeedback.textContent = '';
            await video.play();
        } catch (error) {
            cameraFeedback.textContent = error.name === 'NotAllowedError'
                ? 'Autorise l’accès à la caméra dans ton navigateur, puis réessaie.'
                : 'Impossible d’ouvrir la caméra. Tu peux choisir une photo ou un PDF.';
        }
    });
    takePhoto?.addEventListener('click', () => {
        if (!video?.videoWidth || !canvas || !camera) return;
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
        canvas.toBlob((blob) => {
            if (!blob) {
                if (cameraFeedback) cameraFeedback.textContent = 'La photo n’a pas pu être créée. Réessaie.';
                return;
            }
            capturedPhotos.push(new File([blob], `recu-achat-${Date.now()}.jpg`, { type: 'image/jpeg' }));
            const transfer = new DataTransfer();
            capturedPhotos.forEach((photo) => transfer.items.add(photo));
            camera.files = transfer.files;
            if (cameraFeedback) cameraFeedback.textContent = `${capturedPhotos.length} photo${capturedPhotos.length > 1 ? 's' : ''} prise${capturedPhotos.length > 1 ? 's' : ''}. Tu peux en capturer d’autres.`;
            updateSelection();
        }, 'image/jpeg', 0.9);
    });
    closeCamera?.addEventListener('click', stopCamera);
    form.addEventListener('submit', stopCamera);
    files?.addEventListener('change', updateSelection);
    form.addEventListener('submit', (event) => {
        updateSelection();
        if (!form.reportValidity()) event.preventDefault();
    });
});
</script>
<style>.ess-bonus-receipt-link{display:inline-flex;align-items:center;gap:5px;margin-top:7px;color:var(--app-primary);font-size:11px;font-weight:800;text-decoration:none}.ess-bonus-receipt-link .material-icons{font-size:16px}</style>
<style>
.ess-daily-performance{border-color:color-mix(in srgb,var(--app-primary) 20%,var(--app-border))}.ess-daily-shop-name{margin:15px 0 6px;font-weight:850;font-size:16px}.ess-daily-main-metric{display:flex;justify-content:space-between;align-items:flex-end;gap:12px;margin:8px 0}.ess-daily-main-metric>div span,.ess-daily-facts span{display:block;color:var(--app-muted);font-weight:700}.ess-daily-main-metric>div strong{display:block;margin-top:3px;font-size:clamp(27px,4vw,36px);font-weight:900;color:var(--app-primary)}.ess-daily-status{flex:none;padding:7px 11px;border-radius:999px;background:color-mix(in srgb,#e17a16 12%,var(--app-surface));color:#9a4c08;font-size:12px;font-weight:800}.ess-daily-status.is-reached{background:color-mix(in srgb,#1f9b59 13%,var(--app-surface));color:#16814a}.ess-daily-progress{height:12px;overflow:hidden;border-radius:999px;background:color-mix(in srgb,var(--app-text) 12%,var(--app-surface))}.ess-daily-progress span{display:block;height:100%;border-radius:inherit;background:var(--app-primary);transition:width .35s ease}.ess-daily-progress-meta{display:flex;justify-content:space-between;gap:12px;margin-top:8px}.ess-daily-progress-meta strong{color:var(--app-primary)}.ess-daily-progress-meta span{color:var(--app-muted)}.ess-daily-facts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-top:16px;padding-top:14px;border-top:1px solid var(--app-border)}.ess-daily-facts strong{display:block;margin-top:4px}.ess-daily-month{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:16px;padding:13px 15px;border-radius:9px;background:color-mix(in srgb,var(--app-primary) 5%,var(--app-surface))}.ess-daily-month span{color:var(--app-muted);font-weight:700}.ess-daily-month strong{color:var(--app-primary);font-size:19px}.ess-daily-history{margin-top:14px}.ess-daily-history summary{cursor:pointer;font-weight:800}.ess-daily-shop-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px;margin-top:15px}.ess-daily-shop-grid article{padding:12px;border:1px solid var(--app-border);border-radius:9px;background:var(--app-surface)}.ess-daily-shop-grid strong,.ess-daily-shop-grid span,.ess-daily-shop-grid small{display:block}.ess-daily-shop-grid span{margin-top:5px;font-weight:750}.ess-daily-shop-grid small{margin-top:5px;color:var(--app-muted)}
@media(max-width:560px){.ess-daily-main-metric{align-items:flex-start;flex-direction:column}.ess-daily-facts{grid-template-columns:1fr}.ess-daily-progress-meta{align-items:flex-start;flex-direction:column}}
</style>
@endsection
