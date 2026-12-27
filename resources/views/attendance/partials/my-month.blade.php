@php
    $attSvc = app(\App\Services\AttendanceService::class);
    $attUser = auth()->user();
    $attEnabled = $attSvc->settings()->enabled;
    $attIsSubject = $attEnabled && $attSvc->isSubject($attUser);
    $attMonth = $attSvc->now()->startOfMonth();
    $attRow = $attIsSubject ? ($attSvc->monthSummaries(collect([$attUser->loadMissing('employeeProfile')]), $attMonth)[$attUser->id] ?? null) : null;
    $attAward = $attEnabled ? \App\Models\AttendanceMonthlyAward::query()->with('winners.user:id,name')->orderByDesc('month')->first() : null;
    $attF = fn ($v) => number_format((int) $v, 0, ',', ' ').' F';
    $attDur = fn (int $m) => $m >= 60 ? intdiv($m, 60).' h '.str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT) : $m.' min';
@endphp
@if ($attAward && $attIsSubject)
    <section class="att-award" aria-label="Meilleur employé assidu">
        <span class="material-icons" aria-hidden="true">emoji_events</span>
        <div>
            <span class="att-award-kicker">Meilleur{{ $attAward->winners->count() > 1 ? 's' : '' }} employé{{ $attAward->winners->count() > 1 ? 's' : '' }} assidu{{ $attAward->winners->count() > 1 ? 's' : '' }} · {{ $attAward->month->translatedFormat('F Y') }}</span>
            <strong>{{ $attAward->winners->map(fn ($w) => $w->user?->name)->filter()->join(', ', ' et ') }}</strong>
            <p>
                Prix : {{ $attF($attAward->prize_amount) }}@if($attAward->prize_label) — {{ $attAward->prize_label }}@endif
                @if ($attAward->winners->count() > 1) · partagé, {{ $attF($attAward->winners->first()->share_amount) }} chacun @endif
                · ajouté au salaire du mois.
                @if ($attAward->winners->contains('user_id', $attUser->id)) <b>Bravo, c’est toi !</b> @endif
            </p>
        </div>
    </section>
@endif
@if ($attRow)
    <section class="att-mymonth" aria-label="Ma présence ce mois">
        <div class="att-mymonth-head">
            <span class="material-icons" aria-hidden="true">fact_check</span>
            <div><span class="att-award-kicker">Présence · {{ $attMonth->translatedFormat('F Y') }}</span><h2>Ma présence ce mois</h2></div>
            <a href="{{ route('attendance.check-in') }}">Pointage et permissions</a>
        </div>
        <div class="att-mymonth-grid">
            <div><span>Jours présents</span><b>{{ $attRow['present_days'] }} / {{ $attRow['working_days'] }}</b></div>
            <div><span>Absences</span><b>{{ $attRow['absent_days'] }}</b>@if($attRow['absence_deduction'])<small>− {{ $attF($attRow['absence_deduction']) }}</small>@endif</div>
            <div><span>Retards comptés</span><b>{{ $attRow['late_days'] }} j · {{ $attDur($attRow['late_charged_minutes']) }}</b>@if($attRow['late_deduction'])<small>− {{ $attF($attRow['late_deduction']) }}</small>@endif</div>
            <div><span>Heures sup validées</span><b>{{ $attDur($attRow['overtime_approved_minutes']) }}</b>@if($attRow['overtime_amount'])<small>+ {{ $attF($attRow['overtime_amount']) }}</small>@endif @if($attRow['overtime_pending_minutes'])<small>{{ $attDur($attRow['overtime_pending_minutes']) }} en attente du DG</small>@endif</div>
            @if ($attRow['leave_days'])<div><span>Congés payés</span><b>{{ $attRow['leave_days'] }} j</b></div>@endif
            @if ($attRow['prize_amount'])<div><span>Prix d’assiduité</span><b>+ {{ $attF($attRow['prize_amount']) }}</b></div>@endif
            <div class="att-mymonth-total"><span>Effet sur mon salaire</span><b class="{{ $attRow['adjustment'] < 0 ? 'is-neg' : 'is-pos' }}">{{ $attRow['adjustment'] > 0 ? '+ ' : ($attRow['adjustment'] < 0 ? '− ' : '') }}{{ $attF(abs($attRow['adjustment'])) }}</b></div>
        </div>
        <p class="att-mymonth-note">Retard au-delà de {{ $attSvc->settings()->late_tolerance_minutes }} min et absence sans congé : déduits au taux horaire. Heures après {{ $attSvc->settings()->work_end }} : ajoutées après validation du DG.</p>
    </section>
@endif
<style>
.att-award,.att-mymonth{margin:0 0 16px;padding:16px;background:var(--app-surface,#fff);color:var(--app-text,#292d38);border:1px solid color-mix(in srgb,var(--app-text,#292d38) 14%,var(--app-surface,#fff));border-radius:var(--app-radius,12px)}
.att-award{display:flex;gap:14px;align-items:flex-start;border-left:4px solid #dc6803}
.att-award>.material-icons{font-size:34px;color:#dc6803}
.att-award strong{display:block;font-size:18px;font-weight:850}
.att-award p{margin:4px 0 0;font-size:13px}
.att-award-kicker{display:block;font-size:11px;letter-spacing:.06em;font-weight:800;text-transform:uppercase;color:var(--app-muted,#747b89)}
.att-mymonth-head{display:flex;align-items:center;gap:12px;margin-bottom:12px}
.att-mymonth-head>.material-icons{font-size:28px;color:var(--app-primary,#851b1b)}
.att-mymonth-head h2{margin:0;font-size:18px;font-weight:800}
.att-mymonth-head a{margin-left:auto;font-size:13px;font-weight:700;color:var(--app-primary,#851b1b)}
.att-mymonth-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px}
.att-mymonth-grid div{padding:10px 12px;border:1px solid color-mix(in srgb,var(--app-text,#292d38) 12%,transparent);border-radius:8px}
.att-mymonth-grid span{display:block;font-size:12px;color:var(--app-muted,#747b89);font-weight:700}
.att-mymonth-grid b{display:block;font-size:17px;font-weight:850}
.att-mymonth-grid small{display:block;font-size:12px;font-weight:700;color:var(--app-muted,#747b89)}
.att-mymonth-total b.is-neg{color:#b42318}.att-mymonth-total b.is-pos{color:#067647}
.att-mymonth-note{margin:10px 0 0;font-size:12px;color:var(--app-muted,#747b89)}
</style>
