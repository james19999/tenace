@extends('layouts.admin')

@section('content')
@php
    $tz = \App\Services\AttendanceService::TIMEZONE;
    $fmtTime = fn ($at) => $at ? $at->copy()->setTimezone($tz)->format('H:i') : '—';
    $fmtDuration = fn (int $m) => $m >= 60 ? intdiv($m, 60).' h '.str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT) : $m.' min';
@endphp
<div class="att-page" data-attendance
     data-check-in-url="{{ route('attendance.check-in.store') }}"
     data-check-out-url="{{ route('attendance.check-out.store') }}"
     data-csrf="{{ csrf_token() }}">
    <section class="att-card">
        <span class="att-eyebrow">Pointage</span>
        <h1>{{ now($tz)->translatedFormat('l d F Y') }}</h1>
        <p class="att-clock">Horaires : {{ $settings->work_start }} – {{ $settings->work_end }}</p>

        @if (session('attendance_notice'))
            <p class="att-alert">{{ session('attendance_notice') }}</p>
        @endif

        @if ($orderModeActive && $mustCheckIn)
            <div class="att-order-mode">
                <strong>Mode commande actif</strong>
                <p>Tu n’es pas au lieu de travail : tu peux uniquement enregistrer des commandes. Ta présence n’est pas comptée.</p>
                <p>Commandes enregistrées depuis l’activation : <b>{{ $orderModeOrders }}</b></p>
                <div class="att-actions">
                    <a class="att-btn" href="{{ route('product') }}">Enregistrer une commande</a>
                    <form method="POST" action="{{ route('attendance.order-mode.stop') }}">@csrf<button type="submit" class="att-btn att-btn-light">Quitter le mode commande</button></form>
                </div>
            </div>
        @endif

        @if ($mustCheckIn)
            <p>Pour accéder à ton espace, pointe ton arrivée <b>depuis ton téléphone</b>, au lieu de travail. Ta position est vérifiée au moment du pointage.</p>
            <div class="att-actions">
                <button type="button" class="att-btn att-btn-lg" data-attendance-action="check-in">Pointer mon arrivée</button>
            </div>
        @elseif ($today?->check_in_at)
            <dl class="att-summary">
                <div><dt>Arrivée</dt><dd>{{ $fmtTime($today->check_in_at) }}</dd></div>
                <div><dt>Retard</dt><dd>{{ $today->late_minutes > 0 ? $fmtDuration($today->late_minutes) : 'Aucun' }}</dd></div>
                <div><dt>Départ</dt><dd>{{ $fmtTime($today->check_out_at) }}@if($today->check_out_auto) <small>(clôturé automatiquement)</small>@endif</dd></div>
                @if ($today->overtime_minutes > 0)
                    <div><dt>Après {{ $settings->work_end }}</dt><dd>{{ $fmtDuration($today->overtime_minutes) }} <small>(à valider par le DG)</small></dd></div>
                @endif
            </dl>
            <div class="att-actions">
                @if (! $today->check_out_at)
                    <button type="button" class="att-btn att-btn-lg" data-attendance-action="check-out">Pointer mon départ</button>
                @endif
                <a class="att-btn att-btn-light" href="{{ $homeUrl }}">Aller à mon espace</a>
            </div>
        @else
            <p>{{ $isWorkingDay ? 'Le pointage d’arrivée est fermé pour aujourd’hui.' : 'Aujourd’hui n’est pas un jour travaillé.' }}</p>
            <div class="att-actions"><a class="att-btn att-btn-light" href="{{ $homeUrl }}">Aller à mon espace</a></div>
        @endif

        <p class="att-status" data-attendance-status role="status" aria-live="polite"></p>

        @if ($mustCheckIn && $canTakeOrders && ! $orderModeActive)
            <form method="POST" action="{{ route('attendance.order-mode.start') }}" class="att-order-offer" data-order-offer hidden>
                @csrf
                <input type="hidden" name="latitude"><input type="hidden" name="longitude"><input type="hidden" name="accuracy">
                <strong>Tu n’es pas au boulot. Veux-tu enregistrer une commande ?</strong>
                <p>Si oui, tu auras accès uniquement à la prise de commande. Ta présence ne sera pas comptée et le DG verra que tu as utilisé ce mode.</p>
                <div class="att-actions">
                    <button type="submit" class="att-btn">Oui, enregistrer une commande</button>
                    <button type="button" class="att-btn att-btn-light" data-order-offer-close>Non</button>
                </div>
            </form>
        @endif

        <details class="att-permission" @if($errors->has('work_date') || $errors->has('arrive_by') || $errors->has('reason')) open @endif>
            <summary>Je vais arriver en retard : demander une permission</summary>
            <p>Si le DG accepte, aucun retard n’est compté avant l’heure indiquée.</p>
            <form method="POST" action="{{ route('attendance.permission.store') }}" class="att-permission-form">
                @csrf
                <label>Jour<input class="form-control" type="date" name="work_date" value="{{ old('work_date', now(\App\Services\AttendanceService::TIMEZONE)->toDateString()) }}" min="{{ now(\App\Services\AttendanceService::TIMEZONE)->toDateString() }}" required></label>
                <label>J’arriverai au plus tard à<input class="form-control" type="time" name="arrive_by" value="{{ old('arrive_by') }}" required></label>
                <label class="att-wide">Motif<textarea class="form-control" name="reason" rows="2" minlength="5" maxlength="500" required>{{ old('reason') }}</textarea></label>
                @foreach (['work_date', 'arrive_by', 'reason'] as $field)
                    @error($field)<p class="att-field-error att-wide">{{ $message }}</p>@enderror
                @endforeach
                <div class="att-wide"><button type="submit" class="att-btn">Envoyer la demande</button></div>
            </form>
            @if ($permissions->isNotEmpty())
                <ul class="att-permission-list">
                    @foreach ($permissions as $permission)
                        <li>{{ $permission->work_date->format('d/m') }} · arrivée {{ $permission->arrive_by }} ·
                            <b class="is-{{ $permission->status }}">{{ ['pending' => 'En attente', 'approved' => 'Acceptée', 'rejected' => 'Refusée'][$permission->status] ?? $permission->status }}</b>
                        </li>
                    @endforeach
                </ul>
            @endif
        </details>

        <form method="POST" action="{{ route('logout') }}" class="att-logout">@csrf<button type="submit">Me déconnecter</button></form>
    </section>
    <div class="att-page-extra">@include('attendance.partials.my-month')</div>
</div>

<style>
.att-page-extra{width:min(100%,560px);margin-top:16px}
.att-permission{margin-top:20px;padding:12px 14px;border:1px solid color-mix(in srgb,var(--app-text,#292d38) 14%,transparent);border-radius:10px}
.att-permission summary{font-weight:750;cursor:pointer}
.att-permission-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.att-permission-form label{margin:0;font-size:13px;font-weight:700}
.att-permission-form .form-control{display:block;width:100%;margin-top:4px}
.att-wide{grid-column:1/-1}
.att-field-error{margin:0;color:#b42318;font-size:13px;font-weight:600}
.att-permission-list{margin:12px 0 0;padding-left:18px;font-size:13px}
.att-permission-list .is-approved{color:#067647}.att-permission-list .is-rejected{color:#b42318}.att-permission-list .is-pending{color:#93370d}
@media(max-width:520px){.att-permission-form{grid-template-columns:1fr}}
.att-page{display:grid;place-items:start center;padding:clamp(12px,3vw,32px)}
.att-card{width:min(100%,560px);padding:clamp(20px,4vw,32px);background:var(--app-surface,#fff);color:var(--app-text,#292d38);border:1px solid color-mix(in srgb,var(--app-text,#292d38) 14%,var(--app-surface,#fff));border-radius:var(--app-radius,14px);box-shadow:0 18px 50px rgba(0,0,0,.08)}
.att-eyebrow{font-size:11px;letter-spacing:.08em;font-weight:800;text-transform:uppercase;color:var(--app-primary,#851b1b)}
.att-card h1{margin:6px 0 2px;font-size:clamp(22px,4vw,28px);font-weight:850;text-transform:capitalize}
.att-clock{margin:0 0 16px;color:var(--app-muted,#747b89);font-size:13px}
.att-card p{line-height:1.55}
.att-alert{padding:10px 12px;border-left:4px solid var(--app-primary,#851b1b);background:color-mix(in srgb,var(--app-primary,#851b1b) 8%,transparent);border-radius:8px;font-weight:600}
.att-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:16px}
.att-actions form{margin:0}
.att-btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:10px 16px;border:1px solid var(--app-primary,#851b1b);background:var(--app-primary,#851b1b);color:#fff!important;border-radius:8px;font-weight:750;text-decoration:none;cursor:pointer}
.att-btn[disabled]{opacity:.6;cursor:wait}
.att-btn-lg{width:100%;min-height:56px;font-size:17px}
.att-btn-light{background:transparent;color:var(--app-text,#292d38)!important;border-color:color-mix(in srgb,var(--app-text,#292d38) 25%,transparent)}
.att-status{min-height:1.5em;margin-top:14px;font-weight:600}
.att-status.is-error{color:#b42318}.att-status.is-ok{color:#067647}
.att-summary{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:12px 0 0}
.att-summary div{padding:10px 12px;border:1px solid color-mix(in srgb,var(--app-text,#292d38) 12%,transparent);border-radius:8px}
.att-summary dt{font-size:12px;color:var(--app-muted,#747b89);font-weight:700}
.att-summary dd{margin:2px 0 0;font-size:18px;font-weight:800}
.att-summary small{font-size:11px;font-weight:600;color:var(--app-muted,#747b89)}
.att-order-offer,.att-order-mode{margin-top:18px;padding:14px;border:1px dashed var(--app-primary,#851b1b);border-radius:10px}
.att-order-offer[hidden]{display:none}
.att-logout{margin-top:22px;text-align:center}
.att-logout button{border:0;background:none;color:var(--app-muted,#747b89);text-decoration:underline;cursor:pointer}
</style>
<script>
(function () {
    var root = document.querySelector('[data-attendance]');
    if (!root) return;
    var status = root.querySelector('[data-attendance-status]');
    var offer = root.querySelector('[data-order-offer]');

    function say(text, kind) {
        status.textContent = text;
        status.className = 'att-status' + (kind ? ' is-' + kind : '');
    }

    function locate() {
        return new Promise(function (resolve, reject) {
            if (!navigator.geolocation) {
                reject(new Error('La géolocalisation n’est pas disponible sur cet appareil.'));
                return;
            }
            navigator.geolocation.getCurrentPosition(resolve, function (error) {
                reject(new Error(error.code === 1
                    ? 'La localisation est refusée. Autorise-la pour ce site dans les réglages du navigateur, puis réessaie.'
                    : 'Ton téléphone ne trouve pas ta position. Active le GPS (mode précis) puis réessaie.'));
            }, {enableHighAccuracy: true, timeout: 25000, maximumAge: 0});
        });
    }

    root.querySelectorAll('[data-attendance-action]').forEach(function (button) {
        button.addEventListener('click', function () {
            var action = button.dataset.attendanceAction;
            button.disabled = true;
            if (offer) offer.hidden = true;
            say('Recherche de ta position…');
            locate().then(function (position) {
                var payload = {
                    latitude: position.coords.latitude,
                    longitude: position.coords.longitude,
                    accuracy: Math.round(position.coords.accuracy || 0)
                };
                say('Vérification de ta position…');
                return fetch(action === 'check-in' ? root.dataset.checkInUrl : root.dataset.checkOutUrl, {
                    method: 'POST', credentials: 'same-origin',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf},
                    body: JSON.stringify(payload)
                }).then(function (response) {
                    return response.json().catch(function () { return {}; }).then(function (data) {
                        if (response.ok && data.ok) {
                            say(data.message, 'ok');
                            setTimeout(function () { window.location.href = data.redirect || window.location.href; }, 1200);
                            return;
                        }
                        say(data.message || 'Le pointage n’a pas pu être enregistré. Réessaie.', 'error');
                        if (data.offer_order_mode && offer) {
                            offer.querySelector('[name=latitude]').value = payload.latitude;
                            offer.querySelector('[name=longitude]').value = payload.longitude;
                            offer.querySelector('[name=accuracy]').value = payload.accuracy;
                            offer.hidden = false;
                        }
                        button.disabled = false;
                    });
                });
            }).catch(function (error) {
                say(error.message || 'Connexion impossible. Vérifie ta connexion internet puis réessaie.', 'error');
                button.disabled = false;
            });
        });
    });

    var close = root.querySelector('[data-order-offer-close]');
    if (close) close.addEventListener('click', function () { offer.hidden = true; });
})();
</script>
@endsection
