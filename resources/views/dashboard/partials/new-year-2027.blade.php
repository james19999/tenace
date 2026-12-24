{{-- Vœux 2027 : visible sur tous les tableaux de bord, disparaît d’elle-même le 30/01/2027. --}}
@php
    $newYearEndsAt = \Carbon\CarbonImmutable::create(2027, 1, 30, 0, 0, 0, 'Africa/Lome');
    $showNewYear = \Carbon\CarbonImmutable::now('Africa/Lome')->lessThan($newYearEndsAt);
    $isPartner = ($audience ?? 'team') === 'partner';
    $firstName = auth()->check() ? (string) \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') : '';
    // [colour, left %, delay s, duration s, scale]
    $balloons = [
        ['#e0453a', 3, 0, 12, .8], ['#2f7de1', 11, 3.1, 14, .65], ['#f08a24', 20, 1.2, 11, .75], ['#7b4cc2', 29, 5.2, 13, .7],
        ['#1f9d6a', 38, 2.2, 12.5, .8], ['#e0453a', 47, 6.1, 14, .7], ['#d6ae63', 56, .6, 11.5, .85], ['#2f7de1', 64, 4.3, 13.5, .7],
        ['#f2559b', 72, 1.8, 12, .8], ['#f08a24', 81, 5.6, 14, .7], ['#7b4cc2', 89, 2.9, 12.5, .75], ['#1f9d6a', 96, .3, 13, .65],
    ];
    $bulbColours = ['#ffd36b', '#ff6b5e', '#7fd3ff', '#9dff8a', '#ff9be1'];
    $wishes = $isPartner
        ? [['handshake', 'Confiance'], ['trending_up', 'Croissance'], ['savings', 'Prospérité'], ['diversity_3', 'Partenariat']]
        : [['favorite', 'Santé'], ['emoji_events', 'Réussite'], ['savings', 'Prospérité'], ['diversity_3', 'Unité']];
@endphp
@if($showNewYear)
<section class="ny27" id="ny27" aria-label="Vœux pour la nouvelle année 2027">
    <canvas class="ny27-fireworks" aria-hidden="true"></canvas>
    <div class="ny27-stars" aria-hidden="true">
        @for($i = 0; $i < 46; $i++)
            <i style="--x:{{ ($i * 53) % 100 }}%;--y:{{ ($i * 29) % 92 }}%;--d:-{{ ($i * .37) % 4 }}s;--s:{{ 1 + ($i % 3) }}px"></i>
        @endfor
    </div>

    {{-- Guirlande lumineuse --}}
    <svg class="ny27-garland" viewBox="0 0 1000 46" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 6 Q62.5 40 125 6 T250 6 T375 6 T500 6 T625 6 T750 6 T875 6 T1000 6" fill="none" stroke="#1a0405" stroke-width="2.2"/>
    </svg>
    <div class="ny27-bulbs" aria-hidden="true">
        @for($i = 0; $i <= 32; $i++)
            @php $t = $i / 32; $wave = sin(fmod($t * 8, 1) * M_PI); @endphp
            <span style="--x:{{ round($t * 100, 2) }}%;--y:{{ round(4 + $wave * 17) }}px;--c:{{ $bulbColours[$i % 5] }};--d:-{{ ($i * .23) % 1.6 }}s"></span>
        @endfor
    </div>

    {{-- Ballons de couleur qui montent et confettis --}}
    <div class="ny27-sky" aria-hidden="true">
        @foreach($balloons as [$color, $left, $delay, $duration, $scale])
            <span class="ny27-balloon" style="--c:{{ $color }};--x:{{ $left }}%;--d:-{{ $delay }}s;--t:{{ $duration }}s;--s:{{ $scale }}">
                <svg viewBox="0 0 60 110" width="60" height="110"><path d="M30 4C14 4 4 17 4 32c0 18 15 33 26 38 11-5 26-20 26-38C56 17 46 4 30 4z" fill="var(--c)"/><path d="M26 70l4 6 4-6z" fill="var(--c)"/><ellipse cx="20" cy="22" rx="6" ry="10" fill="#fff" opacity=".38" transform="rotate(-20 20 22)"/><path d="M30 76c-6 10 6 16 0 26" stroke="#e8d9c0" stroke-width="1.2" fill="none" opacity=".7"/></svg>
            </span>
        @endforeach
        @for($i = 0; $i < 34; $i++)
            <i class="ny27-confetti {{ $i % 3 === 0 ? 'is-round' : ($i % 3 === 1 ? 'is-strip' : '') }}" style="--x:{{ ($i * 31) % 100 }}%;--d:-{{ ($i * .53) % 7 }}s;--t:{{ 5 + ($i % 4) }}s;--h:{{ [42, 4, 210, 330, 140, 48, 280][$i % 7] }}"></i>
        @endfor
    </div>

    <div class="ny27-layout">
        <div class="ny27-content">
            <span class="ny27-kicker"><span class="material-icons" aria-hidden="true">auto_awesome</span>{{ $isPartner ? 'TENACE · NOS MEILLEURS VŒUX' : 'TENACE · VŒUX DE LA DIRECTION' }}</span>
            <p class="ny27-script">Bonne et heureuse année</p>
            <h2>Joyeuse année <span class="ny27-nowrap"><b>2027</b>&nbsp;!</span></h2>
            @if($isPartner)
                <p class="ny27-message">Merci pour votre confiance et votre fidélité en 2026. Toute l’équipe TENACE vous souhaite santé, prospérité et une excellente année 2027 à nos côtés !</p>
            @else
                <p class="ny27-message">Merci{{ $firstName !== '' ? ', '.$firstName : '' }}, pour tout ce que tu as accompli en 2026. Que 2027 t’apporte santé, joie et de très belles ventes. Ensemble, on va encore plus loin !</p>
            @endif
            <ul class="ny27-wishes">
                @foreach($wishes as $index => [$icon, $wish])
                    <li style="--d:{{ .3 + $index * .15 }}s"><span class="material-icons" aria-hidden="true">{{ $icon }}</span>{{ $wish }}</li>
                @endforeach
            </ul>
        </div>

        {{-- Ballons dorés 2 0 2 7 --}}
        <div class="ny27-numbers" aria-hidden="true">
            @foreach(str_split('2027') as $index => $digit)
                <span class="ny27-digit" style="--d:-{{ $index * .55 }}s;--r:{{ [-8, 4, -3, 9][$index] }}deg">
                    <svg viewBox="0 0 120 210" width="120" height="210">
                        <defs>
                            <linearGradient id="ny27-gold-{{ $index }}" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0" stop-color="#fff6d6"/><stop offset=".28" stop-color="#f3c969"/><stop offset=".55" stop-color="#b98222"/><stop offset=".78" stop-color="#f7d888"/><stop offset="1" stop-color="#8f5d12"/>
                            </linearGradient>
                        </defs>
                        <text x="60" y="140" text-anchor="middle" style="font:900 160px Georgia,'Times New Roman',serif;letter-spacing:0" fill="url(#ny27-gold-{{ $index }})" stroke="#7a4d0c" stroke-width="3.5" paint-order="stroke">{{ $digit }}</text>
                        <ellipse cx="38" cy="52" rx="7" ry="16" fill="#fffbe8" opacity=".55" transform="rotate(-18 38 52)"/>
                        <path d="M60 156c-8 14 8 24 0 52" stroke="#f3e3c0" stroke-width="1.5" fill="none"/>
                    </svg>
                </span>
            @endforeach
            <span class="ny27-sparkle" style="--x:4%;--y:10%;--d:0s"></span>
            <span class="ny27-sparkle" style="--x:90%;--y:4%;--d:.7s"></span>
            <span class="ny27-sparkle" style="--x:48%;--y:-6%;--d:1.3s"></span>
            <span class="ny27-sparkle" style="--x:96%;--y:56%;--d:1.9s"></span>
        </div>
    </div>

    {{-- Serpentins --}}
    <svg class="ny27-streamers" viewBox="0 0 1000 60" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 40 C60 10 90 60 150 30 S260 10 320 40" stroke="#d6ae63" stroke-width="3" fill="none" stroke-linecap="round"/>
        <path d="M680 30 C740 60 780 5 840 35 S940 55 1000 20" stroke="#e0453a" stroke-width="3" fill="none" stroke-linecap="round"/>
        <path d="M380 50 C430 30 470 60 520 40 S600 25 640 48" stroke="#7fd3ff" stroke-width="2.4" fill="none" stroke-linecap="round" opacity=".7"/>
    </svg>
</section>
<style>
.ny27{position:relative;overflow:hidden;margin:0 0 22px;padding:48px clamp(18px,4vw,48px) 36px;min-height:310px;border-radius:24px;background:radial-gradient(ellipse at 20% 0%,#9d2a2799,transparent 55%),radial-gradient(ellipse at 90% 100%,#d6ae6340,transparent 50%),radial-gradient(circle at 70% 30%,#3b1d5a66,transparent 45%),linear-gradient(160deg,#16040a 0%,#3b0a0b 38%,#6e1514 70%,#2a0608 100%);color:#fff;box-shadow:0 22px 50px #2a060840,inset 0 0 0 1px #d6ae6333;isolation:isolate}
.ny27:after{content:"";position:absolute;inset:0;z-index:-1;background:linear-gradient(115deg,transparent 35%,#ffffff10 50%,transparent 65%);background-size:250% 100%;animation:ny27-sheen 7s ease-in-out infinite;pointer-events:none}
.ny27-fireworks{position:absolute;inset:0;width:100%;height:100%;z-index:-3;pointer-events:none}
.ny27-stars{position:absolute;inset:0;z-index:-4;pointer-events:none}
.ny27-stars i{position:absolute;left:var(--x);top:var(--y);width:var(--s);height:var(--s);border-radius:50%;background:#fff;box-shadow:0 0 6px #fff;animation:ny27-twinkle 3.4s ease-in-out var(--d) infinite}
.ny27-garland{position:absolute;left:0;right:0;top:0;width:100%;height:46px;z-index:2;pointer-events:none}
.ny27-bulbs{position:absolute;left:0;right:0;top:0;height:46px;z-index:2;pointer-events:none}
.ny27-bulbs span{position:absolute;left:var(--x);top:var(--y);width:9px;height:13px;margin-left:-4.5px;border-radius:50% 50% 45% 45%;background:var(--c);box-shadow:0 0 10px 2px var(--c);animation:ny27-blink 1.6s ease-in-out var(--d) infinite}
.ny27-bulbs span:before{content:"";position:absolute;left:2px;top:-4px;width:5px;height:5px;border-radius:1px;background:#3a2a1a}
.ny27-sky{position:absolute;inset:0;z-index:-1;pointer-events:none}
.ny27-balloon{position:absolute;left:var(--x);bottom:-130px;transform:scale(var(--s));animation:ny27-rise var(--t) linear var(--d) infinite;filter:drop-shadow(0 6px 10px #0006);opacity:.9}
.ny27-balloon svg{display:block;animation:ny27-sway 3.2s ease-in-out infinite alternate}
.ny27-confetti{position:absolute;top:-14px;left:var(--x);width:7px;height:12px;border-radius:2px;background:hsl(var(--h) 90% 62%);opacity:.9;animation:ny27-fall var(--t) linear var(--d) infinite}
.ny27-confetti.is-round{width:8px;height:8px;border-radius:50%}
.ny27-confetti.is-strip{width:4px;height:16px}
.ny27-layout{position:relative;z-index:1;display:grid;grid-template-columns:minmax(0,1.4fr) minmax(240px,1fr);gap:20px;align-items:center}
.ny27-content{max-width:660px}
.ny27-kicker{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border:1px solid #d6ae6366;border-radius:999px;background:#00000040;color:#f3d79b;font-size:10.5px;font-weight:900;letter-spacing:.16em}
.ny27-kicker .material-icons{font-size:14px;color:#fbe7b0}
.ny27-script{margin:14px 0 0;font-family:'Brush Script MT','Segoe Script','Lucida Handwriting','URW Chancery L',cursive;font-style:italic;font-size:clamp(22px,2.6vw,30px);color:#fbe7b0;text-shadow:0 2px 12px #d6ae6366;line-height:1}
.ny27 h2{margin:4px 0 10px;font-family:Georgia,'Times New Roman',serif;font-size:clamp(34px,5.4vw,60px);font-weight:700;line-height:1.04;color:#fff;text-shadow:0 4px 24px #00000066}
.ny27 h2 b{display:inline-block;font-size:inherit!important;font-weight:900;background:linear-gradient(90deg,#b98222,#fbe7b0,#fff7dc,#d6ae63,#b98222);background-size:220% auto;-webkit-background-clip:text;background-clip:text;color:transparent;animation:ny27-shine 3.5s linear infinite;text-shadow:none;filter:drop-shadow(0 2px 10px #d6ae6388)}
.ny27-nowrap{white-space:nowrap}
.ny27-message{margin:0;max-width:560px;color:#f8eded;font-size:15.5px;line-height:1.6}
.ny27-wishes{display:flex;flex-wrap:wrap;gap:8px;margin:16px 0 0;padding:0;list-style:none}
.ny27-wishes li{display:inline-flex;align-items:center;gap:6px;padding:6px 13px;border-radius:999px;background:linear-gradient(135deg,#fbe7b0,#d6ae63);color:#4a0c0d;font-size:12.5px;font-weight:850;box-shadow:0 6px 16px #00000040;animation:ny27-pop .6s cubic-bezier(.2,1.6,.4,1) var(--d) both}
.ny27-wishes .material-icons{font-size:15px}
.ny27-numbers{position:relative;display:flex;justify-content:center;align-items:flex-end;gap:2px;min-height:220px}
.ny27-digit{display:block;width:clamp(64px,7vw,104px);transform:rotate(var(--r));animation:ny27-bob 4.2s ease-in-out var(--d) infinite;filter:drop-shadow(0 10px 18px #00000070) drop-shadow(0 0 16px #d6ae6355)}
.ny27-digit svg{display:block;width:100%;height:auto}
.ny27-sparkle{position:absolute;left:var(--x);top:var(--y);width:24px;height:24px;animation:ny27-spark 2.4s ease-in-out var(--d) infinite}
.ny27-sparkle:before,.ny27-sparkle:after{content:"";position:absolute;left:50%;top:50%;width:24px;height:3px;margin:-1.5px 0 0 -12px;border-radius:3px;background:linear-gradient(90deg,transparent,#fff,transparent)}
.ny27-sparkle:after{transform:rotate(90deg)}
.ny27-streamers{position:absolute;left:0;right:0;bottom:-6px;width:100%;height:46px;z-index:0;pointer-events:none;opacity:.85}
.ny27-launch{position:fixed;inset:0;z-index:2000;pointer-events:none;overflow:hidden}
.ny27-launch .ny27-balloon{left:var(--x);animation:ny27-launch 7.5s ease-in var(--d) 1 forwards}
@keyframes ny27-rise{from{transform:translateY(0) scale(var(--s))}to{transform:translateY(-480px) scale(var(--s))}}
@keyframes ny27-launch{from{transform:translateY(0) scale(var(--s))}to{transform:translateY(-125vh) scale(var(--s))}}
@keyframes ny27-sway{from{transform:rotate(-7deg) translateX(-7px)}to{transform:rotate(7deg) translateX(7px)}}
@keyframes ny27-fall{0%{transform:translateY(0) rotate(0) rotateY(0)}100%{transform:translateY(380px) rotate(600deg) rotateY(720deg);opacity:0}}
@keyframes ny27-shine{to{background-position:220% center}}
@keyframes ny27-twinkle{0%,100%{opacity:.25;transform:scale(.7)}50%{opacity:1;transform:scale(1.2)}}
@keyframes ny27-blink{0%,100%{opacity:1;filter:brightness(1.15)}50%{opacity:.35;filter:brightness(.7)}}
@keyframes ny27-bob{0%,100%{transform:rotate(var(--r)) translateY(0)}50%{transform:rotate(calc(var(--r) * -1)) translateY(-14px)}}
@keyframes ny27-spark{0%,100%{opacity:0;transform:scale(.3) rotate(0)}50%{opacity:1;transform:scale(1.1) rotate(45deg)}}
@keyframes ny27-pop{from{opacity:0;transform:scale(.5) translateY(8px)}to{opacity:1;transform:none}}
@keyframes ny27-sheen{0%,100%{background-position:150% 0}50%{background-position:-50% 0}}
@media(max-width:900px){.ny27-layout{grid-template-columns:1fr}.ny27-numbers{order:-1;min-height:140px;margin-top:4px}.ny27-digit{width:clamp(54px,15vw,80px)}}
@media(max-width:640px){.ny27{padding:44px 16px 30px;border-radius:20px}.ny27-message{font-size:14.5px}.ny27-wishes li{font-size:12px;padding:5px 11px}.ny27-sky .ny27-balloon{opacity:.55}}
@media(prefers-reduced-motion:reduce){.ny27 *,.ny27:after{animation:none!important}.ny27-balloon{bottom:-40px}.ny27-launch,.ny27-fireworks{display:none}}
</style>
<script>
(function () {
    var banner = document.getElementById('ny27');
    if (!banner) return;
    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Fireworks inside the banner, paused when the tab is hidden or the banner is off screen.
    var canvas = banner.querySelector('.ny27-fireworks');
    if (canvas && canvas.getContext && !reduced) {
        var ctx = canvas.getContext('2d'), particles = [], visible = true, last = 0, nextBurst = 0, width = 0, height = 0;
        var colours = ['#fbe7b0', '#ffd36b', '#ff6b5e', '#ffffff', '#7fd3ff', '#ff9be1', '#9dff8a'];
        var resize = function () {
            var ratio = Math.min(window.devicePixelRatio || 1, 2);
            width = banner.clientWidth; height = banner.clientHeight;
            canvas.width = width * ratio; canvas.height = height * ratio;
            ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        };
        var burst = function () {
            var x = width * (0.06 + Math.random() * 0.88), y = height * (0.14 + Math.random() * 0.42);
            var colour = colours[Math.floor(Math.random() * colours.length)], count = 46 + Math.floor(Math.random() * 26);
            for (var i = 0; i < count; i++) {
                var angle = (Math.PI * 2 * i) / count, speed = 1.2 + Math.random() * 2.6;
                particles.push({x: x, y: y, vx: Math.cos(angle) * speed, vy: Math.sin(angle) * speed, life: 1, decay: 0.010 + Math.random() * 0.012, colour: Math.random() < 0.2 ? '#ffffff' : colour, size: 1.3 + Math.random() * 1.6});
            }
        };
        var frame = function (time) {
            requestAnimationFrame(frame);
            if (!visible || document.hidden) { last = time; return; }
            var step = Math.min(32, time - last || 16) / 16; last = time;
            if (time > nextBurst) { burst(); nextBurst = time + 650 + Math.random() * 900; }
            ctx.globalCompositeOperation = 'destination-out';
            ctx.fillStyle = 'rgba(0,0,0,0.22)';
            ctx.fillRect(0, 0, width, height);
            ctx.globalCompositeOperation = 'lighter';
            for (var i = particles.length - 1; i >= 0; i--) {
                var p = particles[i];
                p.vx *= 0.985; p.vy = p.vy * 0.985 + 0.028 * step;
                p.x += p.vx * step; p.y += p.vy * step;
                p.life -= p.decay * step;
                if (p.life <= 0) { particles.splice(i, 1); continue; }
                ctx.globalAlpha = p.life;
                ctx.fillStyle = p.colour;
                ctx.beginPath(); ctx.arc(p.x, p.y, p.size, 0, Math.PI * 2); ctx.fill();
            }
            ctx.globalAlpha = 1;
        };
        resize();
        window.addEventListener('resize', resize);
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(function (entries) { visible = entries[0].isIntersecting; }).observe(banner);
        }
        requestAnimationFrame(frame);
    }

    // Once per day, the balloons fly up across the whole screen.
    if (reduced) return;
    var launchKey = 'ny27-launch-' + new Date().toISOString().slice(0, 10);
    try { if (localStorage.getItem(launchKey)) return; localStorage.setItem(launchKey, '1'); } catch (e) {}
    var layer = document.createElement('div');
    layer.className = 'ny27-launch';
    layer.setAttribute('aria-hidden', 'true');
    banner.querySelectorAll('.ny27-sky .ny27-balloon').forEach(function (balloon, index) {
        var copy = balloon.cloneNode(true);
        copy.style.setProperty('--d', (index * 0.28) + 's');
        copy.style.setProperty('--s', '1');
        copy.style.bottom = '-140px';
        layer.appendChild(copy);
    });
    document.body.appendChild(layer);
    setTimeout(function () { layer.remove(); }, 12000);
})();
</script>
@endif
