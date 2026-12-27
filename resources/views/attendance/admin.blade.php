@extends('layouts.admin')

@section('content')
@php
    $tz = \App\Services\AttendanceService::TIMEZONE;
    $fmtTime = fn ($at) => $at ? $at->copy()->setTimezone($tz)->format('H:i') : '—';
    $fmtDuration = fn (int $m) => $m >= 60 ? intdiv($m, 60).' h '.str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT) : $m.' min';
    $fmtMoney = fn ($v) => number_format((int) $v, 0, ',', ' ').' F';
    $fmtDistance = fn (?int $d) => $d === null ? '—' : ($d >= 1000 ? number_format($d / 1000, 1, ',', ' ').' km' : $d.' m');
    $isToday = $date->isSameDay(now($tz));
    $dayEnded = $date->lt(now($tz)->startOfDay()) || ($isToday && now($tz)->format('H:i') >= $settings->work_end);
    $resultLabels = [
        'too_far' => 'Hors du lieu de travail',
        'low_accuracy' => 'Position imprécise',
        'not_mobile' => 'Pas depuis un téléphone',
        'order_mode' => 'Mode commande',
    ];
    $tabs = [
        'jour' => ['Jour', 'today'],
        'refus' => ['Refus et mode commande', 'gpp_bad'],
        'valider' => ['À valider', 'task_alt'],
        'mois' => ['Bilan du mois', 'emoji_events'],
        'conges' => ['Congés et dimanches', 'beach_access'],
        'reglages' => ['Réglages', 'settings'],
    ];
    $tab = array_key_exists((string) request('tab'), $tabs) ? (string) request('tab') : 'jour';
    $tabUrl = fn (string $key) => route('attendance.admin', ['tab' => $key, 'date' => $date->toDateString(), 'month' => $month->format('Y-m')]);
    $pendingCount = $pendingOvertime->count() + $pendingPermissions->count();
    $refusedCount = $attempts->where('kind', '!=', 'order_mode')->count();
    $present = $days->filter(fn ($d) => $d->check_in_at)->count();
    $late = $days->filter(fn ($d) => $d->late_minutes > $settings->late_tolerance_minutes)->count();
@endphp
<div class="att-admin">
    <header class="att-admin-head">
        <div>
            <span class="att-eyebrow">Présence</span>
            <h1>Pointage des employés</h1>
            <p>Arrivées et départs vérifiés par GPS, au lieu de travail, depuis le téléphone.</p>
        </div>
        @if (in_array($tab, ['jour', 'refus'], true))
        <form method="GET" action="{{ route('attendance.admin') }}">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
            <label>Jour <input class="form-control" type="date" name="date" value="{{ $date->toDateString() }}" max="{{ now($tz)->toDateString() }}" onchange="this.form.submit()"></label>
        </form>
        @endif
    </header>

    <nav class="att-tabs" role="tablist" aria-label="Sections de la présence">
        @foreach ($tabs as $key => [$label, $icon])
            <a href="{{ $tabUrl($key) }}" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" class="{{ $tab === $key ? 'is-active' : '' }}">
                <span class="material-icons" aria-hidden="true">{{ $icon }}</span>{{ $label }}
                @if ($key === 'valider' && $pendingCount)<b>{{ $pendingCount }}</b>@endif
                @if ($key === 'refus' && $refusedCount)<b class="is-soft">{{ $refusedCount }}</b>@endif
            </a>
        @endforeach
    </nav>

    @if (session('success'))<p class="att-flash">{{ session('success') }}</p>@endif
    @if ($errors->any())<p class="att-flash att-flash-error">{{ $errors->first() }}</p>@endif

    @if ($pendingCount && $tab !== 'valider')
        <p class="att-flash att-flash-warn"><a href="{{ $tabUrl('valider') }}">{{ $pendingCount }} élément{{ $pendingCount > 1 ? 's' : '' }} à valider</a> (heures sup ou permissions).</p>
    @endif
    @unless ($settings->enabled)
        <p class="att-flash att-flash-warn"><b>Le pointage est désactivé.</b> Personne n’est obligé de pointer tant que tu ne l’actives pas dans les réglages ci-dessous.</p>
    @endunless

    @if ($tab === 'jour')
    <section class="att-stats">
        <article><span>Employés concernés</span><strong>{{ $employees->count() }}</strong></article>
        <article><span>Présents</span><strong>{{ $present }}</strong></article>
        <article><span>En retard</span><strong>{{ $late }}</strong><small>au-delà de {{ $settings->late_tolerance_minutes }} min</small></article>
        <article><span>Tentatives refusées</span><strong>{{ $attempts->where('kind', '!=', 'order_mode')->count() }}</strong></article>
    </section>

    <section class="att-panel" id="jour">
        <h2>{{ $date->translatedFormat('l d F Y') }}</h2>
        @unless ($isWorkingDay)<p class="att-muted">Jour non travaillé.</p>@endunless
        <div class="table-responsive">
            <table class="table att-table">
                <thead><tr><th>Employé</th><th>Arrivée</th><th>Retard</th><th>Départ</th><th>Après {{ $settings->work_end }}</th><th>Statut</th></tr></thead>
                <tbody>
                @forelse ($employees as $employee)
                    @php($day = $days->get($employee->id))
                    <tr>
                        <td><b>{{ $employee->name }}</b><small>{{ $employee->user_type }}</small></td>
                        <td>{{ $fmtTime($day?->check_in_at) }}@if($day?->check_in_distance !== null)<small>à {{ $fmtDistance($day->check_in_distance) }}</small>@endif</td>
                        @php($arriveBy = $permissionsByUser->get($employee->id))
                        @php($lateNow = $day ? app(\App\Services\AttendanceService::class)->effectiveLateMinutes($day, $arriveBy) : 0)
                        <td>
                            @if ($day && $lateNow > 0)
                                <span class="att-pill {{ $lateNow > $settings->late_tolerance_minutes ? 'is-bad' : '' }}">{{ $fmtDuration($lateNow) }}</span>
                            @else
                                —
                            @endif
                            @if ($arriveBy)<small>permission jusqu’à {{ $arriveBy }}</small>@endif
                        </td>
                        <td>{{ $fmtTime($day?->check_out_at) }}@if($day?->check_out_auto)<small>clôturé auto</small>@elseif($day?->check_out_distance !== null)<small>à {{ $fmtDistance($day->check_out_distance) }}</small>@endif</td>
                        <td>
                            @if ($day && $day->overtime_minutes > 0)
                                @if ($day->overtime_status === 'approved')
                                    <span class="att-pill is-ok">{{ $fmtDuration($day->overtime_approved_minutes) }}</span><small>validées</small>
                                @elseif ($day->overtime_status === 'rejected')
                                    <span class="att-pill">{{ $fmtDuration($day->overtime_minutes) }}</span><small>refusées</small>
                                @else
                                    <span class="att-pill is-wait">{{ $fmtDuration($day->overtime_minutes) }}</span><small>à valider</small>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            @if ($day?->check_in_at)
                                <span class="att-pill is-ok">{{ $day->check_out_at ? 'Parti' : 'Présent' }}</span>
                            @elseif ($leaveUsers->has($employee->id))
                                <span class="att-pill is-wait">Congé payé</span>
                            @elseif (! $isWorkingDay)
                                —
                            @elseif ($dayEnded)
                                <span class="att-pill is-bad">Absent</span>
                            @else
                                <span class="att-pill">Pas encore pointé</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="att-muted">Aucun employé n’est soumis au pointage.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @endif

    @if ($tab === 'valider')
    <section class="att-panel" id="a-valider">
        <h2>À valider</h2>
        <h3>Heures supplémentaires</h3>
        @forelse ($pendingOvertime as $ot)
            <form method="POST" action="{{ route('attendance.admin.overtime', $ot) }}" class="att-decision">
                @csrf
                <div><b>{{ $ot->user?->name }}</b><small>{{ $ot->work_date->translatedFormat('D d/m') }} · départ {{ $fmtTime($ot->check_out_at) }} · {{ $fmtDuration($ot->overtime_minutes) }} après {{ $settings->work_end }}</small></div>
                <label>Minutes à payer<input class="form-control" type="number" name="minutes" min="1" max="{{ $ot->overtime_minutes }}" value="{{ $ot->overtime_minutes }}"></label>
                <button type="submit" name="decision" value="approve" class="btn btn-success btn-sm">Valider</button>
                <button type="submit" name="decision" value="reject" class="btn btn-outline-danger btn-sm">Refuser</button>
            </form>
        @empty
            <p class="att-muted">Aucune heure supplémentaire en attente.</p>
        @endforelse

        <h3>Permissions de retard</h3>
        @forelse ($pendingPermissions as $permission)
            <form method="POST" action="{{ route('attendance.admin.permission', $permission) }}" class="att-decision">
                @csrf
                <div><b>{{ $permission->user?->name }}</b><small>{{ $permission->work_date->translatedFormat('D d/m') }} · arrivée au plus tard à {{ $permission->arrive_by }}</small><small>« {{ $permission->reason }} »</small></div>
                <button type="submit" name="decision" value="approve" class="btn btn-success btn-sm">Accepter</button>
                <button type="submit" name="decision" value="reject" class="btn btn-outline-danger btn-sm">Refuser</button>
            </form>
        @empty
            <p class="att-muted">Aucune demande de permission en attente.</p>
        @endforelse
    </section>

    @endif

    @if ($tab === 'mois')
    <section class="att-panel" id="mois">
        <div class="att-panel-head">
            <h2>Bilan de {{ $month->translatedFormat('F Y') }}</h2>
            <form method="GET" action="{{ route('attendance.admin') }}">
                <input type="hidden" name="tab" value="mois">
                <input type="hidden" name="date" value="{{ $date->toDateString() }}">
                <label>Mois <input class="form-control" type="month" name="month" value="{{ $month->format('Y-m') }}" max="{{ now($tz)->format('Y-m') }}" onchange="this.form.submit()"></label>
            </form>
        </div>
        <p class="att-muted">
            Taux horaire = salaire ÷ ({{ $settings->working_days_per_month }} j × {{ intdiv(app(\App\Services\AttendanceService::class)->workdayMinutes(), 60) }} h).
            Retard au-delà de {{ $settings->late_tolerance_minutes }} min et absence sans congé déduits au taux horaire ; heure sup validée = taux ÷ {{ $settings->overtime_divisor }}.
            @if ($settings->enabled_since) Comptage depuis le {{ $settings->enabled_since->format('d/m/Y') }}. @else Le comptage commencera le jour où tu activeras le pointage. @endif
        </p>
        <div class="table-responsive">
            <table class="table att-table">
                <thead><tr><th>#</th><th>Employé</th><th>Présent</th><th>Absences</th><th>Retards</th><th>Heures sup</th><th>Prix</th><th>Effet sur le salaire</th></tr></thead>
                <tbody>
                @forelse ($ranking as $i => $row)
                    <tr class="{{ $row['is_best'] ? 'is-best' : '' }}">
                        <td>@if($row['is_best'])<span class="material-icons att-trophy" title="Meilleur employé assidu">emoji_events</span>@else {{ $i + 1 }} @endif</td>
                        <td><b>{{ $row['user']->name }}</b><small>{{ $row['salary'] ? number_format($row['salary'], 0, ',', ' ').' F · '.number_format($row['hourly_rate'], 0, ',', ' ').' F/h' : 'Salaire non renseigné' }}</small></td>
                        <td>{{ $row['present_days'] }} / {{ $row['working_days'] }}@if($row['leave_days'])<small>{{ $row['leave_days'] }} j de congé</small>@endif</td>
                        <td>{{ $row['absent_days'] }}@if($row['absence_deduction'])<small>− {{ $fmtMoney($row['absence_deduction']) }}</small>@endif</td>
                        <td>{{ $fmtDuration($row['late_minutes']) }}@if($row['late_deduction'])<small>− {{ $fmtMoney($row['late_deduction']) }} ({{ $row['late_days'] }} j)</small>@endif</td>
                        <td>{{ $fmtDuration($row['overtime_approved_minutes']) }}@if($row['overtime_amount'])<small>+ {{ $fmtMoney($row['overtime_amount']) }}</small>@endif @if($row['overtime_pending_minutes'])<small>{{ $fmtDuration($row['overtime_pending_minutes']) }} à valider</small>@endif</td>
                        <td>{{ $row['prize_amount'] ? '+ '.$fmtMoney($row['prize_amount']) : '—' }}</td>
                        <td><span class="att-pill {{ $row['adjustment'] < 0 ? 'is-bad' : ($row['adjustment'] > 0 ? 'is-ok' : '') }}">{{ $row['adjustment'] > 0 ? '+ ' : ($row['adjustment'] < 0 ? '− ' : '') }}{{ $fmtMoney(abs($row['adjustment'])) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="att-muted">Aucune journée comptée pour ce mois.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @php($best = $ranking->where('is_best', true))
        <div class="att-award-box">
            <h3>Prix du meilleur employé assidu</h3>
            @if ($award)
                <p>Enregistré : <b>{{ $fmtMoney($award->prize_amount) }}</b>@if($award->prize_label) — {{ $award->prize_label }}@endif, pour
                    <b>{{ $award->winners->map(fn ($w) => $w->user?->name)->filter()->join(', ', ' et ') }}</b>
                    @if ($award->winners->count() > 1) ({{ $fmtMoney($award->winners->first()->share_amount) }} chacun)@endif.
                    Ajouté à leur salaire de {{ $month->translatedFormat('F Y') }} et visible par tous les employés concernés.</p>
            @endif
            @if ($best->isNotEmpty())
                <p class="att-muted">Actuellement en tête : <b>{{ $best->map(fn ($r) => $r['user']->name)->join(', ', ' et ') }}</b> (moins d’absences, puis moins de minutes de retard{{ $best->count() > 1 ? ' — égalité, le prix sera partagé' : '' }}).
                    @if ($month->isSameMonth(now($tz))) Le mois n’est pas terminé : le classement peut encore changer. @endif</p>
                <form method="POST" action="{{ route('attendance.admin.award') }}" class="att-inline-form">
                    @csrf
                    <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
                    <label>Montant du prix (F CFA)<input class="form-control" type="number" name="prize_amount" min="1" value="{{ old('prize_amount', $award?->prize_amount) }}" required></label>
                    <label>Description (facultatif)<input class="form-control" name="prize_label" maxlength="255" value="{{ old('prize_label', $award?->prize_label) }}" placeholder="Ex. Prime d’assiduité"></label>
                    <button type="submit" class="btn btn-primary">{{ $award ? 'Mettre à jour le prix' : 'Attribuer le prix' }}</button>
                </form>
            @endif
        </div>
    </section>

    @endif

    @if ($tab === 'conges')
    <section class="att-panel" id="conges">
        <h2>Congés payés et dimanches ouverts</h2>
        <div class="att-two">
            <div>
                <h3>Mettre un employé en congé payé</h3>
                <form method="POST" action="{{ route('attendance.admin.leaves.store') }}" class="att-inline-form">
                    @csrf
                    <label>Employé<select class="form-control" name="user_id" required><option value="">Choisir</option>@foreach($employees as $employee)<option value="{{ $employee->id }}" @selected((string) old('user_id') === (string) $employee->id)>{{ $employee->name }}</option>@endforeach</select></label>
                    <label>Du<input class="form-control" type="date" name="starts_on" value="{{ old('starts_on') }}" required></label>
                    <label>Au<input class="form-control" type="date" name="ends_on" value="{{ old('ends_on') }}" required></label>
                    <label>Motif<input class="form-control" name="reason" maxlength="255" value="{{ old('reason') }}" placeholder="Facultatif"></label>
                    <button type="submit" class="btn btn-primary">Enregistrer le congé</button>
                </form>
                <ul class="att-list">
                    @forelse ($leaves as $leave)
                        <li><span><b>{{ $leave->user?->name }}</b> · du {{ $leave->starts_on->format('d/m/Y') }} au {{ $leave->ends_on->format('d/m/Y') }}@if($leave->reason) · {{ $leave->reason }}@endif</span>
                            <form method="POST" action="{{ route('attendance.admin.leaves.destroy', $leave) }}">@csrf @method('DELETE')<button type="submit" class="btn btn-link btn-sm">Supprimer</button></form></li>
                    @empty
                        <li class="att-muted">Aucun congé récent ou à venir.</li>
                    @endforelse
                </ul>
            </div>
            <div>
                <h3>Ouvrir un dimanche</h3>
                <form method="POST" action="{{ route('attendance.admin.sundays.store') }}" class="att-inline-form">
                    @csrf
                    <label>Dimanche<input class="form-control" type="date" name="work_date" value="{{ old('work_date') }}" required></label>
                    <button type="submit" class="btn btn-primary">Ouvrir ce dimanche</button>
                </form>
                <p class="att-muted">Un dimanche ouvert compte comme une journée normale : pointage obligatoire, retard et absence comptés.</p>
                <ul class="att-list">
                    @forelse ($openSundays as $sunday)
                        <li><span>{{ $sunday->work_date->translatedFormat('l d/m/Y') }}</span>
                            <form method="POST" action="{{ route('attendance.admin.sundays.destroy', $sunday) }}">@csrf @method('DELETE')<button type="submit" class="btn btn-link btn-sm">Fermer</button></form></li>
                    @empty
                        <li class="att-muted">Aucun dimanche ouvert.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </section>

    @endif

    @if ($tab === 'refus')
    <section class="att-panel">
        <h2>Tentatives refusées et mode commande · {{ $date->translatedFormat('d F Y') }}</h2>
        <p class="att-muted">Chaque refus est gardé avec la distance au lieu de travail. En mode commande, on compte les commandes réellement créées ensuite dans la journée.</p>
        <div class="table-responsive">
            <table class="table att-table">
                <thead><tr><th>Heure</th><th>Employé</th><th>Motif</th><th>Distance</th><th>Précision</th><th>Commandes</th></tr></thead>
                <tbody>
                @forelse ($attempts as $attempt)
                    <tr>
                        <td>{{ $fmtTime($attempt->created_at) }}</td>
                        <td>{{ $attempt->user?->name }}<small>{{ $attempt->kind === 'check_out' ? 'Départ' : ($attempt->kind === 'check_in' ? 'Arrivée' : '') }}</small></td>
                        <td><span class="att-pill {{ $attempt->kind === 'order_mode' ? 'is-wait' : 'is-bad' }}">{{ $resultLabels[$attempt->result] ?? $attempt->result }}</span></td>
                        <td>
                            {{ $fmtDistance($attempt->distance) }}
                            @if ($attempt->latitude !== null)
                                <small><a href="https://www.google.com/maps?q={{ $attempt->latitude }},{{ $attempt->longitude }}" target="_blank" rel="noopener noreferrer">Voir sur la carte</a></small>
                            @endif
                        </td>
                        <td>{{ $attempt->accuracy !== null ? '± '.$attempt->accuracy.' m' : '—' }}</td>
                        <td>
                            @if ($attempt->kind === 'order_mode')
                                @php($count = $orderModeOrders[$attempt->id] ?? 0)
                                <span class="att-pill {{ $count > 0 ? 'is-ok' : 'is-bad' }}">{{ $count > 0 ? $count.' commande(s)' : 'Aucune commande' }}</span>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="att-muted">Aucune tentative refusée ce jour.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @endif

    @if ($tab === 'reglages')
    <section class="att-panel" id="reglages">
        <h2>Réglages du pointage</h2>
        <form method="POST" action="{{ route('attendance.admin.settings') }}" class="att-settings">
            @csrf @method('PUT')
            <label class="att-switch att-wide"><input type="checkbox" name="enabled" value="1" @checked(old('enabled', $settings->enabled))> <span><b>Activer le pointage obligatoire</b><small>Les employés concernés devront pointer leur arrivée avant d’utiliser l’application. Les absences et retards sont comptés à partir du jour d’activation.</small></span></label>
            <label>Latitude du lieu de travail<input class="form-control" name="workplace_latitude" inputmode="decimal" value="{{ old('workplace_latitude', $settings->workplace_latitude) }}" required></label>
            <label>Longitude du lieu de travail<input class="form-control" name="workplace_longitude" inputmode="decimal" value="{{ old('workplace_longitude', $settings->workplace_longitude) }}" required></label>
            <label>Rayon autorisé (m)<input class="form-control" type="number" name="radius_meters" min="30" max="5000" value="{{ old('radius_meters', $settings->radius_meters) }}" required></label>
            <label>Précision GPS maximale (m)<input class="form-control" type="number" name="max_accuracy_meters" min="10" max="1000" value="{{ old('max_accuracy_meters', $settings->max_accuracy_meters) }}" required></label>
            <label>Début de journée<input class="form-control" type="time" name="work_start" value="{{ old('work_start', $settings->work_start) }}" required></label>
            <label>Fin de journée (heures sup après)<input class="form-control" type="time" name="work_end" value="{{ old('work_end', $settings->work_end) }}" required></label>
            <label>Tolérance de retard (min)<input class="form-control" type="number" name="late_tolerance_minutes" min="0" max="120" value="{{ old('late_tolerance_minutes', $settings->late_tolerance_minutes) }}" required></label>
            <label>Heure sup = taux horaire ÷<input class="form-control" type="number" name="overtime_divisor" min="1" max="10" value="{{ old('overtime_divisor', $settings->overtime_divisor) }}" required></label>
            <label>Jours de base par mois (taux horaire)<input class="form-control" type="number" name="working_days_per_month" min="20" max="31" value="{{ old('working_days_per_month', $settings->working_days_per_month) }}" required></label>
            <p class="att-muted att-wide">Concernés par défaut : responsables (MNG), secrétaires, comptables et RCM. Pour un autre employé, ou pour dispenser quelqu’un, utilise « Soumis au pointage » dans son dossier employé.</p>
            <div class="att-wide"><button type="submit" class="btn btn-primary">Enregistrer les réglages</button></div>
        </form>
    </section>
    @endif
</div>

<style>
.att-admin{max-width:1180px;padding:clamp(14px,2vw,28px);color:var(--app-text)}
.att-admin-head{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap;margin-bottom:16px}
.att-admin-head h1{margin:5px 0;font-size:clamp(24px,3vw,32px);font-weight:850}
.att-admin-head p{margin:0;color:var(--app-muted)}
.att-admin-head label{font-size:13px;font-weight:700}
.att-eyebrow{font-size:11px;letter-spacing:.08em;font-weight:800;text-transform:uppercase;color:var(--app-primary)}
.att-flash{padding:10px 14px;border-radius:8px;border-left:4px solid #067647;background:color-mix(in srgb,#067647 8%,transparent)}
.att-flash-error{border-left-color:#b42318;background:color-mix(in srgb,#b42318 8%,transparent)}
.att-flash-warn{border-left-color:#b54708;background:color-mix(in srgb,#b54708 10%,transparent)}
.att-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:16px}
.att-stats article,.att-panel{padding:16px;background:var(--app-surface);border:1px solid color-mix(in srgb,var(--app-text) 14%,var(--app-surface));border-radius:var(--app-radius)}
.att-stats span{display:block;font-size:12px;color:var(--app-muted);font-weight:700}
.att-stats strong{font-size:26px;font-weight:850}
.att-stats small{display:block;color:var(--app-muted);font-size:11px}
.att-panel{margin-bottom:16px;scroll-margin-top:80px}
.att-panel h3{margin:16px 0 8px;font-size:15px;font-weight:800}
.att-panel-head{display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap}
.att-panel-head label{font-size:13px;font-weight:700}
.att-tabs{display:flex;gap:4px;overflow-x:auto;margin-bottom:16px;border-bottom:2px solid color-mix(in srgb,var(--app-text) 12%,transparent);scrollbar-width:thin}
.att-tabs a{display:inline-flex;align-items:center;gap:6px;flex:none;padding:10px 14px;margin-bottom:-2px;border-bottom:3px solid transparent;color:var(--app-muted);font-size:14px;font-weight:750;text-decoration:none;white-space:nowrap}
.att-tabs a .material-icons{font-size:18px}
.att-tabs a:hover{color:var(--app-text)}
.att-tabs a.is-active{color:var(--app-primary);border-bottom-color:var(--app-primary)}
.att-tabs b{padding:0 7px;border-radius:999px;background:#b42318;color:#fff;font-size:11px;line-height:18px}
.att-tabs b.is-soft{background:color-mix(in srgb,var(--app-text) 18%,transparent);color:var(--app-text)}
.att-flash a{font-weight:800;color:inherit;text-decoration:underline}
.att-nav{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px}
.att-nav a{padding:6px 12px;border-radius:999px;border:1px solid color-mix(in srgb,var(--app-text) 18%,transparent);color:var(--app-text);font-size:13px;font-weight:700;text-decoration:none}
.att-nav b{margin-left:4px;padding:0 7px;border-radius:999px;background:#b42318;color:#fff;font-size:11px}
.att-decision{display:flex;align-items:flex-end;gap:10px;flex-wrap:wrap;padding:10px 0;border-bottom:1px solid color-mix(in srgb,var(--app-text) 10%,transparent)}
.att-decision>div{flex:1 1 220px}
.att-decision small{display:block;color:var(--app-muted);font-size:12px}
.att-decision label{margin:0;font-size:12px;font-weight:700}
.att-decision .form-control{width:120px}
.att-table tr.is-best td{background:color-mix(in srgb,#dc6803 8%,transparent)}
.att-trophy{color:#dc6803;font-size:22px;vertical-align:middle}
.att-award-box{margin-top:12px;padding:14px;border:1px dashed #dc6803;border-radius:10px}
.att-award-box h3{margin-top:0}
.att-inline-form{display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap}
.att-inline-form label{margin:0;font-size:13px;font-weight:700}
.att-inline-form .form-control{display:block;margin-top:4px;min-width:160px}
.att-two{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px}
.att-list{list-style:none;margin:12px 0 0;padding:0}
.att-list li{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:6px 0;border-bottom:1px solid color-mix(in srgb,var(--app-text) 8%,transparent);font-size:13px}
.att-list form{margin:0}
@media(max-width:820px){.att-two{grid-template-columns:1fr}}
.att-panel h2{margin:0 0 10px;font-size:18px;font-weight:800;text-transform:capitalize}
.att-muted{color:var(--app-muted);font-size:13px}
.att-table td,.att-table th{vertical-align:middle;color:var(--app-text)}
.att-table small{display:block;color:var(--app-muted);font-size:11px}
.att-pill{display:inline-block;padding:3px 9px;border-radius:999px;font-size:12px;font-weight:750;background:color-mix(in srgb,var(--app-text) 9%,transparent)}
.att-pill.is-ok{background:#dcfae6;color:#067647}.att-pill.is-bad{background:#fee4e2;color:#b42318}.att-pill.is-wait{background:#fef0c7;color:#93370d}
.att-settings{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.att-settings label{margin:0;font-size:13px;font-weight:700}
.att-settings .form-control{display:block;width:100%;margin-top:5px}
.att-wide{grid-column:1/-1}
.att-switch{display:flex;gap:10px;align-items:flex-start}
.att-switch input{margin-top:4px;width:18px;height:18px}
.att-switch small{display:block;color:var(--app-muted);font-weight:500}
@media(max-width:640px){.att-settings{grid-template-columns:1fr}}
</style>
@endsection
