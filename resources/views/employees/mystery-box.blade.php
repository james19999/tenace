@extends('layouts.admin')

@section('content')
<main class="mystery-page" data-mystery-box data-release-at="{{ $releaseAt->toIso8601String() }}" data-play-reveal="{{ session('mystery_box_just_opened') ? '1' : '0' }}" data-already-opened="{{ $openedAt ? '1' : '0' }}">
    <a class="mystery-back" href="{{ route('employees.self-service') }}"><span class="material-icons" aria-hidden="true">arrow_back</span>Mon espace personnel</a>
    @if(session('error'))<div class="mystery-flash is-error" role="alert">{{ session('error') }}</div>@endif
    @if(session('info'))<div class="mystery-flash" role="status">{{ session('info') }}</div>@endif

    <section class="mystery-card {{ $openedAt ? 'is-opened' : '' }}" aria-labelledby="mystery-title">
        <div class="mystery-sky" data-mystery-sky aria-hidden="true"></div>
        <div class="mystery-aurora" aria-hidden="true"></div>

        <div class="mystery-topline">
            <span><span class="material-icons" aria-hidden="true">auto_awesome</span>UNE SURPRISE DE LA DIRECTION</span>
            <span class="mystery-season">ÉDITION {{ $campaignYear }} → {{ $campaignYear + 1 }}</span>
        </div>

        <div class="mystery-intro">
            <span class="mystery-eyebrow">Pour toi, {{ $employee->name }}</span>
            <h1 id="mystery-title">La boîte <em>mystère</em></h1>
            <p>Une attention préparée spécialement pour les équipes TENACE TOGO. Le grand moment arrive avec la nouvelle année.</p>
        </div>

        <div class="mystery-stage" aria-live="polite">
            <div class="mystery-year" aria-label="Passage de {{ $campaignYear }} à {{ $campaignYear + 1 }}">
                <span class="mystery-year-line" aria-hidden="true"></span>
                <span class="mystery-year-window"><span data-year-current>{{ $campaignYear + 1 }}</span><span data-year-next>{{ $campaignYear + 1 }}</span></span>
                <span class="mystery-year-line" aria-hidden="true"></span>
            </div>

            <div class="mystery-box-zone">
                <div class="mystery-rays" aria-hidden="true"></div>
                <div class="mystery-beam" aria-hidden="true"></div>
                <svg class="mystery-gift" viewBox="0 0 260 250" aria-hidden="true">
                    <defs>
                        <linearGradient id="mgBody" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#c63d35"/><stop offset=".55" stop-color="#8e1d1c"/><stop offset="1" stop-color="#5a0e10"/></linearGradient>
                        <linearGradient id="mgSide" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#000" stop-opacity="0"/><stop offset=".82" stop-color="#000" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".32"/></linearGradient>
                        <linearGradient id="mgLid" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#d4473e"/><stop offset="1" stop-color="#8a1b1b"/></linearGradient>
                        <linearGradient id="mgGold" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#a87a35"/><stop offset=".45" stop-color="#fbe5a6"/><stop offset=".6" stop-color="#e8c47a"/><stop offset="1" stop-color="#a87a35"/></linearGradient>
                        <linearGradient id="mgGoldV" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fbe5a6"/><stop offset="1" stop-color="#b88a40"/></linearGradient>
                        <radialGradient id="mgSeam" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#fff3c4"/><stop offset=".5" stop-color="#ffd26e" stop-opacity=".7"/><stop offset="1" stop-color="#ffb93d" stop-opacity="0"/></radialGradient>
                        <pattern id="mgDots" width="16" height="16" patternUnits="userSpaceOnUse"><circle cx="8" cy="8" r="1.3" fill="#f7dc9a" fill-opacity=".22"/></pattern>
                    </defs>
                    <ellipse class="mg-shadow" cx="130" cy="236" rx="92" ry="10" fill="#000" fill-opacity=".45"/>
                    <g class="mg-body">
                        <rect x="48" y="122" width="164" height="110" rx="5" fill="url(#mgBody)"/>
                        <rect x="48" y="122" width="164" height="110" rx="5" fill="url(#mgDots)"/>
                        <rect x="48" y="122" width="164" height="110" rx="5" fill="url(#mgSide)"/>
                        <rect x="118" y="122" width="24" height="110" fill="url(#mgGold)"/>
                        <rect x="48" y="122" width="164" height="7" fill="#000" fill-opacity=".22"/>
                        <text x="80" y="200" class="mg-mark">?</text>
                        <text x="180" y="200" class="mg-mark">?</text>
                    </g>
                    <ellipse class="mg-seam" cx="130" cy="122" rx="92" ry="9" fill="url(#mgSeam)"/>
                    <g class="mg-lid">
                        <rect x="38" y="90" width="184" height="36" rx="6" fill="url(#mgLid)"/>
                        <rect x="38" y="90" width="184" height="36" rx="6" fill="url(#mgSide)"/>
                        <rect x="38" y="90" width="184" height="5" rx="3" fill="#fff" fill-opacity=".14"/>
                        <rect x="116" y="90" width="28" height="36" fill="url(#mgGold)"/>
                        <path d="M130 90C112 58 78 52 74 70c-3 15 30 22 56 20z" fill="url(#mgGoldV)" stroke="#9b6e2e" stroke-width="1.2"/>
                        <path d="M130 90c18-32 52-38 56-20 3 15-30 22-56 20z" fill="url(#mgGoldV)" stroke="#9b6e2e" stroke-width="1.2"/>
                        <path d="M98 72c10 2 22 9 30 16M162 72c-10 2-22 9-30 16" stroke="#9b6e2e" stroke-opacity=".5" stroke-width="2" fill="none"/>
                        <path d="M124 92l-16 30 9-3 5 9 8-32zM136 92l16 30-9-3-5 9-8-32z" fill="url(#mgGoldV)" stroke="#9b6e2e" stroke-width="1"/>
                        <ellipse cx="130" cy="89" rx="11" ry="9" fill="url(#mgGold)" stroke="#9b6e2e" stroke-width="1.2"/>
                    </g>
                </svg>
                <span class="mystery-spark s1">✦</span><span class="mystery-spark s2">✧</span><span class="mystery-spark s3">✦</span><span class="mystery-spark s4">✧</span><span class="mystery-spark s5">✦</span>
            </div>

            <div class="mystery-reveal" data-mystery-reveal @if(!$openedAt && !session('mystery_box_just_opened')) hidden @endif>
                <span class="mystery-reveal-icon material-icons" aria-hidden="true">celebration</span>
                <strong>Bonne année {{ $campaignYear + 1 }}, {{ $employee->name }} !</strong>
                @if($reward)
                    <p>Ta boîte est ouverte : découvre ci-dessous la récompense que la Direction Générale t’a attribuée.</p>
                    <a class="mystery-reveal-link" href="#ma-recompense">Voir ma récompense <span class="material-icons" aria-hidden="true">south</span></a>
                @else
                    <p>Ta boîte est ouverte. La Direction Générale finalise ta récompense : elle apparaîtra ici dès qu’elle sera enregistrée.</p>
                @endif
                <small>Ouverte le {{ $openedAt ? \Carbon\Carbon::parse($openedAt)->timezone('Africa/Lome')->format('d/m/Y à H:i') : '31/12/'.$campaignYear }}</small>
            </div>
        </div>

        @if(!$openedAt && !$isOpen)
            <div class="mystery-panel" data-countdown>
                <div class="mystery-panel-head"><span class="material-icons" aria-hidden="true">lock_clock</span><div><strong>Ouverture le {{ $releaseAt->translatedFormat('j F Y') }}{{ $releaseAt->format('H:i') !== '00:00' ? ' à '.$releaseAt->format('H:i') : '' }}</strong><span>La boîte reste scellée jusque-là. Reviens faire tourner l’année et découvrir ta surprise.</span></div></div>
                <div class="mystery-countdown" aria-label="Temps restant">
                    <div><b data-days>--</b><span>jours</span></div>
                    <div><b data-hours>--</b><span>heures</span></div>
                    <div><b data-minutes>--</b><span>minutes</span></div>
                    <div><b data-seconds>--</b><span>secondes</span></div>
                </div>
            </div>
        @elseif(!$openedAt)
            <div class="mystery-panel is-ready" data-open-panel>
                <div class="mystery-panel-head"><span class="material-icons" aria-hidden="true">redeem</span><div><strong>Le moment est arrivé.</strong><span>Ouvre ta boîte mystère et découvre ta récompense de fin d’année.</span></div></div>
                <form method="POST" action="{{ route('employee-mystery-box.open') }}">@csrf<button type="submit" class="mystery-open-button"><span class="material-icons" aria-hidden="true">redeem</span>Découvrir ma récompense</button></form>
            </div>
        @endif

        <div class="mystery-footnote"><span class="material-icons" aria-hidden="true">auto_awesome</span>Chaque membre de l’équipe ouvre sa boîte une seule fois.</div>
    </section>

    @if($openedAt)
        @include('employees.partials.year-end-reward-sheet')
    @endif
</main>

<style>
.mystery-page{--mg-gold:#e7c57f;--mg-gold-soft:#f7dc9a;--mg-wine:#8c1d1b;max-width:1060px;margin:0 auto;padding:clamp(14px,3vw,32px)}
.mystery-back{display:inline-flex;align-items:center;gap:7px;margin-bottom:14px;color:var(--app-muted,#748097);font-size:13px;font-weight:700;text-decoration:none}
.mystery-back .material-icons{font-size:18px}
.mystery-flash{margin:0 auto 12px;padding:12px 15px;border:1px solid var(--app-border,#ddd);background:var(--app-surface,#fff);border-radius:10px}
.mystery-flash.is-error{color:#8e1c1b;border-color:#e4b7b5;background:#fff4f2}

.mystery-card{position:relative;isolation:isolate;overflow:hidden;min-height:720px;padding:clamp(20px,4vw,46px);border-radius:28px;color:#fff;background:radial-gradient(ellipse 80% 60% at 50% 42%,#5c1a17 0,#2b0b0c 48%,#12060a 100%);border:1px solid #d6ae6340;box-shadow:0 30px 80px #2a0a0a55,inset 0 1px 0 #ffffff14}
.mystery-sky{position:absolute;z-index:-2;inset:0;pointer-events:none}
.mystery-star{position:absolute;width:var(--s);height:var(--s);border-radius:50%;background:var(--c);box-shadow:0 0 6px var(--c);opacity:.25;animation:mystery-star var(--d) ease-in-out var(--delay) infinite}
.mystery-aurora{position:absolute;z-index:-1;inset:-20%;background:radial-gradient(ellipse 40% 25% at 25% 20%,#d6ae6318,transparent 70%),radial-gradient(ellipse 35% 25% at 80% 75%,#c63d3522,transparent 70%);animation:mystery-aurora 18s ease-in-out infinite alternate;pointer-events:none}

.mystery-topline{display:flex;justify-content:space-between;align-items:center;gap:12px;font-size:10px;font-weight:900;letter-spacing:.16em}
.mystery-topline>span:first-child{display:inline-flex;align-items:center;gap:6px;color:var(--mg-gold)}
.mystery-topline .material-icons{font-size:14px}
.mystery-season{padding:6px 11px;border:1px solid #d6ae6355;border-radius:999px;color:var(--mg-gold-soft);background:#ffffff08}

.mystery-intro{max-width:600px;margin:34px auto 0;text-align:center}
.mystery-eyebrow{display:inline-block;color:#f3e3d0b3;font-size:13px;font-weight:600;letter-spacing:.04em}
.mystery-intro h1{margin:8px 0 12px;color:#fff;font-family:Georgia,'Times New Roman',serif;font-size:clamp(44px,8.5vw,84px);font-weight:700;line-height:.98;letter-spacing:-.03em}
.mystery-intro h1 em{font-style:italic;background:linear-gradient(100deg,#c99a4c 0,#fbe7b0 30%,#e2b968 50%,#fff3cf 65%,#c99a4c 100%);background-size:220% 100%;-webkit-background-clip:text;background-clip:text;color:transparent;animation:mystery-gold-shine 6s linear infinite;padding-right:.08em}
.mystery-intro p{max-width:470px;margin:0 auto;color:#f3e6e2a6;font-size:15px;line-height:1.6}

.mystery-stage{position:relative;display:grid;justify-items:center;padding-top:22px}
.mystery-year{position:relative;z-index:3;display:flex;align-items:center;gap:14px}
.mystery-year-line{width:56px;height:1px;background:linear-gradient(90deg,transparent,#d6ae63)}
.mystery-year-line:last-child{transform:scaleX(-1)}
.mystery-year-window{position:relative;display:block;height:44px;min-width:100px;overflow:hidden;perspective:500px;text-align:center;font-family:Georgia,'Times New Roman',serif;font-size:34px;font-weight:700;line-height:44px;color:var(--mg-gold-soft);text-shadow:0 0 18px #f7dc9a66}
.mystery-year-window span{position:absolute;inset:0;display:block;backface-visibility:hidden;transition:transform 1.1s cubic-bezier(.2,.8,.2,1),opacity .7s}
.mystery-year-window [data-year-next]{transform:rotateX(-90deg) translateY(32px);opacity:0}
.mystery-card.is-opening .mystery-year-window [data-year-current]{transform:rotateX(90deg) translateY(-32px);opacity:0}
.mystery-card.is-opening .mystery-year-window [data-year-next]{transform:none;opacity:1}

.mystery-box-zone{position:relative;display:grid;place-items:center;width:min(100%,420px);height:310px;margin-top:-4px}
.mystery-rays{position:absolute;z-index:-1;top:50%;left:50%;width:520px;height:520px;border-radius:50%;background:repeating-conic-gradient(from 0deg,#f7dc9a1c 0 6deg,transparent 6deg 18deg);-webkit-mask:radial-gradient(circle,#000 0,#0000 62%);mask:radial-gradient(circle,#000 0,#0000 62%);transform:translate(-50%,-50%);animation:mystery-rays 40s linear infinite}
.mystery-rays:after{position:absolute;content:"";inset:30%;border-radius:50%;background:radial-gradient(circle,#ffd77a40,transparent 70%);filter:blur(10px)}
.mystery-beam{position:absolute;z-index:0;left:50%;bottom:118px;width:190px;height:330px;background:linear-gradient(0deg,#fff3c4ee,#ffd26e66 40%,transparent);clip-path:polygon(35% 100%,65% 100%,100% 0,0 0);filter:blur(4px);opacity:0;transform:translateX(-50%) scaleY(.2);transform-origin:50% 100%;transition:opacity .8s ease,transform 1s cubic-bezier(.2,.8,.2,1);pointer-events:none}
.mystery-gift{position:relative;z-index:1;width:260px;height:250px;overflow:visible;filter:drop-shadow(0 18px 30px #00000066);animation:mystery-float 3.8s ease-in-out infinite}
.mystery-gift .mg-mark{fill:#f7dc9a;fill-opacity:.16;font-family:Georgia,serif;font-size:44px;font-weight:700;text-anchor:middle}
.mystery-gift .mg-seam{opacity:.55;animation:mystery-seam 2.4s ease-in-out infinite}
.mystery-gift .mg-lid{transform-box:fill-box;transform-origin:10% 100%;transition:transform 1s cubic-bezier(.3,1.4,.4,1)}
.mystery-spark{position:absolute;z-index:2;color:var(--mg-gold-soft);text-shadow:0 0 10px #f7dc9a;opacity:.5;animation:mystery-twinkle 2.4s ease-in-out infinite;pointer-events:none}
.mystery-spark.s1{left:10%;top:28%;font-size:22px}.mystery-spark.s2{right:9%;top:20%;font-size:18px;animation-delay:.6s}.mystery-spark.s3{right:14%;bottom:24%;font-size:16px;animation-delay:1.1s}.mystery-spark.s4{left:16%;bottom:20%;font-size:14px;animation-delay:1.6s}.mystery-spark.s5{left:50%;top:4%;font-size:12px;animation-delay:.3s}

.mystery-card.is-opening .mystery-gift{animation:mystery-shake 1.3s ease-in-out both}
.mystery-card.is-opening .mg-lid,.mystery-card.is-opened .mg-lid{transform:translate(-78px,-18px) rotate(-32deg)}
.mystery-card.is-opening .mg-lid{transition-delay:1.25s}
.mystery-card.is-opening .mg-seam,.mystery-card.is-opened .mg-seam{opacity:1;animation:none}
.mystery-card.is-opening .mystery-beam,.mystery-card.is-opened .mystery-beam{opacity:.9;transform:translateX(-50%) scaleY(1)}
.mystery-card.is-opening .mystery-beam{transition-delay:1.35s}
.mystery-card.is-opened .mystery-gift{animation:none}
.mystery-card.is-opening:after{position:absolute;z-index:4;content:"";top:52%;left:50%;width:24px;height:24px;border-radius:50%;background:#fff6d6;box-shadow:0 0 50px 30px #ffd778cc,0 0 140px 80px #f0bd5966;animation:mystery-burst 1.4s ease-out 1.3s both;pointer-events:none}

.mystery-confetti{position:absolute;z-index:5;top:38%;left:var(--x);width:var(--w);height:calc(var(--w) * 1.6);border-radius:2px;background:var(--c);opacity:0;pointer-events:none;animation:mystery-confetti var(--dur) cubic-bezier(.15,.7,.4,1) var(--delay) both}

.mystery-reveal{position:relative;z-index:6;display:grid;justify-items:center;gap:7px;max-width:560px;margin-top:4px;padding:20px 26px;text-align:center;border:1px solid #d6ae6366;border-radius:18px;background:linear-gradient(160deg,#ffffff14,#ffffff06);backdrop-filter:blur(10px);box-shadow:0 18px 40px #00000040;opacity:0;transform:translateY(14px);transition:opacity .8s ease,transform .8s ease}
.mystery-reveal[hidden]{display:none}
.mystery-card.is-opening .mystery-reveal{opacity:1;transform:none;transition-delay:2s}
.mystery-card.is-opened .mystery-reveal{opacity:1;transform:none}
.mystery-reveal-icon{color:var(--mg-gold-soft);font-size:32px!important}
.mystery-reveal strong{font-family:Georgia,'Times New Roman',serif;font-size:22px}
.mystery-reveal p{margin:0;color:#f3e6e2b3;font-size:14px;line-height:1.55}
.mystery-reveal small{color:var(--mg-gold);font-weight:700}
.mystery-reveal-link{display:inline-flex;align-items:center;gap:6px;margin-top:6px;padding:9px 18px;border-radius:999px;background:linear-gradient(115deg,#c99a4c,#fbe7b0 50%,#c99a4c);color:#3a0d0c;font-weight:850;font-size:13.5px;text-decoration:none}.mystery-reveal-link:hover{color:#3a0d0c;filter:brightness(1.05)}.mystery-reveal-link .material-icons{font-size:18px}

.mystery-panel{position:relative;z-index:3;display:flex;align-items:center;gap:18px;max-width:820px;margin:22px auto 0;padding:18px 20px;border:1px solid #d6ae6340;border-radius:18px;background:linear-gradient(160deg,#ffffff10,#ffffff05);backdrop-filter:blur(8px)}
.mystery-panel-head{display:flex;align-items:center;gap:13px;flex:1;min-width:0}
.mystery-panel-head>.material-icons{flex:0 0 44px;width:44px;height:44px;display:grid;place-items:center;border-radius:50%;background:#d6ae6322;color:var(--mg-gold-soft);font-size:22px}
.mystery-panel-head>div{display:grid;gap:3px}
.mystery-panel-head strong{font-size:15px}
.mystery-panel-head span:not(.material-icons){color:#f3e6e2a6;font-size:12.5px;line-height:1.45}
.mystery-countdown{display:flex;gap:8px}
.mystery-countdown div{display:grid;justify-items:center;gap:2px;min-width:64px;padding:10px 6px 8px;border:1px solid #d6ae6340;border-radius:12px;background:linear-gradient(180deg,#ffffff12,#0000001a)}
.mystery-countdown b{font-family:Georgia,'Times New Roman',serif;font-size:26px;line-height:1;color:var(--mg-gold-soft);font-variant-numeric:tabular-nums;text-shadow:0 0 14px #f7dc9a55}
.mystery-countdown span{color:#f3e6e28c;font-size:9px;font-weight:700;letter-spacing:.09em;text-transform:uppercase}
.mystery-panel.is-ready{max-width:640px;border-color:#f7dc9a80;box-shadow:0 0 0 1px #f7dc9a22,0 0 40px #f7dc9a22}
.mystery-open-button{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:50px;padding:0 24px;border:0;border-radius:999px;background:linear-gradient(115deg,#c99a4c,#fbe7b0 50%,#c99a4c);background-size:200% 100%;color:#3a0d0c;font-weight:900;font-size:15px;text-decoration:none;box-shadow:0 10px 26px #d6ae6355;cursor:pointer;animation:mystery-pulse 2.2s ease-in-out infinite;transition:transform .2s,background-position .5s}
.mystery-open-button:hover{transform:translateY(-2px) scale(1.02);background-position:100% 0;color:#3a0d0c}

.mystery-footnote{position:relative;z-index:3;display:flex;justify-content:center;align-items:center;gap:6px;margin-top:20px;color:#f3e6e270;font-size:11.5px}
.mystery-footnote .material-icons{font-size:15px;color:var(--mg-gold)}

@keyframes mystery-star{50%{opacity:1;transform:scale(1.4)}}
@keyframes mystery-aurora{to{transform:translate(6%,-4%) rotate(8deg)}}
@keyframes mystery-gold-shine{to{background-position:-220% 0}}
@keyframes mystery-rays{to{transform:translate(-50%,-50%) rotate(360deg)}}
@keyframes mystery-float{0%,100%{transform:translateY(0) rotate(-1.2deg)}50%{transform:translateY(-12px) rotate(1.2deg)}}
@keyframes mystery-seam{50%{opacity:.95}}
@keyframes mystery-twinkle{50%{opacity:1;transform:scale(1.4) rotate(15deg)}}
@keyframes mystery-shake{0%{transform:translateY(0)}10%{transform:translateY(-6px) rotate(-4deg)}20%{transform:translateY(0) rotate(4deg)}30%{transform:translateY(-8px) rotate(-5deg)}40%{transform:translateY(0) rotate(5deg)}52%{transform:translateY(-10px) rotate(-6deg) scale(1.04)}64%{transform:translateY(0) rotate(6deg) scale(1.06)}78%{transform:translateY(-18px) scale(1.1)}100%{transform:translateY(0) scale(1)}}
@keyframes mystery-burst{0%{opacity:0;transform:translate(-50%,-50%) scale(.1)}30%{opacity:1;transform:translate(-50%,-50%) scale(1.8)}100%{opacity:0;transform:translate(-50%,-50%) scale(20)}}
@keyframes mystery-confetti{0%{opacity:0;transform:translate3d(0,-20px,0) rotate(0) scale(.5)}10%{opacity:1}100%{opacity:.9;transform:translate3d(var(--drift),460px,0) rotate(var(--spin)) scale(1)}}
@keyframes mystery-pulse{0%,100%{box-shadow:0 10px 26px #d6ae6355,0 0 0 0 #f7dc9a66}50%{box-shadow:0 10px 26px #d6ae6355,0 0 0 12px #f7dc9a00}}

@media(max-width:720px){
    .mystery-card{min-height:640px;padding:20px 15px;border-radius:20px}
    .mystery-topline{font-size:8.5px;letter-spacing:.1em}
    .mystery-topline>span:first-child .material-icons{display:none}
    .mystery-intro{margin-top:26px}
    .mystery-box-zone{height:270px}
    .mystery-gift{width:220px;height:212px}
    .mystery-rays{width:400px;height:400px}
    .mystery-beam{bottom:100px}
    .mystery-panel{flex-direction:column;align-items:stretch}
    .mystery-countdown{justify-content:center}
    .mystery-countdown div{flex:1;min-width:0}
    .mystery-countdown b{font-size:22px}
    .mystery-countdown span{font-size:8px;letter-spacing:.03em}
    .mystery-countdown{gap:6px}
    .mystery-panel form,.mystery-open-button{width:100%}
}
@media(prefers-reduced-motion:reduce){.mystery-card *,.mystery-card *:before,.mystery-card *:after,.mystery-card:after{animation:none!important;transition-duration:.01ms!important}.mystery-confetti{display:none}}
</style>

<script>
(function(){
    var page=document.querySelector('[data-mystery-box]');
    if(!page)return;
    var card=page.querySelector('.mystery-card');
    var calm=window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var sky=page.querySelector('[data-mystery-sky]');
    if(sky){
        var starColors=['#ffffff','#f7dc9a','#fbe7b0'];
        for(var s=0;s<70;s++){
            var star=document.createElement('span');
            star.className='mystery-star';
            star.style.left=Math.random()*100+'%';
            star.style.top=Math.random()*100+'%';
            star.style.setProperty('--s',(Math.random()*2+1).toFixed(1)+'px');
            star.style.setProperty('--c',starColors[s%starColors.length]);
            star.style.setProperty('--d',(2+Math.random()*4).toFixed(2)+'s');
            star.style.setProperty('--delay',(Math.random()*4).toFixed(2)+'s');
            sky.appendChild(star);
        }
    }

    var release=Date.parse(page.dataset.releaseAt);
    var countdown=page.querySelector('[data-countdown]');
    var timer;
    var paintCountdown=function(){
        if(!countdown)return;
        var seconds=Math.max(0,Math.floor((release-Date.now())/1000));
        var values={days:Math.floor(seconds/86400),hours:Math.floor(seconds%86400/3600),minutes:Math.floor(seconds%3600/60),seconds:seconds%60};
        Object.keys(values).forEach(function(key){var el=countdown.querySelector('[data-'+key+']');if(el)el.textContent=String(values[key]).padStart(2,'0')});
        if(seconds===0){
            countdown.classList.add('is-ready');
            countdown.innerHTML='<div class="mystery-panel-head"><span class="material-icons" aria-hidden="true">redeem</span><div><strong>La boîte est prête à être ouverte.</strong><span>Actualise la page pour lancer la surprise.</span></div></div><a class="mystery-open-button" href="'+window.location.href+'">Actualiser</a>';
            window.clearInterval(timer);
        }
    };
    timer=window.setInterval(paintCountdown,1000);paintCountdown();

    var currentYear=card&&card.querySelector('[data-year-current]');
    if(page.dataset.playReveal==='1'&&card){
        var reveal=page.querySelector('[data-mystery-reveal]');
        if(reveal)reveal.hidden=false;
        if(currentYear)currentYear.textContent=String(Number(currentYear.textContent)-1);
        card.classList.add('is-opening');
        var zone=card.querySelector('.mystery-stage');
        if(zone&&!calm){
            var colors=['#c63d35','#d6ae63','#f7dc9a','#fff3cf','#8c1d1b','#ffffff'];
            for(var i=0;i<90;i++){
                var bit=document.createElement('span');
                bit.className='mystery-confetti';
                bit.style.setProperty('--x',Math.random()*100+'%');
                bit.style.setProperty('--w',(5+Math.random()*5).toFixed(1)+'px');
                bit.style.setProperty('--c',colors[i%colors.length]);
                bit.style.setProperty('--delay',(1.3+Math.random()*.9).toFixed(2)+'s');
                bit.style.setProperty('--dur',(1.8+Math.random()*1.2).toFixed(2)+'s');
                bit.style.setProperty('--drift',(Math.random()*220-110).toFixed(0)+'px');
                bit.style.setProperty('--spin',(Math.random()*1000-500).toFixed(0)+'deg');
                zone.appendChild(bit);
            }
        }
        window.setTimeout(function(){if(currentYear)currentYear.textContent=String(Number(currentYear.textContent)+1)},1200);
        window.setTimeout(function(){card.classList.remove('is-opening');card.classList.add('is-opened')},3200);
    }else if(page.dataset.alreadyOpened==='1'&&card){
        var openedReveal=page.querySelector('[data-mystery-reveal]');
        if(openedReveal)openedReveal.hidden=false;
        card.classList.add('is-opened');
    }
})();
</script>
@endsection
