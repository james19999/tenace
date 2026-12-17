@php
    $rewardIcons = ['envelope' => 'payments', 'food' => 'shopping_basket', 'other' => 'workspace_premium', 'retreat' => 'groups', 'leave' => 'beach_access'];
    $hasRetreat = $reward && $reward->has_retreat;
    $hasLeave = $reward && $reward->has_leave;
@endphp
<section class="reward-sheet {{ session('mystery_box_just_opened') ? 'is-arriving' : '' }}" id="ma-recompense" aria-labelledby="reward-sheet-title">
    <header class="reward-sheet-head">
        <span class="reward-kicker">MA BOÎTE MYSTÈRE — RÉCOMPENSES DE FIN D’ANNÉE {{ $campaignYear }}</span>
        <h2 id="reward-sheet-title">Ta récompense, {{ $employee->name }}</h2>
        @if($reward)
            <div class="reward-head-meta">
                <span class="reward-category"><span class="material-icons" aria-hidden="true">badge</span>{{ $categoryLabel }}</span>
                <span class="reward-validation {{ $reward->isValidated() ? 'is-validated' : '' }}"><span class="material-icons" aria-hidden="true">{{ $reward->isValidated() ? 'verified' : 'hourglass_top' }}</span>{{ $reward->isValidated() ? 'Validée par la Direction Générale' : 'En cours de validation par la Direction Générale' }}</span>
            </div>
        @endif
    </header>

    @if(!$reward)
        <div class="reward-empty">
            <span class="material-icons" aria-hidden="true">hourglass_top</span>
            <div><strong>Ta récompense est en préparation</strong><p>La Direction Générale n’a pas encore enregistré ta récompense. Elle apparaîtra ici automatiquement, avec le statut de chaque avantage.</p></div>
        </div>
    @else
        <ul class="reward-elements">
            @foreach($rewardElements as $element)
                <li class="reward-element is-{{ $element['key'] }}">
                    <span class="reward-element-icon material-icons" aria-hidden="true">{{ $rewardIcons[$element['key']] ?? 'card_giftcard' }}</span>
                    <div class="reward-element-body">
                        <span class="reward-element-label">{{ $element['label'] }}</span>
                        <strong class="reward-element-detail">{{ $element['detail'] }}</strong>
                        @if($element['done_at'])
                            <small>{{ $element['key'] === 'retreat' ? 'Participation confirmée' : 'Remis' }} le {{ $element['done_at']->timezone('Africa/Lome')->format('d/m/Y à H:i') }}</small>
                        @elseif($element['key'] === 'envelope' && $element['status'] === 'validated')
                            <small>À retirer auprès de la Direction ou de la personne mandatée.</small>
                        @elseif($element['key'] === 'food' && $element['status'] === 'validated')
                            <small>Remise organisée par la Direction avant les fêtes.</small>
                        @endif
                    </div>
                    <span class="reward-status is-{{ $element['status'] }}">{{ $element['status_label'] }}</span>
                </li>
            @endforeach
        </ul>

        <div class="reward-info-grid">
            @if($hasLeave)
                <article class="reward-info">
                    <h3><span class="material-icons" aria-hidden="true">event</span>Calendrier</h3>
                    <dl>
                        <div><dt>Congés</dt><dd>Du vendredi 1er janvier au dimanche {{ $calendar['leave_end']->format('d/m/Y') }} inclus <em>(10 jours)</em></dd></div>
                        <div><dt>Reprise officielle</dt><dd>Lundi {{ $calendar['resume']->format('d/m/Y') }}</dd></div>
                        @if($hasRetreat)<div><dt>Retraite stratégique</dt><dd>Du vendredi {{ $calendar['retreat_start']->format('d') }} au dimanche {{ $calendar['retreat_end']->format('d/m/Y') }}</dd></div>@endif
                    </dl>
                </article>
            @endif
            @if($hasRetreat)
                <article class="reward-info">
                    <h3><span class="material-icons" aria-hidden="true">groups</span>Retraite stratégique avec le DG</h3>
                    <p>Prise en charge par la Direction :</p>
                    <ul>@foreach($retreatProgram as $item)<li>{{ $item }}</li>@endforeach</ul>
                </article>
            @endif
            @if($reward->note || $practicalInfo)
                <article class="reward-info is-note">
                    <h3><span class="material-icons" aria-hidden="true">campaign</span>Informations de la Direction</h3>
                    @if($reward->note)<p class="reward-personal-note">{!! nl2br(e($reward->note)) !!}</p>@endif
                    @if($practicalInfo)<p>{!! nl2br(e($practicalInfo)) !!}</p>@endif
                </article>
            @endif
        </div>
    @endif

    <p class="reward-confidential"><span class="material-icons" aria-hidden="true">lock</span>Ces informations sont personnelles et confidentielles. Les montants et catégories sont fixés par la Direction Générale et ne peuvent pas être modifiés depuis ton compte.</p>
</section>

<style>
.reward-sheet{max-width:1060px;margin:22px auto 0;padding:clamp(18px,3vw,32px);border:1px solid #d6ae6366;border-radius:24px;background:linear-gradient(180deg,color-mix(in srgb,#d6ae63 9%,var(--app-surface,#fff)),var(--app-surface,#fff) 220px);color:var(--app-text,#283142);box-shadow:0 18px 50px #2a0a0a14;scroll-margin-top:20px}
.reward-sheet.is-arriving{animation:reward-arrive .8s cubic-bezier(.2,.8,.2,1) 3.1s both}
.reward-sheet-head{display:grid;gap:6px;margin-bottom:20px}
.reward-kicker{color:#9b6e2e;font-size:10.5px;font-weight:900;letter-spacing:.14em}
.reward-sheet-head h2{margin:0;font-family:Georgia,'Times New Roman',serif;font-size:clamp(24px,3.4vw,34px);font-weight:700;color:var(--app-text,#283142)}
.reward-head-meta{display:flex;flex-wrap:wrap;gap:8px;margin-top:4px}
.reward-category,.reward-validation{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:999px;font-size:12.5px;font-weight:750}
.reward-category{background:#8c1d1b;color:#fff}
.reward-validation{border:1px solid #e2b86b;color:#8a5d17;background:#fff8e6}
.reward-validation.is-validated{border-color:#9ed3ad;color:#1d6b38;background:#eef9f1}
.reward-category .material-icons,.reward-validation .material-icons{font-size:16px}
.reward-elements{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px;margin:0;padding:0;list-style:none}
.reward-element{position:relative;display:grid;grid-template-columns:46px minmax(0,1fr);gap:12px;align-items:start;padding:16px 16px 46px;border:1px solid var(--app-border,#e3e6ec);border-radius:16px;background:var(--app-surface,#fff)}
.reward-element-icon{display:grid;place-items:center;width:46px;height:46px;border-radius:13px;background:linear-gradient(135deg,#fbe7b0,#d6ae63);color:#5a0e10;font-size:24px!important}
.reward-element.is-envelope .reward-element-icon{background:linear-gradient(135deg,#c63d35,#8c1d1b);color:#fbe7b0}
.reward-element-body{display:grid;gap:3px;min-width:0}
.reward-element-label{color:var(--app-muted,#748097);font-size:11.5px;font-weight:800;letter-spacing:.04em;text-transform:uppercase}
.reward-element-detail{font-size:15px;line-height:1.35;overflow-wrap:anywhere}
.reward-element.is-envelope .reward-element-detail{font-family:Georgia,'Times New Roman',serif;font-size:26px;color:#8c1d1b}
.reward-element-body small{color:var(--app-muted,#748097);font-size:12px;line-height:1.4}
.reward-status{position:absolute;left:74px;bottom:14px;display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:999px;font-size:11.5px;font-weight:850}
.reward-status:before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
.reward-status.is-pending{background:#fff4dc;color:#a3660b}
.reward-status.is-validated{background:#e8f1ff;color:#2457a6}
.reward-status.is-done{background:#e7f6ec;color:#1d7a3e}
.reward-info-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px;margin-top:16px}
.reward-info{padding:16px 18px;border:1px solid var(--app-border,#e3e6ec);border-radius:16px;background:var(--app-surface,#fff)}
.reward-info h3{display:flex;align-items:center;gap:7px;margin:0 0 10px;font-size:14.5px;font-weight:850}
.reward-info h3 .material-icons{color:#9b6e2e;font-size:19px}
.reward-info p{margin:0 0 6px;color:var(--app-muted,#5f6b80);font-size:13px;line-height:1.55}
.reward-info ul{margin:0;padding-left:18px;font-size:13px;line-height:1.7}
.reward-info dl{display:grid;gap:9px;margin:0}
.reward-info dl div{display:grid;gap:1px}
.reward-info dt{color:var(--app-muted,#748097);font-size:11px;font-weight:800;letter-spacing:.04em;text-transform:uppercase}
.reward-info dd{margin:0;font-size:13.5px;font-weight:650}
.reward-info dd em{color:var(--app-muted,#748097);font-style:normal;font-weight:500}
.reward-info.is-note{border-color:#e2b86b;background:#fffaf0}
.reward-personal-note{color:var(--app-text,#283142)!important;font-weight:600}
.reward-empty{display:flex;gap:14px;align-items:flex-start;padding:18px;border:1px dashed #d6ae63;border-radius:16px;background:#fffaf0}
.reward-empty>.material-icons{color:#9b6e2e;font-size:30px}
.reward-empty strong{font-size:15px}
.reward-empty p{margin:4px 0 0;color:var(--app-muted,#5f6b80);font-size:13px;line-height:1.55}
.reward-confidential{display:flex;align-items:flex-start;gap:7px;margin:18px 0 0;color:var(--app-muted,#748097);font-size:12px;line-height:1.5}
.reward-confidential .material-icons{flex:none;font-size:16px;color:#9b6e2e}
@keyframes reward-arrive{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:none}}
@media(max-width:560px){.reward-sheet{border-radius:18px;padding:16px 13px}.reward-elements,.reward-info-grid{grid-template-columns:1fr}.reward-element.is-envelope .reward-element-detail{font-size:23px}}
@media(prefers-reduced-motion:reduce){.reward-sheet.is-arriving{animation:none}}
</style>
