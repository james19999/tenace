@php($locationConsentSaved = (int) auth()->user()->courier_location_sharing_consent_version === 2 && auth()->user()->courier_location_sharing_enabled_at)
<section class="courier-location-sharing" data-location-share @if(request()->routeIs('show-deliveries')) hidden @endif
         data-update-url="{{ route('courier.location.update') }}"
         data-consent-url="{{ route('courier.location.consent') }}"
         data-delete-url="{{ route('courier.location.forget') }}"
         data-csrf="{{ csrf_token() }}"
         data-auto-start="{{ $locationConsentSaved ? '1' : '0' }}">
    <div>
        <strong>Position pour les transferts de commande</strong>
        <p>Si tu l’actives, l’administration voit ta position pour proposer un transfert ou suivre une livraison en cours. Ton choix est mémorisé; le partage reprend à ta prochaine connexion si la localisation est autorisée dans le navigateur. « Arrêter et désactiver » retire ce choix.</p>
        <span data-location-status role="status" aria-live="polite">{{ $locationConsentSaved ? 'Ton choix est mémorisé. Le partage s’active si la localisation est autorisée dans ce navigateur.' : 'Le partage est désactivé.' }}</span>
    </div>
    <div class="courier-location-actions">
        <button type="button" data-location-start>Partager ma position</button>
        <button type="button" data-location-stop @unless($locationConsentSaved) hidden @endunless>Arrêter et désactiver</button>
    </div>
</section>
<style>
    .courier-location-sharing[hidden]{display:none!important}
    .courier-location-sharing{display:flex;align-items:center;justify-content:space-between;gap:16px;margin:0 0 18px;padding:14px 16px;border:1px solid #e5d4d4;border-left:4px solid #851b1b;background:#fff;border-radius:10px}
    .courier-location-sharing strong{display:block;color:#292d38;font-size:14px;font-weight:800}
    .courier-location-sharing p{margin:4px 0;color:#747b89;font-size:12px;line-height:1.5}
    .courier-location-sharing [data-location-status]{display:block;color:#747b89;font-size:12px}
    .courier-location-actions{display:flex;flex:none;gap:8px;flex-wrap:wrap}
    .courier-location-actions button{min-height:40px;padding:8px 12px;border:1px solid #851b1b;background:#851b1b;color:#fff;font-weight:750;cursor:pointer}
    .courier-location-actions [data-location-stop]{background:#fff;color:#851b1b}
    @media(max-width:640px){.courier-location-sharing{align-items:stretch;flex-direction:column}.courier-location-actions button{flex:1}}
</style>
<script>
    (function () {
        var panel = document.querySelector('[data-location-share]:not([data-initialized])');
        if (!panel) return;
        panel.dataset.initialized = '1';
        var start = panel.querySelector('[data-location-start]');
        var stop = panel.querySelector('[data-location-stop]');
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
            }).catch(function () { status.textContent = 'Position non enregistrée. Vérifie ta connexion puis réessaie.'; })
                .finally(function () { busy = false; });
        }

        function watchPosition(consentRequest) {
            if (!navigator.geolocation) {
                status.textContent = 'La géolocalisation n’est pas disponible sur cet appareil.';
                start.disabled = false;
                return;
            }
            start.disabled = true;
            status.textContent = 'En attente de la position…';
            watchId = navigator.geolocation.watchPosition(function (position) {
                lastPosition = position;
                Promise.resolve(consentRequest).then(function () { send(position); }).catch(function () {
                    status.textContent = 'Le partage n’a pas pu être autorisé. Réessaie.';
                });
                start.hidden = true;
                start.disabled = false;
                stop.hidden = false;
            }, function (error) {
                if (error.code === 1 && watchId !== null) {
                    navigator.geolocation.clearWatch(watchId);
                    watchId = null;
                }
                start.hidden = false;
                start.disabled = false;
                stop.hidden = panel.dataset.autoStart !== '1';
                status.textContent = error.code === 1
                    ? 'La localisation est refusée dans le navigateur. Tu peux la réactiver dans ses réglages.'
                    : 'Position indisponible. Vérifie le GPS et réessaie.';
            }, {enableHighAccuracy:true, maximumAge:30000, timeout:15000});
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
                stop.hidden = false;
            });
            consentRequest.catch(function (error) {
                if (watchId !== null) navigator.geolocation.clearWatch(watchId);
                watchId = null;
                start.disabled = false;
                status.textContent = error.message;
            });
            watchPosition(consentRequest);
        });

        stop.addEventListener('click', function () {
            if (watchId !== null) navigator.geolocation.clearWatch(watchId);
            watchId = null;
            fetch(panel.dataset.deleteUrl, {method:'DELETE',credentials:'same-origin',headers:{'Accept':'application/json','X-CSRF-TOKEN':panel.dataset.csrf}})
                .then(function (response) {
                    if (!response.ok) throw new Error('Impossible de désactiver le partage. Réessaie.');
                    panel.dataset.autoStart = '0';
                    start.hidden = false; start.disabled = false; stop.hidden = true;
                    status.textContent = 'Partage arrêté et autorisation retirée. Tu pourras le réactiver depuis ton espace quand tu le souhaites.';
                }).catch(function (error) {
                    stop.hidden = false;
                    status.textContent = error.message || 'Le partage n’a pas pu être désactivé. Réessaie.';
                });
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
