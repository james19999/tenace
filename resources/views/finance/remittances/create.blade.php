@extends('layouts.admin')
@section('content')
@php($defaultPeriodStart = now()->startOfWeek(\Carbon\Carbon::MONDAY))
@php($defaultPeriodEnd = $defaultPeriodStart->copy()->addDays(5))
<div class="container-fluid finance-page">
    <header class="finance-page-heading">
        <div>
            <a href="{{ route('finance.remittances.index') }}">← Remises</a>
            <h1>Préparer une remise {{ $isWholesaleManager ? 'du grossiste' : 'de la boutique' }}</h1>
            <p>Le responsable signe avec son compte. Le collecteur confirmera ensuite la prise en charge.</p>
        </div>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <section class="finance-panel">
        <form method="POST" action="{{ route('finance.remittances.store') }}" id="remittance-form">
            @csrf
            <div class="finance-form-grid">
                <label>{{ $isWholesaleManager ? 'Espace grossiste' : 'Boutique' }}
                    <select class="form-control" name="stock_location_id" id="remittance-location" required>
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}" @selected(old('stock_location_id', $locations->first()->id) == $location->id)>{{ $location->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Début de période
                    <input class="form-control" type="date" name="period_start" id="period-start" value="{{ old('period_start', $defaultPeriodStart->format('Y-m-d')) }}" required>
                </label>
                <label>Fin de période
                    <input class="form-control" type="date" name="period_end" id="period-end" value="{{ old('period_end', $defaultPeriodEnd->format('Y-m-d')) }}" required>
                    <small>Par défaut, la période couvre la semaine active du lundi au samedi. Tu peux modifier les dates.</small>
                </label>

                <div class="remittance-cash-summary" aria-live="polite">
                    <div class="remittance-cash-item">
                        <span>Chiffre d’affaires livré sur la période</span>
                        <strong id="period-sales">Calcul en cours…</strong>
                        <small>Commandes livrées dans la boutique entre les dates choisies, comme sur le tableau de bord.</small>
                        <div class="remittance-cash-breakdown">
                            <span>Reliquat des périodes précédentes</span><strong id="previous-outstanding">—</strong>
                            <span>Remises déjà confiées pendant la période</span><strong id="remitted-during-period">—</strong>
                        </div>
                        <div class="remittance-cash-due"><span>Total restant à remettre</span><strong id="expected-amount">Calcul en cours…</strong></div>
                    </div>
                    <label class="remittance-cash-entry">Montant réellement remis (F CFA)
                        <input class="form-control" type="number" name="handed_over_amount" id="handed-over-amount" min="0" step="1" value="{{ old('handed_over_amount') }}" data-user-edited="{{ old('handed_over_amount') !== null ? '1' : '0' }}" required>
                        <small>Le montant prérempli inclut le chiffre d’affaires non encore remis, y compris le reliquat des périodes précédentes. Saisis le montant effectivement compté.</small>
                    </label>
                </div>

                <label>Personne chargée de la collecte
                    <select class="form-control" name="collector_id" required>
                        <option value="">Choisir la personne</option>
                        @foreach($collectors as $collector)
                            <option value="{{ $collector->id }}" @selected(old('collector_id') == $collector->id)>{{ $collector->name }}{{ $collector->isAdmin() ? ' · DG' : '' }}</option>
                        @endforeach
                    </select>
                    <small>Cette personne devra confirmer avec son propre compte.</small>
                </label>
                <label>Destination des fonds
                    <select class="form-control" name="destination" required>
                        <option value="general_cash" @selected(old('destination') === 'general_cash')>Remise à la caisse générale</option>
                        <option value="bank_deposit" @selected(old('destination') === 'bank_deposit')>Dépôt bancaire pour TENACOS</option>
                    </select>
                    <small>Dans les deux cas, la confirmation du DG crédite la caisse générale du logiciel.</small>
                </label>
                <label>Référence du bon papier
                    <input class="form-control" name="paper_voucher_reference" value="{{ old('paper_voucher_reference') }}" maxlength="120">
                </label>
                <label class="finance-form-wide">Autres informations
                    <textarea class="form-control" name="notes" rows="2">{{ old('notes') }}</textarea>
                </label>
            </div>
            <div class="finance-signature-note"><span class="material-icons">draw</span><span>Le bon indiquera le montant réellement remis que tu as saisi, le chiffre d’affaires livré de la période et le reliquat antérieur. Tu le signes comme responsable {{ $isWholesaleManager ? 'du grossiste' : 'de boutique' }} ; l’autre personne confirmera ensuite la prise en charge.</span></div>
            <button class="btn btn-primary" type="submit" id="remittance-submit" disabled>Créer et signer le bon</button>
        </form>
    </section>
</div>

<style>
    .finance-page{max-width:1150px;padding:18px 22px 40px}.finance-page-heading{margin-bottom:18px}.finance-page-heading h1{font-weight:800;margin:8px 0}.finance-page-heading p{color:#758194}.finance-panel{padding:24px;background:#fff;border:1px solid #e1e5eb}.finance-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.finance-form-grid>label{font-weight:700;color:#465164}.finance-form-grid small{display:block;font-weight:400;color:#758194;margin-top:5px}.finance-form-wide{grid-column:1/-1}.remittance-cash-summary{grid-column:1/-1;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));align-items:center;gap:18px;border:1px solid #e1e5eb;background:#f8f9fb;padding:20px}.remittance-cash-item>span,.remittance-cash-due>span{display:block;color:#59677a;font-weight:750;margin:0 0 7px}.remittance-cash-item>strong{display:block;font-size:28px;line-height:1.25;color:#292d38}.remittance-cash-item small,.remittance-cash-entry small{display:block;color:#758194;margin-top:6px;font-weight:400;line-height:1.45}.remittance-cash-breakdown{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px 14px;margin-top:16px;color:#59677a;font-size:13px}.remittance-cash-breakdown strong{text-align:right;color:#292d38}.remittance-cash-due{margin-top:16px;padding-top:13px;border-top:1px solid #dfe3e9}.remittance-cash-due>strong{display:block;color:#851b1b;font-size:24px;line-height:1.25}.remittance-cash-entry{display:block;color:#465164;font-weight:700}.remittance-cash-entry input{margin-top:7px}.finance-signature-note{display:flex;gap:12px;background:#f5f8f5;padding:13px;margin:20px 0;color:#4f5b6a}.finance-signature-note .material-icons{color:#187b2a}@media(max-width:700px){.finance-page{padding:10px}.finance-panel{padding:16px}.finance-form-grid,.remittance-cash-summary{grid-template-columns:1fr}.finance-form-wide{grid-column:auto}.remittance-cash-item>strong,.remittance-cash-due>strong{font-size:23px}}
</style>
<script>
    (() => {
        const locationInput = document.getElementById('remittance-location');
        const startInput = document.getElementById('period-start');
        const endInput = document.getElementById('period-end');
        const expectedOutput = document.getElementById('expected-amount');
        const periodSalesOutput = document.getElementById('period-sales');
        const previousOutstandingOutput = document.getElementById('previous-outstanding');
        const remittedDuringPeriodOutput = document.getElementById('remitted-during-period');
        const handedOverInput = document.getElementById('handed-over-amount');
        const submitButton = document.getElementById('remittance-submit');
        let requestVersion = 0;
        let amountEdited = handedOverInput.dataset.userEdited === '1';
        const money = amount => `${new Intl.NumberFormat('fr-FR').format(amount)} F`;
        const isValidPeriod = () => {
            if (!startInput.value || !endInput.value) return false;
            const start = new Date(`${startInput.value}T00:00:00`);
            const end = new Date(`${endInput.value}T00:00:00`);
            return end >= start;
        };

        async function refreshExpectedAmount() {
            const version = ++requestVersion;
            submitButton.disabled = true;
            expectedOutput.textContent = 'Calcul en cours…';
            if (!locationInput.value || !startInput.value || !endInput.value) {
                expectedOutput.textContent = 'Sélectionne la boutique et la période.';
                return;
            }
            if (!isValidPeriod()) {
                expectedOutput.textContent = 'Vérifie les dates de la période.';
                return;
            }
            const query = new URLSearchParams({
                stock_location_id: locationInput.value,
                period_start: startInput.value,
                period_end: endInput.value,
            });
            try {
                const response = await fetch(`{{ route('finance.remittances.expected-amount') }}?${query}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!response.ok) throw new Error('Calcul indisponible');
                const result = await response.json();
                if (version !== requestVersion) return;
                periodSalesOutput.textContent = money(Number(result.period_sales));
                previousOutstandingOutput.textContent = money(Number(result.previous_outstanding));
                remittedDuringPeriodOutput.textContent = money(Number(result.remitted_during_period));
                expectedOutput.textContent = money(Number(result.expected_amount));
                if (!amountEdited) handedOverInput.value = String(Math.round(Number(result.expected_amount)));
                submitButton.disabled = false;
            } catch (error) {
                if (version !== requestVersion) return;
                periodSalesOutput.textContent = 'Indisponible';
                previousOutstandingOutput.textContent = '—';
                remittedDuringPeriodOutput.textContent = '—';
                expectedOutput.textContent = 'Impossible de récupérer le montant de cette période.';
            }
        }

        locationInput.addEventListener('change', refreshExpectedAmount);
        startInput.addEventListener('change', refreshExpectedAmount);
        endInput.addEventListener('change', refreshExpectedAmount);
        handedOverInput.addEventListener('input', () => { amountEdited = true; });
        refreshExpectedAmount();
    })();
</script>
@endsection
