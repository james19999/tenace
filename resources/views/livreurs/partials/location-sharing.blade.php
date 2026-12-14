@php($locationConsentSaved = (int) auth()->user()->courier_location_sharing_consent_version === 2 && auth()->user()->courier_location_sharing_enabled_at)
<section class="courier-location-sharing {{ request()->routeIs('courier.location.required') ? 'courier-location-sharing--required' : '' }}" data-location-share @if(request()->routeIs('show-deliveries')) hidden @endif
         data-update-url="{{ route('courier.location.update') }}"
         data-consent-url="{{ route('courier.location.consent') }}"
         data-csrf="{{ csrf_token() }}"
         data-auto-start="{{ $locationConsentSaved ? '1' : '0' }}"
         data-required="{{ request()->routeIs('courier.location.required') ? '1' : '0' }}"
         data-success-url="{{ session('courier_location_intended_url', route('Admin')) }}"
         @if(request()->routeIs('courier.location.required')) role="dialog" aria-modal="true" aria-labelledby="courier-location-required-title" aria-describedby="courier-location-required-description" @endif>
    <div class="courier-location-sharing__card">
        <div>
            <strong @if(request()->routeIs('courier.location.required')) id="courier-location-required-title" @endif>{{ request()->routeIs('courier.location.required') ? 'Partage ta position pour continuer' : 'Position partagée pendant ta connexion' }}</strong>
            <p @if(request()->routeIs('courier.location.required')) id="courier-location-required-description" @endif>{{ config('couriers.location_sharing_required') ? 'Pour utiliser ton espace livreur, autorise' : 'Active le partage pour faciliter le suivi et les transferts de commandes : autorise' }} la localisation dans ton navigateur. Ta position et ton trajet de la journée seront visibles par l’administration et les responsables autorisés (le trajet est effacé chaque nuit). Si tu l’as déjà refusée, modifie l’autorisation GPS dans les réglages du site puis recharge la page.</p>
            <span data-location-status role="status" aria-live="polite">{{ $locationConsentSaved ? 'En attente de ta position actuelle…' : (config('couriers.location_sharing_required') ? 'La localisation est nécessaire pour accéder à ton espace.' : 'Le partage est conseillé mais pas obligatoire pour le moment.') }}</span>
        </div>
        <div class="courier-location-actions">
            <button type="button" data-location-start>Autoriser et partager ma position</button>
            @if(request()->routeIs('courier.location.required'))
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="courier-location-logout">Me déconnecter</button>
                </form>
            @endif
        </div>
    </div>
</section>
<style>
    .courier-location-sharing[hidden]{display:none!important}
    .courier-location-sharing{display:flex;align-items:center;justify-content:space-between;gap:16px;margin:0 0 18px;padding:14px 16px;border:1px solid #e5d4d4;border-left:4px solid #851b1b;background:#fff;border-radius:10px}
    .courier-location-sharing__card{width:100%}
    .courier-location-sharing strong{display:block;color:#292d38;font-size:14px;font-weight:800}
    .courier-location-sharing p{margin:4px 0;color:#747b89;font-size:12px;line-height:1.5}
    .courier-location-sharing [data-location-status]{display:block;color:#747b89;font-size:12px}
    .courier-location-actions{display:flex;flex:none;gap:8px;flex-wrap:wrap}
    .courier-location-actions button{min-height:40px;padding:8px 12px;border:1px solid #851b1b;background:#851b1b;color:#fff;font-weight:750;cursor:pointer}
    .courier-location-sharing--required{position:fixed;inset:0;z-index:10050;display:grid;place-items:center;margin:0;padding:18px;border:0;background:rgba(17,22,30,.68);border-radius:0}
    .courier-location-sharing--required .courier-location-sharing__card{width:min(100%,540px);padding:28px;border:1px solid #eceef2;border-radius:14px;background:#fff;box-shadow:0 22px 70px rgba(0,0,0,.3)}
    .courier-location-sharing--required strong{font-size:23px}
    .courier-location-sharing--required p{margin:12px 0;color:#687487;font-size:14px}
    .courier-location-sharing--required [data-location-status]{margin-top:12px}
    .courier-location-sharing--required .courier-location-actions{margin-top:20px}
    .courier-location-sharing--required .courier-location-actions button{min-height:46px;padding:10px 16px;border-radius:7px}
    .courier-location-sharing--required .courier-location-logout{border-color:#d9dee6;background:#fff;color:#343b48}
    @media(max-width:640px){.courier-location-sharing{align-items:stretch;flex-direction:column}.courier-location-actions button{flex:1}}
    @media(max-width:640px){.courier-location-sharing--required .courier-location-sharing__card{padding:22px}}
</style>
<script>
    (function () {
        var panel = document.querySelector('[data-location-share]:not([data-initialized])');
        if (!panel) return;
        panel.dataset.initialized = '1';
        var start = panel.querySelector('[data-location-start]');
        var status = panel.querySelector('[data-location-status]');
        var watchId = null;
        var lastSentAt = 0;
        var busy = false;
        var lastPosition = null;

        function send(position) {
            var now = Date.now();
            if (busy || (now - lastSentAt < 60000 && lastSentAt > 0)) return;
            busy = true;
            fetch(panel.dataset.updateUrl, {
                method: 'POST', credentials: 'same-origin',
                headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':panel.dataset.csrf},
                body: JSON.stringify({latitude:position.coords.latitude,longitude:position.coords.longitude,accuracy:Math.round(position.coords.accuracy || 0)})
            }).then(function (response) {
                if (!response.ok) throw new Error('La position n’a pas pu être enregistrée.');
                lastSentAt = Date.now();
                status.textContent = 'Partage actif. Dernière mise à jour à ' + new Date().toLocaleTimeString('fr-FR', {hour:'2-digit',minute:'2-digit'}) + '.';
                start.hidden = true;
                if (panel.dataset.required === '1') {
                    window.location.replace(panel.dataset.successUrl || '{{ route('Admin') }}');
                }
            }).catch(function () { status.textContent = 'Position non enregistrée. Vérifie ta connexion puis réessaie.'; })
                .finally(function () { busy = false; });
        }

        function watchPosition(consentRequest) {
            if (!navigator.geolocation) {
                status.textContent = 'La géolocalisation n’est pas disponible sur cet appareil.';
                start.disabled = false;
                return;
            }
            if (watchId !== null) {
                navigator.geolocation.clearWatch(watchId);
                watchId = null;
            }
            start.disabled = true;
            status.textContent = 'Recherche de ta position…';
            var usedFallback = false;

            function onPosition(position) {
                lastPosition = position;
                Promise.resolve(consentRequest).then(function () { send(position); }).catch(function () {
                    status.textContent = 'Le partage n’a pas pu être autorisé. Réessaie.';
                });
                start.hidden = true;
                start.disabled = false;
            }

            function onError(error) {
                if (error.code === 1) {
                    if (watchId !== null) navigator.geolocation.clearWatch(watchId);
                    watchId = null;
                    start.hidden = false;
                    start.disabled = false;
                    status.textContent = 'La localisation est refusée dans le navigateur. Tu peux la réactiver dans ses réglages.';
                    return;
                }
                // GPS précis trop lent ou indisponible (intérieur, mode économie) : on bascule sur la position approximative (Wi-Fi / réseau).
                if (!usedFallback) {
                    usedFallback = true;
                    if (watchId !== null) navigator.geolocation.clearWatch(watchId);
                    status.textContent = 'Le GPS met du temps… recherche d’une position approximative.';
                    watchId = navigator.geolocation.watchPosition(onPosition, onError, {enableHighAccuracy:false, maximumAge:300000, timeout:30000});
                    return;
                }
                if (lastPosition) return;
                start.hidden = false;
                start.disabled = false;
                status.textContent = error.code === 3
                    ? 'La position met trop de temps à arriver. Active la localisation du téléphone (mode précis), rapproche-toi d’une fenêtre ou active le Wi-Fi, puis réessaie.'
                    : 'Ton téléphone ne trouve pas ta position. Active la localisation (GPS) dans les réglages du téléphone, puis réessaie.';
            }

            watchId = navigator.geolocation.watchPosition(onPosition, onError, {enableHighAccuracy:true, maximumAge:60000, timeout:20000});
        }

        window.setInterval(function () {
            if (lastPosition && watchId !== null) send(lastPosition);
        }, 60000);

        start.addEventListener('click', function () {
            start.disabled = true;
            status.textContent = 'Mémorisation de ton autorisation et activation…';
            var consentRequest = fetch(panel.dataset.consentUrl, {
                method: 'POST', credentials: 'same-origin',
                headers: {'Accept':'application/json','X-CSRF-TOKEN':panel.dataset.csrf}
            }).then(function (response) {
                if (!response.ok) throw new Error('Impossible d’activer le partage. Réessaie.');
                panel.dataset.autoStart = '1';
            });
            consentRequest.catch(function (error) {
                if (watchId !== null) navigator.geolocation.clearWatch(watchId);
                watchId = null;
                start.disabled = false;
                status.textContent = error.message;
            });
            watchPosition(consentRequest);
        });

        if (panel.dataset.autoStart === '1' && navigator.permissions && navigator.permissions.query) {
            navigator.permissions.query({name:'geolocation'}).then(function (permission) {
                if (permission.state === 'granted' && panel.dataset.autoStart === '1') {
                    watchPosition();
                } else if (permission.state !== 'granted') {
                    status.textContent = 'Ton choix est mémorisé. Appuie sur le bouton pour autoriser la localisation dans ce navigateur.';
                }
            }).catch(function () {
                status.textContent = 'Ton choix est mémorisé. Appuie sur le bouton pour partager ta position dans ce navigateur.';
            });
        }
    })();
</script>
