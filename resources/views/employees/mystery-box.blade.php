@extends('layouts.admin')

@section('content')
<main class="mystery-page" data-mystery-box data-release-at="{{ $releaseAt->toIso8601String() }}" data-play-reveal="{{ session('mystery_box_just_opened') ? '1' : '0' }}" data-already-opened="{{ $openedAt ? '1' : '0' }}">
    <a class="mystery-back" href="{{ route('employees.self-service') }}"><span class="material-icons" aria-hidden="true">arrow_back</span>Mon espace personnel</a>
    @if(session('error'))<div class="mystery-flash is-error" role="alert">{{ session('error') }}</div>@endif
    @if(session('info'))<div class="mystery-flash" role="status">{{ session('info') }}</div>@endif

    <section class="mystery-card {{ $openedAt ? 'is-opened' : '' }}" aria-labelledby="mystery-title">
        <div class="mystery-glow" aria-hidden="true"></div>
        <div class="mystery-topline"><span>UNE SURPRISE DE LA DIRECTION</span><span class="mystery-season">ÉDITION {{ $campaignYear }} → 2027</span></div>
        <div class="mystery-intro">
            <span class="mystery-eyebrow">POUR TOI, {{ mb_strtoupper($employee->name) }}</span>
            <h1 id="mystery-title">La boîte<br><em>mystère</em></h1>
            <p>Une attention préparée spécialement pour les équipes TENACE TOGO. Le grand moment arrive à la fin de l’année.</p>
        </div>

        <div class="mystery-stage" aria-live="polite">
            <div class="mystery-year" aria-label="Passage de 2026 à 2027">
                <span class="mystery-year-label">ON SE RETROUVE EN</span>
                <span class="mystery-year-window"><span data-year-current>2027</span><span data-year-next>2027</span></span>
            </div>
            <div class="mystery-box-art" data-mystery-art aria-hidden="true">
                <span class="mystery-box-shadow"></span>
                <span class="mystery-box-ribbon mystery-box-ribbon-v"></span>
                <span class="mystery-box-ribbon mystery-box-ribbon-h"></span>
                <span class="mystery-box-lid"><i></i></span>
                <span class="mystery-box-body"><i></i></span>
                <span class="mystery-box-spark spark-one">✦</span><span class="mystery-box-spark spark-two">✧</span><span class="mystery-box-spark spark-three">✦</span>
            </div>
            <div class="mystery-reveal" data-mystery-reveal @if(!$openedAt && !session('mystery_box_just_opened')) hidden @endif>
                <span class="material-icons" aria-hidden="true">celebration</span>
                <strong>Bonne année 2027, {{ $employee->name }} !</strong>
                <p>Ta boîte est ouverte. La Direction te dévoilera bientôt le contenu de ta surprise.</p>
                <small>Ouverte le {{ $openedAt ? \Carbon\Carbon::parse($openedAt)->timezone('Africa/Lome')->format('d/m/Y à H:i') : '31/12/2026' }}</small>
            </div>
        </div>

        @if(!$openedAt && !$isOpen)
            <div class="mystery-lock-panel" data-countdown>
                <span class="mystery-lock-icon material-icons" aria-hidden="true">lock_clock</span>
                <div><strong>Ouverture le 31 décembre 2026</strong><span>La boîte reste scellée jusque-là. Reviens pour faire tourner l’année et découvrir ta surprise.</span></div>
                <div class="mystery-countdown" aria-label="Temps restant">
                    <div><b data-days>--</b><span>jours</span></div><i>:</i><div><b data-hours>--</b><span>heures</span></div><i>:</i><div><b data-minutes>--</b><span>min</span></div><i>:</i><div><b data-seconds>--</b><span>sec</span></div>
                </div>
            </div>
        @elseif(!$openedAt)
            <div class="mystery-open-panel" data-open-panel>
                <div><strong>Le moment est arrivé.</strong><span>Fais tourner l’année et ouvre ta boîte mystère.</span></div>
                <form method="POST" action="{{ route('employee-mystery-box.open') }}">@csrf<button type="submit" class="mystery-open-button"><span class="material-icons" aria-hidden="true">redeem</span>Ouvrir ma boîte</button></form>
            </div>
        @endif

        <div class="mystery-footnote"><span class="material-icons" aria-hidden="true">auto_awesome</span>Chaque membre de l’équipe ouvre sa boîte une seule fois.</div>
    </section>
</main>

<style>
.mystery-page{max-width:1040px;margin:0 auto;padding:clamp(16px,3vw,34px);color:var(--app-text,#282f3e)}.mystery-back{display:inline-flex;align-items:center;gap:7px;margin-bottom:15px;color:var(--app-muted,#748097);font-size:13px;font-weight:700;text-decoration:none}.mystery-flash{margin:0 auto 12px;padding:12px 15px;border:1px solid var(--app-border,#ddd);background:var(--app-surface,#fff);border-radius:8px}.mystery-flash.is-error{color:#8e1c1b;border-color:#e4b7b5;background:#fff4f2}.mystery-card{position:relative;isolation:isolate;overflow:hidden;min-height:680px;padding:clamp(22px,4vw,48px);border-radius:24px;background:radial-gradient(ellipse at 50% 60%,#fff8e9 0,#fff 45%,#faf3f1 100%);border:1px solid #e8d9d4;box-shadow:0 24px 70px #511b1a14}.mystery-card:before,.mystery-card:after{position:absolute;z-index:-1;content:"";width:340px;height:340px;border:1px solid #8c1d1b10;border-radius:50%;top:40%;left:50%;transform:translate(-50%,-50%)}.mystery-card:after{width:470px;height:470px}.mystery-glow{position:absolute;z-index:-1;top:22%;left:50%;width:min(55vw,500px);aspect-ratio:1;border-radius:50%;background:#ffdf9b44;filter:blur(55px);transform:translateX(-50%)}.mystery-topline{display:flex;justify-content:space-between;gap:12px;color:#8b1d1b;font-size:10px;font-weight:900;letter-spacing:.14em}.mystery-season{color:#a88753}.mystery-intro{max-width:570px;margin:42px auto 8px;text-align:center}.mystery-eyebrow{color:#9a7650;font-size:11px;font-weight:850;letter-spacing:.15em}.mystery-intro h1{margin:10px 0 12px;font-size:clamp(42px,8vw,78px);line-height:.94;letter-spacing:-.055em;font-weight:950}.mystery-intro h1 em{color:#8c1d1b;font-style:normal}.mystery-intro p{max-width:480px;margin:0 auto;color:#737b8a;font-size:15px;line-height:1.6}.mystery-stage{position:relative;display:grid;justify-items:center;min-height:300px;padding-top:15px}.mystery-year{display:flex;align-items:center;gap:13px;color:#8c1d1b}.mystery-year-label{font-size:10px;font-weight:900;letter-spacing:.14em}.mystery-year-window{position:relative;display:block;height:40px;min-width:87px;overflow:hidden;text-align:center;font-size:28px;font-weight:950;line-height:40px}.mystery-year-window span{position:absolute;inset:0;display:block;transition:transform 1.15s cubic-bezier(.2,.8,.2,1),opacity .7s}.mystery-year-window [data-year-next]{transform:translateY(120%);opacity:0}.mystery-card.is-opening .mystery-year-window [data-year-current]{transform:translateY(-120%);opacity:0}.mystery-card.is-opening .mystery-year-window [data-year-next]{transform:translateY(0);opacity:1}.mystery-box-art{position:relative;width:250px;height:220px;margin-top:3px;transform-origin:50% 100%;transition:transform .8s ease}.mystery-box-shadow{position:absolute;left:19px;bottom:9px;width:212px;height:27px;border-radius:50%;background:#3a171322;filter:blur(12px)}.mystery-box-body{position:absolute;left:35px;bottom:25px;width:180px;height:128px;border:1px solid #691411;background:linear-gradient(135deg,#a92d29,#831a18 70%);clip-path:polygon(0 0,100% 0,91% 100%,9% 100%);box-shadow:inset 0 0 20px #510f0f33}.mystery-box-body:before,.mystery-box-body:after{position:absolute;content:"";top:0;bottom:0;width:23px;background:#d4ac67}.mystery-box-body:before{left:78px}.mystery-box-body:after{left:76px;width:27px;background:#f0d28c22}.mystery-box-body i{position:absolute;z-index:1;left:67px;top:-17px;width:46px;height:46px;border:8px solid #dfbf7e;border-radius:50% 50% 10% 50%;transform:rotate(45deg)}.mystery-box-lid{position:absolute;z-index:2;left:27px;top:42px;width:196px;height:43px;border:1px solid #6d1714;border-radius:7px 7px 3px 3px;background:linear-gradient(110deg,#a62b27,#781714);transform-origin:17% 90%;transition:transform .9s cubic-bezier(.2,.8,.2,1)}.mystery-box-lid:before{position:absolute;content:"";inset:0 auto 0 81px;width:31px;background:linear-gradient(90deg,#d9b978,#f0d899,#bb9451)}.mystery-box-lid i{position:absolute;left:78px;top:-19px;width:48px;height:33px;border:8px solid #e0c381;border-radius:50% 50% 50% 0;transform:rotate(20deg)}.mystery-box-ribbon{display:none}.mystery-box-spark{position:absolute;color:#c29a57;font-size:24px;opacity:.5;animation:mystery-twinkle 2.2s ease-in-out infinite}.spark-one{left:9px;top:40px}.spark-two{right:2px;top:83px;animation-delay:.5s}.spark-three{left:28px;bottom:37px;animation-delay:1s}.mystery-card.is-opening .mystery-box-art{animation:mystery-box-arrive .6s ease-in-out 1.2s both}.mystery-card.is-opening .mystery-box-lid,.mystery-card.is-opened .mystery-box-lid{transform:translate(-12px,-74px) rotate(-31deg)}.mystery-card.is-opening .mystery-box-art .mystery-box-spark{animation:mystery-spark-burst 1s ease-out 1.5s both}.mystery-reveal{max-width:540px;margin-top:-4px;padding:16px 24px;text-align:center;border:1px solid #ead9b0;border-radius:14px;background:#fffdf7;box-shadow:0 12px 34px #81552718;opacity:0;transform:translateY(12px);transition:opacity .7s ease,transform .7s ease}.mystery-reveal[hidden]{display:none}.mystery-card.is-opening .mystery-reveal,.mystery-card.is-opened .mystery-reveal{display:grid;justify-items:center;gap:6px;opacity:1;transform:translateY(0);transition-delay:1.8s}.mystery-reveal .material-icons{color:#a78043;font-size:28px}.mystery-reveal strong{font-size:18px}.mystery-reveal p{margin:0;color:#737b8a;font-size:13px;line-height:1.5}.mystery-reveal small{color:#a78043;font-weight:700}.mystery-lock-panel,.mystery-open-panel{display:flex;align-items:center;gap:14px;max-width:760px;margin:0 auto;padding:16px;border:1px solid #e8d9d4;border-radius:13px;background:#fff;box-shadow:0 10px 30px #4d20200b}.mystery-lock-panel>div:first-of-type,.mystery-open-panel>div{display:grid;gap:4px;flex:1}.mystery-lock-panel strong,.mystery-open-panel strong{font-size:14px}.mystery-lock-panel span:not(.material-icons),.mystery-open-panel span:not(.material-icons){color:#737b8a;font-size:12px;line-height:1.45}.mystery-lock-icon{color:#a78043;font-size:25px}.mystery-countdown{display:flex;align-items:center;gap:7px}.mystery-countdown div{display:grid;justify-items:center;min-width:43px}.mystery-countdown b{color:#8c1d1b;font-size:18px;font-variant-numeric:tabular-nums}.mystery-countdown span{color:#8b8490;font-size:9px;text-transform:uppercase;letter-spacing:.06em}.mystery-countdown i{color:#bea875;font-style:normal}.mystery-open-panel{max-width:600px}.mystery-open-button{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:47px;padding:0 20px;border:0;border-radius:8px;background:linear-gradient(115deg,#9e2622,#761715);color:white;font-weight:850;box-shadow:0 8px 18px #8c1d1b35;cursor:pointer;transition:transform .2s,box-shadow .2s}.mystery-open-button:hover{transform:translateY(-2px);box-shadow:0 12px 23px #8c1d1b43}.mystery-footnote{display:flex;justify-content:center;align-items:center;gap:6px;margin-top:19px;color:#928b91;font-size:11px}.mystery-footnote .material-icons{font-size:15px;color:#b5965d}@keyframes mystery-twinkle{50%{opacity:1;transform:scale(1.35) rotate(12deg)}}@keyframes mystery-box-arrive{50%{transform:scale(1.09) rotate(2deg)}100%{transform:scale(1)}}@keyframes mystery-spark-burst{0%{opacity:.4;transform:scale(.7)}55%{opacity:1;transform:translateY(-35px) scale(1.5)}100%{opacity:.65;transform:translateY(-16px) scale(1)}}@media(max-width:680px){.mystery-card{min-height:620px;padding:20px 15px;border-radius:17px}.mystery-topline{font-size:8px;letter-spacing:.1em}.mystery-intro{margin-top:32px}.mystery-stage{min-height:275px}.mystery-lock-panel,.mystery-open-panel{align-items:flex-start;flex-wrap:wrap}.mystery-countdown{width:100%;justify-content:center;padding:7px 0 0}.mystery-open-panel form{width:100%}.mystery-open-button{width:100%}.mystery-lock-panel>div:first-of-type{min-width:calc(100% - 48px)}}@media(prefers-reduced-motion:reduce){.mystery-card *, .mystery-card *:before,.mystery-card *:after{animation-duration:.01ms!important;animation-iteration-count:1!important;scroll-behavior:auto!important;transition-duration:.01ms!important}}
</style>

<style>
.mystery-stage{perspective:1100px}.mystery-stage:before,.mystery-stage:after{position:absolute;z-index:-1;content:"";top:46%;left:50%;width:min(76vw,590px);height:190px;border:1px solid #cba86633;border-radius:50%;transform:translate(-50%,-50%) rotate(-18deg);pointer-events:none;animation:mystery-idle-orbit 24s linear infinite}.mystery-stage:after{width:min(68vw,510px);height:135px;border-style:dashed;transform:translate(-50%,-50%) rotate(24deg);animation-name:mystery-idle-orbit-reverse;animation-duration:31s}.mystery-year{position:relative;z-index:2}.mystery-year-window{perspective:500px}.mystery-year-window span{backface-visibility:hidden;transform-origin:center center}.mystery-year-window [data-year-next]{transform:rotateX(-90deg) translateY(32px);opacity:0}.mystery-card.is-opening .mystery-year-window [data-year-current]{transform:rotateX(90deg) translateY(-32px);opacity:0}.mystery-card.is-opening .mystery-year-window [data-year-next]{transform:rotateX(0) translateY(0);opacity:1}.mystery-box-art{z-index:1;perspective:900px;transform-style:preserve-3d;animation:mystery-idle-float 3.6s ease-in-out infinite}.mystery-card.is-opening .mystery-box-art{animation:mystery-box-spin 2s cubic-bezier(.15,.72,.15,1) .05s both!important}.mystery-card.is-opening .mystery-box-lid{transition-delay:1.42s}.mystery-card.is-opening .mystery-stage:before{animation:mystery-orbit 2.3s ease-out both}.mystery-card.is-opening .mystery-stage:after{animation:mystery-orbit-reverse 2.3s ease-out both}.mystery-card.is-opening .mystery-glow{animation:mystery-flash 1.5s ease-out both}.mystery-card.is-opening:after{z-index:0;width:22px;height:22px;border:0;background:#fff4cf;border-radius:50%;box-shadow:0 0 45px 28px #ffd778cc,0 0 130px 70px #f0bd595e;top:57%;animation:mystery-burst 1.3s ease-out .95s both;pointer-events:none}.mystery-card.is-opened .mystery-box-art{animation:none}.mystery-confetti{position:absolute;z-index:5;top:38%;left:var(--confetti-x);width:8px;height:13px;border-radius:2px;background:var(--confetti-color);opacity:0;pointer-events:none;animation:mystery-confetti-fall var(--confetti-duration) cubic-bezier(.15,.7,.4,1) var(--confetti-delay) both}.mystery-reveal{position:relative;z-index:6}.mystery-card.is-opening .mystery-reveal{transition-delay:1.65s}.mystery-card.is-opened .mystery-reveal{transition-delay:0s}@keyframes mystery-idle-float{0%,100%{transform:translateY(0) rotateZ(-1deg)}50%{transform:translateY(-9px) rotateZ(1deg)}}@keyframes mystery-idle-orbit{to{transform:translate(-50%,-50%) rotate(342deg)}}@keyframes mystery-idle-orbit-reverse{to{transform:translate(-50%,-50%) rotate(-336deg)}}@keyframes mystery-box-spin{0%{transform:translateY(18px) rotateY(0) rotateX(0) scale(.78)}20%{transform:translateY(-24px) rotateY(180deg) rotateX(8deg) scale(1.12)}48%{transform:translateY(-5px) rotateY(420deg) rotateX(-5deg) scale(1.2)}72%{transform:translateY(-24px) rotateY(610deg) rotateX(5deg) scale(1.12)}100%{transform:translateY(0) rotateY(720deg) rotateX(0) scale(1)}}@keyframes mystery-orbit{0%{opacity:0;transform:translate(-50%,-50%) rotate(-18deg) scale(.35)}45%{opacity:1}100%{opacity:0;transform:translate(-50%,-50%) rotate(162deg) scale(1.5)}}@keyframes mystery-orbit-reverse{0%{opacity:0;transform:translate(-50%,-50%) rotate(24deg) scale(.3)}40%{opacity:.85}100%{opacity:0;transform:translate(-50%,-50%) rotate(-156deg) scale(1.6)}}@keyframes mystery-flash{0%{opacity:.6;transform:translateX(-50%) scale(.7)}48%{opacity:1;transform:translateX(-50%) scale(1.25);background:#ffe8a8aa}100%{opacity:.55;transform:translateX(-50%) scale(.94)}}@keyframes mystery-burst{0%{opacity:0;transform:translate(-50%,-50%) scale(.1)}35%{opacity:1;transform:translate(-50%,-50%) scale(1.7)}100%{opacity:0;transform:translate(-50%,-50%) scale(18)}}@keyframes mystery-confetti-fall{0%{opacity:0;transform:translate3d(0,-35px,0) rotate(0) scale(.5)}12%{opacity:1}100%{opacity:.9;transform:translate3d(var(--confetti-drift),430px,0) rotate(var(--confetti-spin)) scale(1)}}@media(prefers-reduced-motion:reduce){.mystery-card.is-opening .mystery-box-art,.mystery-card.is-opening .mystery-stage:before,.mystery-card.is-opening .mystery-stage:after,.mystery-card.is-opening .mystery-glow,.mystery-card.is-opening:after,.mystery-card .mystery-box-art,.mystery-stage:before,.mystery-stage:after,.mystery-confetti{animation:none!important}.mystery-card.is-opening .mystery-box-art{transform:none!important}.mystery-card.is-opening .mystery-year-window [data-year-current]{display:none}.mystery-card.is-opening .mystery-year-window [data-year-next]{position:static;transform:none;opacity:1}}
</style>

<script>
(function(){
    var page=document.querySelector('[data-mystery-box]');
    if(!page)return;
    var release=Date.parse(page.dataset.releaseAt);
    var countdown=page.querySelector('[data-countdown]');
    var paintCountdown=function(){
        if(!countdown)return;
        var seconds=Math.max(0,Math.floor((release-Date.now())/1000));
        var values={days:Math.floor(seconds/86400),hours:Math.floor(seconds%86400/3600),minutes:Math.floor(seconds%3600/60),seconds:seconds%60};
        Object.keys(values).forEach(function(key){var el=countdown.querySelector('[data-'+key+']');if(el)el.textContent=String(values[key]).padStart(2,'0')});
        if(seconds===0){countdown.innerHTML='<span class="material-icons mystery-lock-icon" aria-hidden="true">redeem</span><div><strong>La boîte est prête à être ouverte.</strong><span>Actualise cette page pour lancer la surprise.</span></div><a class="mystery-open-button" href="'+window.location.href+'">Actualiser</a>';window.clearInterval(timer)}
    };
    var timer=window.setInterval(paintCountdown,1000);paintCountdown();
    if(page.dataset.playReveal==='1'){
        var card=page.querySelector('.mystery-card'),reveal=page.querySelector('[data-mystery-reveal]');
        if(card&&reveal){
            reveal.hidden=false;
            var startingYear=card.querySelector('[data-year-current]');
            if(startingYear)startingYear.textContent='2026';
            card.classList.add('is-opening');
            var stage=card.querySelector('.mystery-stage');
            if(stage&&!window.matchMedia('(prefers-reduced-motion: reduce)').matches){
                var colors=['#8c1d1b','#d6ae63','#e9c77d','#c65a4d','#fff0bd'];
                for(var i=0;i<52;i++){
                    var bit=document.createElement('span');
                    bit.className='mystery-confetti';
                    bit.style.setProperty('--confetti-x',Math.random()*100+'%');
                    bit.style.setProperty('--confetti-color',colors[i%colors.length]);
                    bit.style.setProperty('--confetti-delay',(Math.random()*.85)+'s');
                    bit.style.setProperty('--confetti-duration',(1.65+Math.random()*.9)+'s');
                    bit.style.setProperty('--confetti-drift',(Math.random()*180-90)+'px');
                    bit.style.setProperty('--confetti-spin',(Math.random()*900-450)+'deg');
                    stage.appendChild(bit);
                }
            }
            window.setTimeout(function(){var year=card.querySelector('[data-year-current]');if(year)year.textContent='2027'},1050);
            window.setTimeout(function(){card.classList.remove('is-opening');card.classList.add('is-opened')},2200)
        }
    }else if(page.dataset.alreadyOpened==='1'){
        var openedCard=page.querySelector('.mystery-card'),openedReveal=page.querySelector('[data-mystery-reveal]');
        if(openedCard&&openedReveal){openedReveal.hidden=false;openedCard.classList.add('is-opened');var current=openedCard.querySelector('[data-year-current]');if(current)current.textContent='2027'}
    }
})();
</script>
@endsection
