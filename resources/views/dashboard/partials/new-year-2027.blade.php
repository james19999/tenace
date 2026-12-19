{{-- Vœux 2027 : visible sur tous les tableaux de bord, disparaît d’elle-même le 30/01/2027. --}}
@php
    $newYearEndsAt = \Carbon\CarbonImmutable::create(2027, 1, 30, 0, 0, 0, 'Africa/Lome');
    $showNewYear = \Carbon\CarbonImmutable::now('Africa/Lome')->lessThan($newYearEndsAt);
    $balloons = [
        ['#e0453a', 4, 0, 11, 1], ['#d6ae63', 14, 2.4, 13, .85], ['#2f7de1', 25, 1.1, 12, .95], ['#8c1d1b', 36, 3.2, 14, 1.1],
        ['#f08a24', 47, .4, 10.5, .8], ['#7b4cc2', 58, 2.8, 12.5, 1], ['#e0453a', 69, 1.6, 13.5, .9], ['#1f9d6a', 80, .9, 11.5, 1.05],
        ['#d6ae63', 90, 3.6, 12, .85],
    ];
@endphp
@if($showNewYear)
<section class="ny27" id="ny27" role="region" aria-label="Vœux pour la nouvelle année 2027">
    <div class="ny27-sky" aria-hidden="true">
        @foreach($balloons as [$color, $left, $delay, $duration, $scale])
            <span class="ny27-balloon" style="--c:{{ $color }};--x:{{ $left }}%;--d:-{{ $delay }}s;--t:{{ $duration }}s;--s:{{ $scale }}">
                <svg viewBox="0 0 60 110" width="60" height="110"><path d="M30 4C14 4 4 17 4 32c0 18 15 33 26 38 11-5 26-20 26-38C56 17 46 4 30 4z" fill="var(--c)"/><path d="M26 70l4 6 4-6z" fill="var(--c)"/><ellipse cx="20" cy="22" rx="6" ry="10" fill="#fff" opacity=".35" transform="rotate(-20 20 22)"/><path d="M30 76c-6 10 6 16 0 26" stroke="#9aa3b2" stroke-width="1.4" fill="none"/></svg>
            </span>
        @endforeach
        @for($i = 0; $i < 18; $i++)
            <i class="ny27-confetti" style="--x:{{ ($i * 37) % 100 }}%;--d:-{{ ($i * 0.7) % 6 }}s;--h:{{ ($i * 47) % 360 }}"></i>
        @endfor
    </div>
    <div class="ny27-content">
        <span class="ny27-kicker">{{ ($audience ?? 'team') === 'partner' ? 'TENACE · NOS MEILLEURS VŒUX' : 'TENACE · VŒUX DE LA DIRECTION' }}</span>
        <h2>Joyeuse année <span>2027</span> !</h2>
        @if(($audience ?? 'team') === 'partner')
            <p>Merci pour votre confiance et votre fidélité en 2026. Toute l’équipe TENACE vous souhaite santé, prospérité et une excellente année 2027 à nos côtés !</p>
        @else
            <p>Merci{{ auth()->check() ? ', '.\Illuminate\Support\Str::of(auth()->user()->name)->before(' ') : '' }}, pour tout ce que tu as accompli en 2026. Santé, réussite et belles ventes pour cette nouvelle année, ensemble !</p>
        @endif
    </div>
</section>
<style>
.ny27{position:relative;overflow:hidden;margin:0 0 22px;padding:30px clamp(18px,4vw,44px);min-height:190px;border-radius:22px;background:radial-gradient(circle at 18% 20%,#a3292688,transparent 42%),radial-gradient(circle at 85% 80%,#d6ae6355,transparent 45%),linear-gradient(135deg,#3b0a0b,#7a1716 55%,#4a0c0d);color:#fff;box-shadow:0 18px 44px #3b0a0b33;isolation:isolate}
.ny27-sky{position:absolute;inset:0;z-index:-1;pointer-events:none}
.ny27-balloon{position:absolute;left:calc(44% + var(--x) * .54);bottom:-130px;transform:scale(var(--s));animation:ny27-rise var(--t) linear var(--d) infinite;filter:drop-shadow(0 6px 10px #0005)}
.ny27-balloon svg{display:block;animation:ny27-sway 3.2s ease-in-out infinite alternate}
.ny27-confetti{position:absolute;top:-12px;left:var(--x);width:7px;height:12px;border-radius:2px;background:hsl(var(--h) 85% 62%);opacity:.85;animation:ny27-fall 6s linear var(--d) infinite}
.ny27-content{position:relative;max-width:640px}
.ny27-kicker{color:#f3d79b;font-size:11px;font-weight:900;letter-spacing:.16em}
.ny27 h2{margin:8px 0 8px;font-family:Georgia,'Times New Roman',serif;font-size:clamp(30px,5vw,50px);font-weight:700;line-height:1.05;color:#fff}
.ny27 h2 span{display:inline-block;font-size:inherit!important;font-weight:inherit;line-height:inherit;vertical-align:baseline;background:linear-gradient(90deg,#fbe7b0,#d6ae63,#fff3cf,#d6ae63);background-size:200% auto;-webkit-background-clip:text;background-clip:text;color:transparent;animation:ny27-shine 4s linear infinite}
.ny27 p{margin:0;max-width:540px;color:#f6e9e9;font-size:15px;line-height:1.55}
.ny27-launch{position:fixed;inset:0;z-index:2000;pointer-events:none;overflow:hidden}
.ny27-launch .ny27-balloon{left:var(--x);animation:ny27-launch 7s ease-in var(--d) 1 forwards}
@keyframes ny27-rise{from{transform:translateY(0) scale(var(--s))}to{transform:translateY(-360px) scale(var(--s))}}
@keyframes ny27-launch{from{transform:translateY(0) scale(var(--s))}to{transform:translateY(-120vh) scale(var(--s))}}
@keyframes ny27-sway{from{transform:rotate(-6deg) translateX(-6px)}to{transform:rotate(6deg) translateX(6px)}}
@keyframes ny27-fall{from{transform:translateY(0) rotate(0)}to{transform:translateY(260px) rotate(540deg);opacity:0}}
@keyframes ny27-shine{to{background-position:200% center}}
@media(max-width:640px){.ny27-sky .ny27-balloon{left:var(--x);opacity:.55}.ny27{padding:24px 18px 26px;min-height:210px}.ny27 p{font-size:14px;padding-right:20px}}
@media(prefers-reduced-motion:reduce){.ny27-balloon,.ny27-balloon svg,.ny27-confetti,.ny27 h2 span{animation:none}.ny27-balloon{bottom:-30px}.ny27-launch{display:none}}
</style>
<script>
(function () {
    var banner = document.getElementById('ny27');
    if (!banner) return;
    // Once per day, a few balloons fly up across the whole screen.
    var launchKey = 'ny27-launch-' + new Date().toISOString().slice(0, 10);
    try { if (localStorage.getItem(launchKey)) return; localStorage.setItem(launchKey, '1'); } catch (e) {}
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var layer = document.createElement('div');
    layer.className = 'ny27-launch';
    layer.setAttribute('aria-hidden', 'true');
    banner.querySelectorAll('.ny27-balloon').forEach(function (balloon, index) {
        var copy = balloon.cloneNode(true);
        copy.style.setProperty('--d', (index * 0.35) + 's');
        copy.style.bottom = '-140px';
        layer.appendChild(copy);
    });
    document.body.appendChild(layer);
    setTimeout(function () { layer.remove(); }, 11000);
})();
</script>
@endif
