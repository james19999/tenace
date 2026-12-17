@extends('layouts.admin')

@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ');
    $roleLabels = ['ADMINUSER' => 'Direction', 'MNG' => 'Manager', 'SCR' => 'Secrétaire', 'VDS' => 'Vendeur', 'CSA' => 'Caissier', 'LVS' => 'Livreur', 'CALLCENTER' => 'SAV', 'COMPTABLE' => 'Comptable', 'RCM' => 'Responsable commercial', 'GRO' => 'Gestionnaire grossiste', 'INFO' => 'Informaticien', 'INFOGRAPHISTE' => 'Infographiste', 'VIDEASTE' => 'Vidéaste'];
    $statusClass = ['pending' => 'is-pending', 'validated' => 'is-validated', 'done' => 'is-done'];
    $fieldLabels = ['category' => 'Catégorie', 'envelope_amount' => 'Enveloppe', 'has_food_package' => 'Vivres', 'has_retreat' => 'Retraite', 'has_leave' => 'Congés', 'other_benefits' => 'Autres avantages', 'note' => 'Message', 'validated' => 'Validée', 'reveal_at' => 'Ouverture des boîtes', 'delegate_user_ids' => 'Personnes mandatées', 'practical_info' => 'Infos pratiques', 'unlock_next_salary' => 'Salaires de janvier débloqués à l’ouverture', 'amount' => 'Montant'];
    $describe = function ($key, $value) use ($fmt) {
        if (is_bool($value)) return $value ? 'oui' : 'non';
        if ($value === null || $value === '') return '—';
        if ($key === 'category') return \App\Support\YearEndRewardCatalog::label($value);
        if (in_array($key, ['envelope_amount', 'amount'], true)) return $fmt($value).' F';
        if (is_array($value)) return count($value).' personne(s)';
        return \Illuminate\Support\Str::limit((string) $value, 60);
    };
    $categoryPayload = collect($categories)->map(fn ($c) => ['envelope' => $c['envelope'], 'food' => $c['food'], 'retreat' => $c['retreat'], 'leave' => $c['leave'], 'other' => $c['other'], 'locked' => $c['envelope_locked']]);
@endphp

@section('content')
<main class="yer-page">
    <header class="yer-hero">
        <div>
            <span class="yer-kicker"><span class="material-icons" aria-hidden="true">redeem</span>DIRECTION GÉNÉRALE · PROGRAMME {{ $year }}</span>
            <h1>Récompenses de fin d’année</h1>
            <p>Attribue, valide et suis la remise des récompenses affichées dans la boîte mystère de chaque membre de l’équipe. Toutes les actions sont enregistrées dans l’historique.</p>
        </div>
        <div class="yer-hero-side">
            <span>Ouverture des boîtes</span>
            <strong>{{ $settings->reveal_at->format('d/m/Y à H:i') }}</strong>
            @unless($canManage)<small>Accès mandaté : consultation et confirmation des remises.</small>@endunless
        </div>
    </header>

    @if(session('success'))<div class="yer-flash is-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="yer-flash is-error" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

    @if($canManage && $stats)
        <section class="yer-stats" aria-label="Statistiques">
            <article><span class="material-icons" aria-hidden="true">group</span><div><small>Bénéficiaires</small><strong>{{ $stats['beneficiaries'] }}</strong><span>{{ $stats['validated'] }} validé(s) · {{ $stats['pending'] }} en attente</span></div></article>
            <article><span class="material-icons" aria-hidden="true">payments</span><div><small>Enveloppes</small><strong>{{ $fmt($stats['envelope_total']) }} F</strong><span>{{ $fmt($stats['envelope_delivered_total']) }} F remis · {{ $stats['envelope_delivered_count'] }}/{{ $stats['envelope_count'] }}</span></div></article>
            <article><span class="material-icons" aria-hidden="true">shopping_basket</span><div><small>Vivres</small><strong>{{ $stats['food_delivered_count'] }}/{{ $stats['food_count'] }}</strong><span>paniers remis</span></div></article>
            <article><span class="material-icons" aria-hidden="true">groups</span><div><small>Retraite stratégique</small><strong>{{ $stats['retreat_confirmed_count'] }}/{{ $stats['retreat_count'] }}</strong><span>participations confirmées</span></div></article>
            <article><span class="material-icons" aria-hidden="true">celebration</span><div><small>Boîtes ouvertes</small><strong>{{ $stats['opened_boxes'] }}</strong><span>par les employés</span></div></article>
        </section>
    @endif

    <details class="yer-panel" @if($canManage && $stats && $stats['beneficiaries'] === 0) open @endif>
        <summary><span class="material-icons" aria-hidden="true">table_chart</span>Barème officiel et calendrier</summary>
        <div class="table-responsive">
            <table class="yer-scale">
                <thead><tr><th>Catégorie</th><th>Enveloppe</th><th>Autres avantages</th><th>Repos</th>@if($canManage)<th>Attribués</th>@endif</tr></thead>
                <tbody>
                    @foreach($categories as $key => $category)
                        @continue(!$category['auto'])
                        <tr>
                            <td><strong>{{ $category['label'] }}</strong></td>
                            <td>{{ $category['envelope'] > 0 ? $fmt($category['envelope']).' F CFA chacun' : 'Aucune enveloppe supplémentaire' }}</td>
                            <td>{{ collect([$category['food'] ? 'Vivres pour les fêtes' : null, $category['other'], $category['retreat'] ? 'Retraite stratégique avec le DG' : null])->filter()->implode(' · ') }}</td>
                            <td>1er au {{ $calendar['leave_end']->format('d/m/Y') }}</td>
                            @if($canManage)<td>{{ $stats['by_category'][$key]['count'] ?? 0 }} <small>({{ $stats['by_category'][$key]['validated'] ?? 0 }} validés)</small></td>@endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <ul class="yer-calendar">
            <li><b>Congés :</b> du vendredi 1er janvier au dimanche {{ $calendar['leave_end']->format('d/m/Y') }} inclus (10 jours).</li>
            <li><b>Reprise :</b> lundi {{ $calendar['resume']->format('d/m/Y') }}.</li>
            <li><b>Retraite stratégique :</b> du vendredi {{ $calendar['retreat_start']->format('d') }} au dimanche {{ $calendar['retreat_end']->format('d/m/Y') }} — DG, responsables commerciaux / gestionnaires de grossistes, responsables boutique et BIG Manager.</li>
            <li><b>Règle :</b> les responsables boutique et le BIG Manager ne reçoivent pas de seconde enveloppe ; leurs primes et bonus constituent déjà leur récompense et ne sont pas comptabilisés une seconde fois ici.</li>
        </ul>
    </details>

    @if($canManage && $missingCount > 0)
        <div class="yer-callout">
            <span class="material-icons" aria-hidden="true">person_add</span>
            <div><strong>{{ $missingCount }} membre(s) du barème sans attribution</strong><span>Crée leurs récompenses automatiquement selon leur catégorie professionnelle. Tu pourras les ajuster avant validation.</span></div>
            <form method="POST" action="{{ route('year-end-rewards.generate') }}">@csrf<button class="yer-btn" type="submit"><span class="material-icons" aria-hidden="true">auto_fix_high</span>Attribuer selon le barème</button></form>
        </div>
    @endif

    <section class="yer-panel yer-list">
        <div class="yer-toolbar">
            <form method="GET" class="yer-filters">
                <label class="yer-search"><span class="material-icons" aria-hidden="true">search</span><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nom ou téléphone"></label>
                <select name="category" aria-label="Catégorie"><option value="">Toutes les catégories</option>@foreach($categories as $key => $category)<option value="{{ $key }}" @selected(($filters['category'] ?? '') === $key)>{{ $category['label'] }}</option>@endforeach</select>
                <select name="status" aria-label="Statut">
                    <option value="">Tous les statuts</option>
                    @if($canManage)<option value="missing" @selected(($filters['status'] ?? '') === 'missing')>Non attribués</option>@endif
                    <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>En attente de validation</option>
                    <option value="validated" @selected(($filters['status'] ?? '') === 'validated')>Validés</option>
                    <option value="to_deliver" @selected(($filters['status'] ?? '') === 'to_deliver')>Remises à faire</option>
                    <option value="done" @selected(($filters['status'] ?? '') === 'done')>Tout remis</option>
                </select>
                <button class="yer-btn is-ghost" type="submit">Filtrer</button>
            </form>
            @if($canManage)
                <div class="yer-toolbar-actions">
                    <button class="yer-btn is-ghost" type="button" data-yer-open-edit data-mode="create"><span class="material-icons" aria-hidden="true">add</span>Attribution manuelle</button>
                    @if(($stats['pending'] ?? 0) > 0)
                        <button class="yer-btn" type="button" data-yer-action data-url="{{ route('year-end-rewards.validate-all') }}" data-method="POST" data-title="Valider toutes les attributions ?" data-text="{{ $stats['pending'] }} attribution(s) en attente seront validées et visibles comme « Validé » dans les boîtes mystère." data-submit="Tout valider"><span class="material-icons" aria-hidden="true">verified</span>Valider les {{ $stats['pending'] }} en attente</button>
                    @endif
                </div>
            @endif
        </div>

        <div class="yer-table-wrap">
            <table class="yer-table">
                <thead><tr><th>Bénéficiaire</th><th>Catégorie</th><th>Enveloppe</th><th>Vivres</th><th>Retraite</th><th>Congés</th><th>Validation</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                @forelse($rows as $row)
                    @php
                        $reward = $row->reward;
                        $elements = collect($row->elements)->keyBy('key');
                    @endphp
                    <tr class="{{ $reward ? '' : 'is-missing' }}">
                        <td data-label="Bénéficiaire">
                            <strong>{{ $row->employee->name }}</strong>
                            <small>{{ $roleLabels[$row->employee->user_type] ?? $row->employee->user_type }}@if($row->employee->phone) · {{ $row->employee->phone }}@endif</small>
                        </td>
                        <td data-label="Catégorie">
                            {{ \App\Support\YearEndRewardCatalog::label($row->category) }}
                            @if($reward && $row->profile_category !== $reward->category && $row->category !== 'other')
                                <small class="yer-warn">Profil actuel : {{ \App\Support\YearEndRewardCatalog::label($row->profile_category) }}</small>
                            @endif
                        </td>
                        @if(!$reward)
                            <td colspan="5" data-label="Statut"><span class="yer-chip is-missing">Non attribué</span></td>
                            <td class="yer-actions">
                                <button class="yer-btn is-small" type="button" data-yer-open-edit data-mode="create" data-employee="{{ $row->employee->id }}" data-category="{{ $row->category }}">Attribuer</button>
                            </td>
                        @else
                            @foreach(['envelope', 'food', 'retreat', 'leave'] as $key)
                                @php $element = $elements->get($key); @endphp
                                <td data-label="{{ \App\Support\YearEndRewardCatalog::elementLabel($key) }}">
                                    @if(!$element)
                                        <span class="yer-none">—</span>
                                    @else
                                        @if($key === 'envelope')<b class="yer-amount">{{ $fmt($reward->envelope_amount) }} F</b>@endif
                                        <span class="yer-chip {{ $statusClass[$element['status']] }}">{{ $element['status_label'] }}</span>
                                        @if($element['done_at'])<small>{{ $element['done_at']->timezone('Africa/Lome')->format('d/m H:i') }}</small>@endif
                                        @if(in_array($key, ['envelope', 'food', 'retreat'], true))
                                            @if($element['status'] === 'validated')
                                                <button class="yer-link" type="button" data-yer-action data-url="{{ route('year-end-rewards.confirm', [$reward->id, $key]) }}" data-method="POST" data-field="note" data-title="{{ $key === 'retreat' ? 'Confirmer la participation' : 'Confirmer la remise' }} — {{ $row->employee->name }}" data-text="{{ $key === 'envelope' ? 'Enveloppe de '.$fmt($reward->envelope_amount).' F CFA remise au bénéficiaire. Ce montant sera retiré de la caisse générale et apparaîtra dans les dépenses (« Récompenses de fin d’année »).' : ($key === 'food' ? 'Vivres pour les fêtes remis au bénéficiaire.' : 'Participation à la retraite stratégique effectuée.') }}" data-submit="Confirmer">{{ $key === 'retreat' ? 'Confirmer' : 'Marquer remis' }}</button>
                                            @elseif($element['status'] === 'done' && $canManage)
                                                <button class="yer-link is-muted" type="button" data-yer-action data-url="{{ route('year-end-rewards.revert', [$reward->id, $key]) }}" data-method="POST" data-field="reason" data-title="Annuler la confirmation — {{ $row->employee->name }}" data-text="{{ $key === 'envelope' ? 'La remise sera annulée et les '.$fmt($reward->envelope_amount).' F CFA seront remis en caisse générale.' : 'La remise sera annulée.' }} Indique le motif : il sera conservé dans l’historique." data-submit="Annuler la remise" data-danger="1">Annuler</button>
                                            @endif
                                        @endif
                                    @endif
                                </td>
                            @endforeach
                            <td data-label="Validation">
                                @if($reward->isValidated())
                                    <span class="yer-chip is-validated"><span class="material-icons" aria-hidden="true">verified</span>Validée</span>
                                    <small>{{ $reward->validated_at->timezone('Africa/Lome')->format('d/m H:i') }}</small>
                                @else
                                    <span class="yer-chip is-pending">En attente</span>
                                @endif
                                @if($reward->other_benefits)<small class="yer-other" title="{{ $reward->other_benefits }}">{{ \Illuminate\Support\Str::limit($reward->other_benefits, 42) }}</small>@endif
                            </td>
                            <td class="yer-actions">
                                @if($canManage)
                                    @unless($reward->isValidated())
                                        <form method="POST" action="{{ route('year-end-rewards.validate', $reward->id) }}">@csrf<button class="yer-btn is-small" type="submit">Valider</button></form>
                                    @endunless
                                    <button class="yer-icon" type="button" title="Modifier" aria-label="Modifier l’attribution de {{ $row->employee->name }}" data-yer-open-edit data-mode="edit" data-url="{{ route('year-end-rewards.update', $reward->id) }}" data-name="{{ $row->employee->name }}" data-reward="{{ json_encode(['category' => $reward->category, 'envelope_amount' => $reward->envelope_amount, 'has_food_package' => $reward->has_food_package, 'has_retreat' => $reward->has_retreat, 'has_leave' => $reward->has_leave, 'other_benefits' => $reward->other_benefits, 'note' => $reward->note, 'validated' => $reward->isValidated()]) }}"><span class="material-icons" aria-hidden="true">edit</span></button>
                                    @unless($reward->hasAnyDelivery())
                                        <button class="yer-icon is-danger" type="button" title="Retirer" aria-label="Retirer l’attribution de {{ $row->employee->name }}" data-yer-action data-url="{{ route('year-end-rewards.destroy', $reward->id) }}" data-method="DELETE" data-field="reason" data-title="Retirer l’attribution — {{ $row->employee->name }}" data-text="La récompense disparaîtra de sa boîte mystère. Le motif sera conservé dans l’historique." data-submit="Retirer" data-danger="1"><span class="material-icons" aria-hidden="true">delete_outline</span></button>
                                    @endunless
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="8" class="yer-empty">Aucun bénéficiaire ne correspond à ces filtres.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if($canManage)
        <details class="yer-panel">
            <summary><span class="material-icons" aria-hidden="true">tune</span>Paramètres du programme</summary>
            <form method="POST" action="{{ route('year-end-rewards.settings') }}" class="yer-settings">
                @csrf
                <label><span>Ouverture des boîtes mystère</span><input type="datetime-local" name="reveal_at" value="{{ $settings->reveal_at->format('Y-m-d\TH:i') }}" required><small>Heure de Lomé. Avant cette date, les employés voient le compte à rebours.</small></label>
                <label class="yer-check is-wide"><input type="hidden" name="unlock_next_salary" value="0"><input type="checkbox" name="unlock_next_salary" value="1" @checked($settings->unlock_next_salary)><span><strong>Débloquer aussi les salaires de janvier {{ $year + 1 }} à cette date</strong><small>Exceptionnellement, les employés peuvent retirer ou demander leur salaire de janvier dès l’ouverture des boîtes, sans attendre le 1er janvier à 00 h. Le solde de décembre non retiré est reporté sur janvier, comme chaque mois.</small></span></label>
                <label class="is-wide"><span>Informations pratiques affichées à tous les bénéficiaires</span><textarea name="practical_info" rows="3" maxlength="3000" placeholder="Ex. : remise des enveloppes et des vivres le 31/12 à partir de 10 h au siège.">{{ $settings->practical_info }}</textarea></label>
                <fieldset class="is-wide">
                    <legend>Personnes mandatées <small>peuvent consulter les bénéficiaires et confirmer les remises, sans pouvoir modifier ni valider</small></legend>
                    <input type="search" class="yer-delegate-search" placeholder="Rechercher un membre" data-yer-delegate-search>
                    <div class="yer-delegates">
                        @foreach($delegateCandidates as $candidate)
                            <label data-yer-delegate="{{ mb_strtolower($candidate->name) }}"><input type="checkbox" name="delegate_user_ids[]" value="{{ $candidate->id }}" @checked(in_array((int) $candidate->id, $settings->delegate_user_ids, true))><span>{{ $candidate->name }} <small>{{ $roleLabels[$candidate->user_type] ?? $candidate->user_type }}</small></span></label>
                        @endforeach
                    </div>
                </fieldset>
                <div class="is-wide"><button class="yer-btn" type="submit">Enregistrer les paramètres</button></div>
            </form>
        </details>

        <details class="yer-panel">
            <summary><span class="material-icons" aria-hidden="true">history</span>Historique des actions <small>({{ $events->count() }} dernières)</small></summary>
            <div class="table-responsive">
                <table class="yer-history">
                    <thead><tr><th>Date</th><th>Action</th><th>Bénéficiaire</th><th>Par</th><th>Détails</th></tr></thead>
                    <tbody>
                    @forelse($events as $event)
                        @php
                            $before = json_decode((string) $event->before_values, true) ?: [];
                            $after = json_decode((string) $event->after_values, true) ?: [];
                            $changes = collect(array_unique(array_merge(array_keys($before), array_keys($after))))
                                ->filter(fn ($key) => isset($fieldLabels[$key]) && ($before[$key] ?? null) !== ($after[$key] ?? null) && (array_key_exists($key, $before) && array_key_exists($key, $after)))
                                ->map(fn ($key) => $fieldLabels[$key].' : '.$describe($key, $before[$key] ?? null).' → '.$describe($key, $after[$key] ?? null));
                        @endphp
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($event->created_at)->timezone('Africa/Lome')->format('d/m/Y H:i') }}</td>
                            <td><b>{{ \App\Services\YearEndRewardService::actionLabel($event->action) }}</b></td>
                            <td>{{ $event->employee_name ?? '—' }}</td>
                            <td>{{ $event->actor_name ?? '—' }}</td>
                            <td>@if($changes->isNotEmpty())<span class="yer-diff">{{ $changes->implode(' · ') }}</span>@endif @if($event->reason)<small class="d-block">{{ $event->reason }}</small>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="yer-empty">Aucune action enregistrée pour le moment.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </details>

        <dialog class="yer-dialog" data-yer-edit-dialog aria-labelledby="yer-edit-title">
            <form method="POST" data-yer-edit-form>
                @csrf
                <input type="hidden" name="_method" value="PUT" data-yer-method>
                <header><h2 id="yer-edit-title" data-yer-edit-title>Attribution</h2><button type="button" class="yer-close" data-yer-close aria-label="Fermer">×</button></header>
                <div class="yer-dialog-body">
                    <label data-yer-employee-field><span>Membre de l’équipe</span>
                        <select name="employee_id" data-yer-employee>
                            <option value="">Choisir…</option>
                            @foreach($manualCandidates as $candidate)<option value="{{ $candidate->id }}">{{ $candidate->name }} · {{ $roleLabels[$candidate->user_type] ?? $candidate->user_type }}</option>@endforeach
                        </select>
                    </label>
                    <label><span>Catégorie</span><select name="category" data-yer-category required>@foreach($categories as $key => $category)<option value="{{ $key }}">{{ $category['label'] }}</option>@endforeach</select></label>
                    <label><span>Enveloppe (F CFA)</span><input type="number" name="envelope_amount" min="0" step="500" data-yer-amount><small data-yer-amount-hint></small></label>
                    <div class="yer-checks">
                        <label><input type="checkbox" name="has_food_package" value="1" data-yer-flag="food">Vivres pour les fêtes</label>
                        <label><input type="checkbox" name="has_retreat" value="1" data-yer-flag="retreat">Retraite stratégique avec le DG</label>
                        <label><input type="checkbox" name="has_leave" value="1" data-yer-flag="leave">Congés du 1er au 10 janvier</label>
                    </div>
                    <label><span>Autres avantages</span><input type="text" name="other_benefits" maxlength="500" data-yer-other></label>
                    <label><span>Message personnel au bénéficiaire <small>(facultatif)</small></span><textarea name="note" rows="2" maxlength="2000" data-yer-note></textarea></label>
                    <label><span>Motif de la modification <small>(conservé dans l’historique)</small></span><input type="text" name="reason" maxlength="500"></label>
                    <p class="yer-dialog-warn" data-yer-revalidate hidden>Cette récompense est déjà validée : toute modification devra être validée à nouveau.</p>
                </div>
                <footer><button type="button" class="yer-btn is-ghost" data-yer-close>Annuler</button><button type="submit" class="yer-btn">Enregistrer</button></footer>
            </form>
        </dialog>
    @endif

    <dialog class="yer-dialog is-small" data-yer-action-dialog aria-labelledby="yer-action-title">
        <form method="POST" data-yer-action-form>
            @csrf
            <input type="hidden" name="_method" value="POST" data-yer-action-method>
            <header><h2 id="yer-action-title" data-yer-action-title></h2><button type="button" class="yer-close" data-yer-close aria-label="Fermer">×</button></header>
            <div class="yer-dialog-body">
                <p data-yer-action-text></p>
                <label data-yer-action-note hidden><span>Note <small>(facultatif)</small></span><input type="text" name="note" maxlength="500" placeholder="Ex. : remis en main propre au siège"></label>
                <label data-yer-action-reason hidden><span>Motif <small>(obligatoire)</small></span><input type="text" name="reason" maxlength="500" minlength="5"></label>
            </div>
            <footer><button type="button" class="yer-btn is-ghost" data-yer-close>Retour</button><button type="submit" class="yer-btn" data-yer-action-submit>Confirmer</button></footer>
        </form>
    </dialog>
</main>

<style>
.yer-page{max-width:1320px;margin:0 auto;padding:clamp(12px,2.4vw,28px);color:var(--app-text,#283142)}
.yer-hero{display:flex;justify-content:space-between;align-items:flex-end;gap:20px;padding:clamp(18px,3vw,28px);border-radius:20px;color:#fff;background:radial-gradient(ellipse at 15% 20%,#6a1c19 0,#2b0b0c 60%,#170708 100%);border:1px solid #d6ae6355;box-shadow:0 18px 50px #2a0a0a30}
.yer-kicker{display:inline-flex;align-items:center;gap:6px;color:#e7c57f;font-size:10.5px;font-weight:900;letter-spacing:.14em}
.yer-kicker .material-icons{font-size:16px}
.yer-hero h1{margin:8px 0 6px;color:#fff;font-family:Georgia,'Times New Roman',serif;font-size:clamp(28px,4vw,42px);font-weight:700}
.yer-hero p{max-width:620px;margin:0;color:#f3e6e2b8;font-size:14px;line-height:1.55}
.yer-hero-side{display:grid;gap:3px;min-width:200px;padding:14px 16px;border:1px solid #d6ae6355;border-radius:14px;background:#ffffff0d;text-align:right}
.yer-hero-side span,.yer-hero-side small{color:#f3e6e2a6;font-size:12px}
.yer-hero-side strong{color:#fbe7b0;font-size:18px}
.yer-flash{margin:14px 0 0;padding:12px 15px;border-radius:12px;font-size:14px}
.yer-flash.is-success{background:#eef8f0;color:#1d6b38;border:1px solid #bfe3c9}
.yer-flash.is-error{background:#fff2f0;color:#8e1c1b;border:1px solid #efc4c0}
.yer-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(178px,1fr));gap:12px;margin-top:16px}
.yer-stats article{display:flex;gap:12px;align-items:center;padding:15px;border:1px solid var(--app-border,#e3e6ec);border-radius:16px;background:var(--app-surface,#fff)}
.yer-stats article>.material-icons{display:grid;place-items:center;width:42px;height:42px;flex:none;border-radius:12px;background:linear-gradient(135deg,#fbe7b0,#d6ae63);color:#5a0e10}
.yer-stats div{display:grid;gap:1px;min-width:0}
.yer-stats small{color:var(--app-muted,#748097);font-size:11.5px;font-weight:800;letter-spacing:.04em;text-transform:uppercase}
.yer-stats strong{font-size:21px;line-height:1.2}
.yer-stats span:not(.material-icons){color:var(--app-muted,#748097);font-size:12px}
.yer-panel{margin-top:16px;padding:16px 18px;border:1px solid var(--app-border,#e3e6ec);border-radius:16px;background:var(--app-surface,#fff)}
.yer-panel>summary{display:flex;align-items:center;gap:8px;cursor:pointer;font-size:15px;font-weight:850;list-style:none}
.yer-panel>summary::-webkit-details-marker{display:none}
.yer-panel>summary .material-icons{color:#9b6e2e}
.yer-panel>summary small{color:var(--app-muted,#748097);font-weight:600}
.yer-panel[open]>summary{margin-bottom:14px}
.yer-scale,.yer-history{width:100%;border-collapse:collapse;font-size:13px}
.yer-scale th,.yer-history th{padding:9px 10px;border-bottom:2px solid var(--app-border,#e3e6ec);color:var(--app-muted,#748097);font-size:11px;letter-spacing:.04em;text-align:left;text-transform:uppercase}
.yer-scale td,.yer-history td{padding:10px;border-bottom:1px solid var(--app-border,#eef0f4);vertical-align:top}
.yer-calendar{margin:12px 0 0;padding-left:18px;color:var(--app-muted,#5f6b80);font-size:13px;line-height:1.7}
.yer-callout{display:flex;align-items:center;gap:14px;margin-top:16px;padding:15px 18px;border:1px solid #e2b86b;border-radius:16px;background:#fffaf0}
.yer-callout>.material-icons{color:#9b6e2e;font-size:28px}
.yer-callout>div{display:grid;gap:2px;flex:1;min-width:0}
.yer-callout span:not(.material-icons){color:var(--app-muted,#5f6b80);font-size:13px}
.yer-callout form{margin:0}
.yer-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:40px;padding:8px 15px;border:1px solid #8c1d1b;border-radius:10px;background:#8c1d1b;color:#fff;font-weight:800;font-size:13.5px;cursor:pointer;white-space:nowrap}
.yer-btn:hover{filter:brightness(1.08)}
.yer-btn .material-icons{font-size:18px}
.yer-btn.is-ghost{background:transparent;color:#8c1d1b}
.yer-btn.is-small{min-height:32px;padding:5px 11px;font-size:12.5px}
.yer-btn.is-danger{border-color:#b42318;background:#b42318}
.yer-toolbar{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px}
.yer-filters{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.yer-filters select,.yer-search{min-height:40px;border:1px solid var(--app-border,#dfe3ea);border-radius:10px;background:var(--app-surface,#fff);color:inherit;font-size:13.5px}
.yer-filters select{padding:0 10px}
.yer-search{display:flex;align-items:center;gap:6px;padding:0 10px}
.yer-search .material-icons{color:var(--app-muted,#748097);font-size:19px}
.yer-search input{width:170px;border:0;outline:0;background:transparent;color:inherit}
.yer-toolbar-actions{display:flex;flex-wrap:wrap;gap:8px}
.yer-table-wrap{overflow-x:auto}
.yer-table{width:100%;min-width:980px;border-collapse:collapse;font-size:13px}
.yer-table th{padding:10px;border-bottom:2px solid var(--app-border,#e3e6ec);color:var(--app-muted,#748097);font-size:11px;letter-spacing:.04em;text-align:left;text-transform:uppercase;white-space:nowrap}
.yer-table td{padding:11px 10px;border-bottom:1px solid var(--app-border,#eef0f4);vertical-align:top}
.yer-table td>small,.yer-table td small.yer-warn,.yer-table td small.yer-other{display:block;margin-top:3px;color:var(--app-muted,#748097);font-size:11.5px}
.yer-table td small.yer-warn{color:#a3660b;font-weight:700}
.yer-table tr.is-missing td{background:#fffcf5}
.yer-amount{display:block;margin-bottom:4px;font-size:14px}
.yer-chip{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:999px;font-size:11.5px;font-weight:850;white-space:nowrap}
.yer-chip .material-icons{font-size:14px}
.yer-chip.is-pending{background:#fff4dc;color:#a3660b}
.yer-chip.is-validated{background:#e8f1ff;color:#2457a6}
.yer-chip.is-done{background:#e7f6ec;color:#1d7a3e}
.yer-chip.is-missing{background:#f1f2f5;color:#5f6b80}
.yer-none{color:#b4bac6}
.yer-link{display:block;margin-top:5px;padding:0;border:0;background:none;color:#8c1d1b;font-size:12px;font-weight:800;text-decoration:underline;text-underline-offset:2px;cursor:pointer}
.yer-link.is-muted{color:var(--app-muted,#748097);font-weight:600}
.yer-actions{white-space:nowrap;text-align:right}
.yer-actions form{display:inline;margin:0}
.yer-icon{display:inline-grid;place-items:center;width:32px;height:32px;margin-left:4px;border:1px solid var(--app-border,#dfe3ea);border-radius:9px;background:var(--app-surface,#fff);color:var(--app-text,#283142);cursor:pointer;vertical-align:middle}
.yer-icon .material-icons{font-size:18px}
.yer-icon.is-danger{color:#b42318}
.yer-empty{padding:26px!important;color:var(--app-muted,#748097);text-align:center}
.yer-diff{font-size:12.5px}
.yer-settings{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.yer-settings .is-wide{grid-column:1/-1}
.yer-settings label,.yer-dialog-body>label{display:grid;gap:5px;margin:0}
.yer-settings label>span,.yer-dialog-body label>span,.yer-settings legend{font-size:12.5px;font-weight:800}
.yer-settings small,.yer-dialog-body small{color:var(--app-muted,#748097);font-weight:500}
.yer-settings input,.yer-settings textarea,.yer-dialog-body input:not([type=checkbox]),.yer-dialog-body select,.yer-dialog-body textarea{width:100%;min-height:40px;padding:8px 11px;border:1px solid var(--app-border,#dfe3ea);border-radius:10px;background:var(--app-surface,#fff);color:inherit;font-size:14px}
.yer-settings fieldset{margin:0;padding:0;border:0}
.yer-settings label.yer-check{display:flex;align-items:flex-start;gap:10px;padding:12px 14px;border:1px solid #e8d6a8;border-radius:12px;background:#fffaf0;cursor:pointer}
.yer-settings label.yer-check input[type=checkbox]{width:18px;min-height:18px;height:18px;margin-top:2px;flex:none;accent-color:#8c1d1b}
.yer-settings label.yer-check>span{display:grid;gap:3px;font-weight:500}
.yer-settings label.yer-check strong{font-size:13.5px}
.yer-delegate-search{max-width:320px;margin:6px 0 10px}
.yer-delegates{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:6px;max-height:260px;overflow:auto;padding:2px}
.yer-delegates label{display:flex!important;align-items:center;gap:8px;padding:8px 10px;border:1px solid var(--app-border,#e3e6ec);border-radius:10px;font-size:13px;cursor:pointer}
.yer-delegates label small{display:block}
.yer-delegates label[hidden]{display:none!important}
.yer-dialog{width:min(560px,calc(100vw - 24px));max-height:calc(100vh - 32px);padding:0;border:0;border-radius:18px;background:var(--app-surface,#fff);color:var(--app-text,#283142);box-shadow:0 30px 80px #0005}
.yer-dialog.is-small{width:min(440px,calc(100vw - 24px))}
.yer-dialog::backdrop{background:#10182899}
.yer-dialog form{display:flex;flex-direction:column;max-height:calc(100vh - 32px);margin:0}
.yer-dialog header{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:16px 20px;border-bottom:1px solid var(--app-border,#eef0f4)}
.yer-dialog h2{margin:0;font-size:17px;font-weight:850}
.yer-close{border:0;background:none;color:var(--app-muted,#748097);font-size:26px;line-height:1;cursor:pointer}
.yer-dialog-body{display:grid;gap:13px;padding:18px 20px;overflow:auto}
.yer-dialog-body p{margin:0;color:var(--app-muted,#5f6b80);font-size:14px;line-height:1.55}
.yer-checks{display:grid;gap:7px}
.yer-checks label{display:flex;align-items:center;gap:8px;font-size:13.5px;font-weight:650}
.yer-dialog-warn{padding:9px 12px;border-radius:10px;background:#fff4dc;color:#8a5d17!important;font-size:13px!important}
.yer-dialog footer{display:flex;justify-content:flex-end;gap:8px;padding:14px 20px;border-top:1px solid var(--app-border,#eef0f4)}
.sr-only{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}
@media(max-width:860px){
    .yer-hero{flex-direction:column;align-items:stretch}.yer-hero-side{text-align:left}
    .yer-table{min-width:0}.yer-table thead{display:none}
    .yer-table,.yer-table tbody,.yer-table tr,.yer-table td{display:block;width:100%}
    .yer-table tr{margin-bottom:12px;padding:12px 14px;border:1px solid var(--app-border,#e3e6ec);border-radius:14px}
    .yer-table td{display:grid;grid-template-columns:110px minmax(0,1fr);gap:8px;padding:6px 0;border:0}
    .yer-table td:before{content:attr(data-label);color:var(--app-muted,#748097);font-size:11px;font-weight:800;text-transform:uppercase}
    .yer-table td:first-child{display:block;padding-bottom:8px;border-bottom:1px solid var(--app-border,#eef0f4);font-size:15px}
    .yer-table td:first-child:before,.yer-table td.yer-actions:before{content:none}
    .yer-table td.yer-actions{display:flex;justify-content:flex-end;gap:6px;padding-top:10px}
    .yer-callout{flex-direction:column;align-items:stretch}.yer-callout .yer-btn{width:100%}
    .yer-settings{grid-template-columns:1fr}
    .yer-filters,.yer-toolbar-actions{width:100%}.yer-filters>*{flex:1 1 140px}.yer-search input{width:100%}
}
</style>

<script>
(function(){
    var categories=@json($categoryPayload);
    var closeAll=function(dialog){if(dialog&&dialog.open)dialog.close()};
    document.querySelectorAll('[data-yer-close]').forEach(function(button){button.addEventListener('click',function(){closeAll(button.closest('dialog'))})});

    // Generic confirmation dialog (remise, annulation, retrait, validation globale)
    var actionDialog=document.querySelector('[data-yer-action-dialog]');
    document.addEventListener('click',function(event){
        var trigger=event.target.closest('[data-yer-action]');
        if(!trigger||!actionDialog)return;
        var form=actionDialog.querySelector('[data-yer-action-form]');
        form.action=trigger.dataset.url;
        actionDialog.querySelector('[data-yer-action-method]').value=trigger.dataset.method||'POST';
        actionDialog.querySelector('[data-yer-action-title]').textContent=trigger.dataset.title||'Confirmer';
        actionDialog.querySelector('[data-yer-action-text]').textContent=trigger.dataset.text||'';
        var note=actionDialog.querySelector('[data-yer-action-note]'),reason=actionDialog.querySelector('[data-yer-action-reason]');
        note.hidden=trigger.dataset.field!=='note';reason.hidden=trigger.dataset.field!=='reason';
        note.querySelector('input').value='';reason.querySelector('input').value='';
        reason.querySelector('input').required=trigger.dataset.field==='reason';
        var submit=actionDialog.querySelector('[data-yer-action-submit]');
        submit.textContent=trigger.dataset.submit||'Confirmer';
        submit.classList.toggle('is-danger',trigger.dataset.danger==='1');
        actionDialog.showModal();
    });
    if(actionDialog){actionDialog.querySelector('form').addEventListener('submit',function(){var b=actionDialog.querySelector('[data-yer-action-submit]');setTimeout(function(){b.disabled=true},0)})}

    // Attribution dialog (création / modification)
    var editDialog=document.querySelector('[data-yer-edit-dialog]');
    if(editDialog){
        var form=editDialog.querySelector('[data-yer-edit-form]');
        var category=form.querySelector('[data-yer-category]'),amount=form.querySelector('[data-yer-amount]'),hint=form.querySelector('[data-yer-amount-hint]');
        var flags={food:form.querySelector('[data-yer-flag="food"]'),retreat:form.querySelector('[data-yer-flag="retreat"]'),leave:form.querySelector('[data-yer-flag="leave"]')};
        var other=form.querySelector('[data-yer-other]'),note=form.querySelector('[data-yer-note]');
        var lockAmount=function(){var def=categories[category.value]||{};amount.readOnly=!!def.locked;if(def.locked)amount.value=0;hint.textContent=def.locked?'Aucune enveloppe supplémentaire pour cette catégorie (primes et bonus déjà dus).':'Barème : '+new Intl.NumberFormat('fr-FR').format(def.envelope||0)+' F CFA'};
        var applyDefaults=function(){var def=categories[category.value]||{};amount.value=def.envelope||0;flags.food.checked=!!def.food;flags.retreat.checked=!!def.retreat;flags.leave.checked=!!def.leave;other.value=def.other||'';lockAmount()};
        category.addEventListener('change',applyDefaults);
        document.addEventListener('click',function(event){
            var trigger=event.target.closest('[data-yer-open-edit]');
            if(!trigger)return;
            var creating=trigger.dataset.mode==='create';
            form.action=creating?@json(route('year-end-rewards.store')):trigger.dataset.url;
            form.querySelector('[data-yer-method]').value=creating?'POST':'PUT';
            form.querySelector('[data-yer-method]').disabled=creating;
            editDialog.querySelector('[data-yer-edit-title]').textContent=creating?'Nouvelle attribution':'Modifier — '+trigger.dataset.name;
            var employeeField=form.querySelector('[data-yer-employee-field]'),employee=form.querySelector('[data-yer-employee]');
            employeeField.hidden=!creating;employee.disabled=!creating;employee.required=creating;
            form.querySelector('[name="reason"]').value='';
            if(creating){
                employee.value=trigger.dataset.employee||'';
                category.value=trigger.dataset.category||'other';
                applyDefaults();note.value='';
                form.querySelector('[data-yer-revalidate]').hidden=true;
            }else{
                var data=JSON.parse(trigger.dataset.reward||'{}');
                category.value=data.category;amount.value=data.envelope_amount;
                flags.food.checked=!!data.has_food_package;flags.retreat.checked=!!data.has_retreat;flags.leave.checked=!!data.has_leave;
                other.value=data.other_benefits||'';note.value=data.note||'';lockAmount();
                form.querySelector('[data-yer-revalidate]').hidden=!data.validated;
            }
            editDialog.showModal();
        });
    }

    var search=document.querySelector('[data-yer-delegate-search]');
    if(search){search.addEventListener('input',function(){var q=search.value.trim().toLowerCase();document.querySelectorAll('[data-yer-delegate]').forEach(function(item){item.hidden=q!==''&&item.dataset.yerDelegate.indexOf(q)===-1})})}
})();
</script>
@endsection
