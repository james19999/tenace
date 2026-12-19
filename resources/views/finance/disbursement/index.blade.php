@extends('layouts.admin')

@php
    $money = fn ($value) => number_format((int) $value, 0, ',', ' ').' F';
    $sub = \App\Services\FinanceCashLedgerService::DISBURSEMENT;
    $statusLabels = ['pending' => 'En attente du DG', 'approved' => 'Acceptée', 'rejected' => 'Refusée', 'cancelled' => 'Annulée'];
    $statusChips = ['pending' => 'is-warn', 'approved' => 'is-on', 'rejected' => 'is-error', 'cancelled' => 'is-off'];
@endphp

@section('content')
<main class="mr-page">
    <header class="mr-hero">
        <div>
            <span class="mr-kicker"><span class="material-icons" aria-hidden="true">account_balance_wallet</span>COMPTABILITÉ · CAISSE DE PAIEMENT</span>
            <h1>Sous-caisse générale</h1>
            <p>Le DG approvisionne la sous-caisse depuis la caisse générale. Toutes les remises d’argent (dépenses, salaires, primes, fournisseurs, tontines, emprunts, enveloppes) sortent de la sous-caisse, jamais directement de la caisse générale.</p>
        </div>
        @if($cashier)
            <div class="dc-cashier"><span>Responsable des paiements</span><strong>{{ $cashier->name }}</strong></div>
        @endif
    </header>

    @if(session('success'))<div class="hx-flash is-ok" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="hx-flash is-error" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    @unless($cashier)<div class="hx-flash is-error" role="alert">Aucun responsable de la caisse générale n’est désigné : le DG doit le choisir dans Comptabilité → Dépenses.</div>@endunless

    <section class="mr-kpis" aria-label="Soldes">
        <article class="mr-kpi is-green"><small>Sous-caisse générale</small><strong>{{ $money($subBalance) }}</strong><span>disponible pour les paiements</span></article>
        @if($isDirector)
            <article class="mr-kpi"><small>Caisse générale</small><strong>{{ $money($generalBalance) }}</strong><span>visible par le DG uniquement</span></article>
        @endif
        <article class="mr-kpi is-gold"><small>Entrées aujourd’hui</small><strong>{{ $money($todayIn) }}</strong><span>approvisionnements et retours</span></article>
        <article class="mr-kpi is-gold"><small>Sorties aujourd’hui</small><strong>{{ $money($todayOut) }}</strong><span>paiements et reprises</span></article>
        @unless($isDirector)
            <article class="mr-kpi"><small>Demandes en attente</small><strong>{{ $pendingCount }}</strong><span>approvisionnements demandés</span></article>
        @endunless
    </section>

    <div class="mr-grid">
        @if($isDirector)
            <section class="mr-card">
                <h2><span class="material-icons" aria-hidden="true">south_east</span>Approvisionner la sous-caisse <small>caisse générale → sous-caisse</small></h2>
                <form method="POST" action="{{ route('finance.disbursement.fund') }}" class="dc-form" data-dc-once>
                    @csrf
                    <label><span>Montant (F CFA)</span><input type="number" name="amount" min="1" max="{{ max(1, (int) $generalBalance) }}" step="1" required inputmode="numeric"></label>
                    <label><span>Note <small>facultatif</small></span><input type="text" name="note" maxlength="500" placeholder="Ex. : paiements de la semaine"></label>
                    <button class="mr-submit" type="submit"><span class="material-icons" aria-hidden="true">savings</span>Transférer</button>
                </form>
                <details class="dc-more">
                    <summary>Reprendre de l’argent vers la caisse générale</summary>
                    <form method="POST" action="{{ route('finance.disbursement.take-back') }}" class="dc-form" data-dc-once>
                        @csrf
                        <label><span>Montant (F CFA)</span><input type="number" name="amount" min="1" max="{{ max(1, $subBalance) }}" step="1" required inputmode="numeric"></label>
                        <label><span>Motif</span><input type="text" name="reason" minlength="3" maxlength="500" required placeholder="Ex. : reste non utilisé de la semaine"></label>
                        <button class="dc-secondary" type="submit"><span class="material-icons" aria-hidden="true">north_west</span>Reprendre</button>
                    </form>
                </details>
            </section>
        @endif

        @if($isCashier || $isDirector)
            <section class="mr-card">
                <h2><span class="material-icons" aria-hidden="true">request_quote</span>{{ $isDirector ? 'Demandes d’approvisionnement' : 'Demander un approvisionnement au DG' }}</h2>
                @if($isCashier && ! $isDirector)
                    <form method="POST" action="{{ route('finance.disbursement.requests.store') }}" class="dc-form" data-dc-once>
                        @csrf
                        <label><span>Montant demandé (F CFA)</span><input type="number" name="amount" min="1" step="1" required inputmode="numeric"></label>
                        <label class="is-wide"><span>Pour quoi ?</span><input type="text" name="reason" minlength="3" maxlength="2000" required placeholder="Ex. : salaires de fin de mois, 3 dépenses validées en attente"></label>
                        <button class="mr-submit" type="submit"><span class="material-icons" aria-hidden="true">send</span>Envoyer la demande</button>
                    </form>
                @endif
                @php $pending = $requests->where('status', 'pending'); @endphp
                @if($isDirector && $pending->isEmpty())
                    <p class="dc-empty">Aucune demande en attente.</p>
                @endif
                @foreach($pending as $fundingRequest)
                    <article class="dc-request">
                        <div class="dc-request-head">
                            <div><strong>{{ $money($fundingRequest->amount) }}</strong><span>{{ $fundingRequest->reference }} · {{ $fundingRequest->requester_name }} · {{ \Carbon\Carbon::parse($fundingRequest->created_at)->format('d/m/Y H:i') }}</span></div>
                            <span class="hx-chip is-warn">En attente du DG</span>
                        </div>
                        <p>{{ $fundingRequest->reason }}</p>
                        @if($isDirector)
                            <div class="dc-request-actions">
                                <form method="POST" action="{{ route('finance.disbursement.requests.approve', $fundingRequest->id) }}" class="dc-inline" data-dc-once>
                                    @csrf
                                    <input type="number" name="approved_amount" min="1" step="1" value="{{ $fundingRequest->amount }}" aria-label="Montant accordé" required>
                                    <button class="mr-submit" type="submit">Accepter et transférer</button>
                                </form>
                                <details class="dc-reject">
                                    <summary>Refuser</summary>
                                    <form method="POST" action="{{ route('finance.disbursement.requests.reject', $fundingRequest->id) }}" class="dc-inline">
                                        @csrf
                                        <input type="text" name="decision_note" minlength="3" maxlength="500" required placeholder="Motif du refus">
                                        <button class="dc-secondary" type="submit">Confirmer le refus</button>
                                    </form>
                                </details>
                            </div>
                        @elseif((int) $fundingRequest->requested_by === (int) auth()->id())
                            <form method="POST" action="{{ route('finance.disbursement.requests.cancel', $fundingRequest->id) }}">@csrf<button class="dc-link" type="submit">Annuler ma demande</button></form>
                        @endif
                    </article>
                @endforeach
            </section>
        @endif

        @if($canCount)
            <section class="mr-card">
                <h2><span class="material-icons" aria-hidden="true">calculate</span>Comptage de la sous-caisse</h2>
                @if($todayClosure && $todayClosure->status !== 'reopened')
                    <p class="dc-empty">Comptage du jour déjà enregistré : {{ $money($todayClosure->counted_amount) }} compté{{ $todayClosure->variance_amount !== 0 ? ', écart '.($todayClosure->variance_amount > 0 ? '+' : '').$money($todayClosure->variance_amount) : ', aucun écart' }}{{ $todayClosure->status === 'awaiting_review' ? ' · en attente du DG' : '' }}.</p>
                @else
                    <form method="POST" action="{{ route('finance.disbursement.count') }}" class="dc-form" data-dc-once>
                        @csrf
                        <input type="hidden" name="closing_date" value="{{ now()->toDateString() }}">
                        <label><span>Montant compté (F CFA)</span><input type="number" name="counted_amount" min="0" step="1" required inputmode="numeric"></label>
                        <label class="is-wide"><span>Explication <small>obligatoire s’il y a un écart</small></span><input type="text" name="count_note" maxlength="2000"></label>
                        <button class="mr-submit" type="submit"><span class="material-icons" aria-hidden="true">fact_check</span>Enregistrer le comptage</button>
                    </form>
                    <p class="dc-help"><strong>Solde attendu d’après les mouvements : {{ $money($subBalance) }}.</strong> Saisis le montant des billets et pièces réellement présents dans la sous-caisse. S’il y a plus que prévu, la différence est ajoutée comme surplus ; s’il y a moins, elle est déduite comme manquant.
                    {{ $isDirector ? 'Ton comptage est validé dès l’enregistrement.' : 'Sans écart, ton comptage est validé tout de suite ; avec un écart, il attend la validation du DG et les paiements de la journée reprennent après.' }}</p>
                @endif
            </section>
        @endif
    </div>

    <section class="mr-card">
        <h2><span class="material-icons" aria-hidden="true">receipt_long</span>Mouvements de la sous-caisse</h2>
        <div class="mr-table-wrap">
            <table class="mr-table">
                <thead><tr><th>Date</th><th>N° écriture</th><th>Opération</th><th>Description</th><th>Par</th><th class="num">Entrée</th><th class="num">Sortie</th></tr></thead>
                <tbody>
                    @forelse($movements as $movement)
                        @php $isIn = $movement->to_custody === $sub; @endphp
                        <tr>
                            <td>{{ $movement->occurred_at->format('d/m/Y') }}<small>{{ $movement->occurred_at->format('H:i') }}</small></td>
                            <td>{{ $movement->entry_number }}</td>
                            <td>{{ \App\Support\FinanceDisplayLabels::movement($movement->movement_type) }}</td>
                            <td>{{ \Illuminate\Support\Str::limit((string) $movement->description, 120) }}</td>
                            <td>{{ $movement->creator?->name ?? '—' }}</td>
                            <td class="num">@if($isIn)<b class="mr-pos">+{{ $money($movement->amount) }}</b>@endif</td>
                            <td class="num">@unless($isIn)<b class="mr-neg">−{{ $money($movement->amount) }}</b>@endunless</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="mr-empty">Aucun mouvement pour l’instant. {{ $isDirector ? 'Commence par approvisionner la sous-caisse.' : 'Le DG doit d’abord approvisionner la sous-caisse.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($movements->hasPages())<div class="dc-pages">{{ $movements->links() }}</div>@endif
    </section>

    <div class="mr-grid">
        <section class="mr-card">
            <h2><span class="material-icons" aria-hidden="true">history</span>Historique des demandes</h2>
            <div class="mr-table-wrap">
                <table class="mr-table">
                    <thead><tr><th>Demande</th><th class="num">Demandé</th><th class="num">Accordé</th><th>État</th></tr></thead>
                    <tbody>
                        @forelse($requests->where('status', '!=', 'pending') as $fundingRequest)
                            <tr>
                                <td><b>{{ $fundingRequest->reference }}</b><small>{{ $fundingRequest->requester_name }} · {{ \Carbon\Carbon::parse($fundingRequest->created_at)->format('d/m/Y') }}</small></td>
                                <td class="num">{{ $money($fundingRequest->amount) }}</td>
                                <td class="num">{{ $fundingRequest->approved_amount ? $money($fundingRequest->approved_amount) : '—' }}</td>
                                <td><span class="hx-chip {{ $statusChips[$fundingRequest->status] ?? '' }}">{{ $statusLabels[$fundingRequest->status] ?? $fundingRequest->status }}</span>@if($fundingRequest->decision_note)<small>{{ $fundingRequest->decider_name }} : {{ $fundingRequest->decision_note }}</small>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="mr-empty">Aucune demande traitée.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        <section class="mr-card">
            <h2><span class="material-icons" aria-hidden="true">fact_check</span>Comptages de la sous-caisse</h2>
            <div class="mr-table-wrap">
                <table class="mr-table">
                    <thead><tr><th>Date</th><th class="num">Théorique</th><th class="num">Compté</th><th class="num">Écart</th><th>État</th></tr></thead>
                    <tbody>
                        @forelse($closures as $closure)
                            <tr>
                                <td>{{ $closure->closing_date->format('d/m/Y') }}<small>{{ $closure->counter?->name }}</small></td>
                                <td class="num">{{ $money($closure->theoretical_amount) }}</td>
                                <td class="num">{{ $money($closure->counted_amount) }}</td>
                                <td class="num"><b class="{{ $closure->variance_amount === 0 ? 'mr-pos' : 'mr-neg' }}">{{ $closure->variance_amount > 0 ? '+' : '' }}{{ $money($closure->variance_amount) }}</b></td>
                                <td>
                                    @if($closure->status === 'awaiting_review')
                                        @if($isDirector && (int) $closure->counted_by !== (int) auth()->id())
                                            <form method="POST" action="{{ route('finance.cash.closures.review', $closure) }}" class="dc-inline">
                                                @csrf
                                                <input type="hidden" name="decision" value="approved">
                                                <input type="text" name="resolution_note" required maxlength="2000" placeholder="Explication de l’écart">
                                                <button class="mr-submit" type="submit">Valider</button>
                                            </form>
                                            <small>{{ $closure->count_note }}</small>
                                        @else
                                            <span class="hx-chip is-warn">En attente du DG</span><small>{{ $closure->count_note }}</small>
                                        @endif
                                    @elseif($closure->status === 'closed')
                                        <span class="hx-chip is-on">Validé</span><small>{{ $closure->reviewer?->name }}{{ $closure->count_note ? ' · '.$closure->count_note : '' }}</small>
                                        @if($isDirector && $closure->closing_date->isToday())
                                            <details class="dc-reject">
                                                <summary>Corriger ce comptage</summary>
                                                <form method="POST" action="{{ route('finance.cash.closures.review', $closure) }}" class="dc-inline">
                                                    @csrf
                                                    <input type="hidden" name="decision" value="reopened">
                                                    <input type="text" name="resolution_note" required maxlength="2000" placeholder="Motif de la correction">
                                                    <button class="dc-secondary" type="submit">Rouvrir</button>
                                                </form>
                                                <small>Après réouverture, refais le comptage : l’écart éventuel est recalculé à partir du solde actuel.</small>
                                            </details>
                                        @endif
                                    @else
                                        <span class="hx-chip is-off">Rouvert</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="mr-empty">Aucun comptage enregistré.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</main>
@include('finance.management-reports.partials.web-styles')
@include('finance.management-reports.partials.historical-styles')
<style>
.dc-cashier{display:grid;gap:3px;padding:12px 16px;border:1px solid rgba(255,255,255,.25);border-radius:12px;background:rgba(255,255,255,.08);color:#fff;min-width:200px}
.dc-cashier span{font-size:11.5px;letter-spacing:.06em;text-transform:uppercase;color:#f3d79b}
.dc-cashier strong{font-size:16px}
.dc-form{display:flex;flex-wrap:wrap;align-items:flex-end;gap:12px}
.dc-form label{display:grid;gap:5px;margin:0;flex:1 1 180px;font-size:12.5px;font-weight:800}
.dc-form label.is-wide{flex:2 1 280px}
.dc-form label small{font-weight:500;color:var(--app-muted,#748097)}
.dc-form input,.dc-inline input{min-height:40px;padding:7px 10px;border:1px solid var(--app-border,#dfe3ea);border-radius:10px;background:var(--app-surface,#fff);color:inherit;font-size:14px}
.dc-form .mr-submit,.dc-inline .mr-submit{display:inline-flex;align-items:center;gap:6px;min-height:40px}
.dc-secondary{display:inline-flex;align-items:center;gap:6px;min-height:40px;padding:8px 14px;border:1px solid #8c1d1b;border-radius:10px;background:#fff;color:#8c1d1b;font-weight:800;font-size:13.5px}
.dc-more{margin-top:14px;border-top:1px dashed var(--app-border,#e3e6ec);padding-top:12px}
.dc-more summary,.dc-reject summary{cursor:pointer;color:#8c1d1b;font-weight:700;font-size:13.5px}
.dc-more .dc-form{margin-top:10px}
.dc-request{padding:12px 14px;border:1px solid #f0dfb6;border-radius:12px;background:#fffaf0;margin-top:12px}
.dc-request-head{display:flex;justify-content:space-between;gap:10px;align-items:flex-start}
.dc-request-head>div{display:grid;gap:2px}
.dc-request-head strong{font-size:18px}
.dc-request-head span:not(.hx-chip){font-size:12.5px;color:var(--app-muted,#748097)}
.dc-request p{margin:8px 0;font-size:14px}
.dc-request-actions{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-start}
.dc-inline{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.dc-inline input[type=number]{width:150px}
.dc-inline input[type=text]{flex:1 1 200px}
.dc-reject .dc-inline{margin-top:8px}
.dc-link{padding:0;border:0;background:none;color:#8c1d1b;font-weight:700;font-size:13px;text-decoration:underline}
.dc-empty{margin:4px 0 0;color:var(--app-muted,#748097);font-size:14px}
.dc-help{margin:10px 0 0;color:var(--app-muted,#748097);font-size:12.5px}
.dc-pages{margin-top:12px}
.hx-chip.is-error{background:#fdecec;color:#8c1d1b}
@media(max-width:640px){.dc-cashier{width:100%}.dc-inline input[type=number]{width:100%}.dc-form .mr-submit,.dc-secondary{width:100%;justify-content:center}}
</style>
<script>
(function(){document.querySelectorAll('[data-dc-once]').forEach(function(form){form.addEventListener('submit',function(event){if(form.dataset.sent){event.preventDefault();return}form.dataset.sent='1';var b=form.querySelector('button[type=submit]');if(b){b.disabled=true}})})})();
</script>
@endsection
