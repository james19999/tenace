@php
    $attendanceService = app(\App\Services\AttendanceService::class);
    $attendanceUser = auth()->user();
    $attendanceToday = $attendanceService->settings()->enabled && $attendanceService->isSubject($attendanceUser)
        ? $attendanceService->today($attendanceUser) : null;
    $attendanceOrderMode = session(\App\Http\Middleware\RequireAttendanceCheckIn::ORDER_MODE_SESSION_KEY);
@endphp
@if ($attendanceToday?->check_in_at && ! $attendanceToday->check_out_at && ! request()->routeIs('attendance.*'))
    <a class="att-bar" href="{{ route('attendance.check-in') }}">
        <span class="material-icons" aria-hidden="true">schedule</span>
        Arrivée pointée à {{ $attendanceToday->check_in_at->copy()->setTimezone(\App\Services\AttendanceService::TIMEZONE)->format('H:i') }}
        <b>Pointer mon départ</b>
    </a>
@elseif (is_array($attendanceOrderMode) && ! request()->routeIs('attendance.*') && $attendanceService->mustCheckIn($attendanceUser))
    <a class="att-bar att-bar-order" href="{{ route('attendance.check-in') }}">
        <span class="material-icons" aria-hidden="true">shopping_bag</span>
        Mode commande : seule la prise de commande est disponible.
        <b>Pointer mon arrivée</b>
    </a>
@endif
<style>
.att-bar{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0 0 14px;padding:10px 14px;border-left:4px solid var(--app-primary,#851b1b);background:var(--app-surface,#fff);color:var(--app-text,#292d38)!important;border-radius:8px;font-size:13px;text-decoration:none;box-shadow:0 2px 10px rgba(0,0,0,.05)}
.att-bar b{margin-left:auto;color:var(--app-primary,#851b1b)}
.att-bar-order{border-left-color:#b54708}
</style>
