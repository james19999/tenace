@extends('layouts.admin')

@section('content')
<div class="courier-live-map-page">
    <header class="courier-live-map-heading">
        <div>
            <span class="courier-live-map-eyebrow">Suivi des livraisons</span>
            <h1>Livreurs en temps réel</h1>
            <p>Seuls les livreurs ayant accepté le partage apparaissent. Les positions expirent après trois minutes sans actualisation. L’onglet « Trajets du jour » montre où chaque livreur est passé depuis ce matin.</p>
        </div>
        <span class="courier-live-map-refresh"><i></i> Actualisation toutes les 15 secondes</span>
    </header>

    <section class="courier-live-map-stats" aria-label="Résumé des livreurs visibles">
        <article><span>Positions partagées</span><strong data-stat-total>0</strong></article>
        <article><span>En livraison</span><strong data-stat-route>0</strong></article>
        <article><span>Course attribuée</span><strong data-stat-assigned>0</strong></article>
        <article><span>Disponibles</span><strong data-stat-available>0</strong></article>
        <span class="courier-live-map-updated" data-map-updated role="status" aria-live="polite">Chargement des positions…</span>
    </section>

    <section class="courier-live-map-layout">
        <div class="courier-live-map-frame">
            <div class="courier-trail-banner" data-trail-banner hidden>
                <span data-trail-title></span>
                <button type="button" data-trail-hide>Masquer le trajet</button>
            </div>
            <div id="courier-live-map" role="application" aria-label="Carte des livreurs ayant partagé leur position"></div>
            <div class="courier-live-map-legend"><span><i class="available"></i> Disponible</span><span><i class="assigned"></i> Course attribuée</span><span><i class="en-route"></i> En route</span></div>
        </div>
        <aside class="courier-live-map-list">
            <div class="courier-live-tabs" role="tablist">
                <button type="button" role="tab" class="is-active" data-tab="live" aria-selected="true">En direct</button>
                <button type="button" role="tab" data-tab="history" aria-selected="false">Trajets du jour</button>
            </div>
            <div data-panel="live">
                <p>La position est transmise pendant la session active du livreur.</p>
                <div data-courier-list class="courier-live-map-couriers"><div class="courier-live-map-empty">Recherche des positions récentes…</div></div>
            </div>
            <div data-panel="history" hidden>
                <p>Où chaque livreur est passé depuis ce matin, même s’il s’est déconnecté. L’historique est effacé chaque nuit.</p>
                <div data-history-list class="courier-live-map-couriers"><div class="courier-live-map-empty">Chargement des trajets…</div></div>
            </div>
        </aside>
    </section>
</div>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css">
<style>
    .courier-live-map-page{--clm-red:#851b1b;--clm-ink:#292d38;--clm-muted:#747b89;--clm-border:#e1e5eb;max-width:1540px;margin:0 auto;padding:10px 0 32px;color:var(--clm-ink)}
    .courier-live-map-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:18px;margin:0 0 18px}
    .courier-live-map-eyebrow{color:var(--clm-red);font-size:11px;font-weight:800;letter-spacing:.14em;text-transform:uppercase}
    .courier-live-map-heading h1{margin:5px 0;font-size:clamp(25px,3vw,34px);font-weight:850}
    .courier-live-map-heading p{margin:0;color:var(--clm-muted);line-height:1.5}
    .courier-live-map-refresh{display:flex;align-items:center;gap:8px;flex:none;padding:9px 12px;border:1px solid var(--clm-border);border-radius:999px;background:#fff;color:#465164;font-size:12px;font-weight:700}
    .courier-live-map-refresh i{width:8px;height:8px;border-radius:50%;background:#318b57;box-shadow:0 0 0 4px #e6f4eb}
    .courier-live-map-stats{display:flex;align-items:center;gap:12px;margin-bottom:16px}
    .courier-live-map-stats article{min-width:130px;padding:12px 15px;border:1px solid var(--clm-border);background:#fff}
    .courier-live-map-stats article span{display:block;color:var(--clm-muted);font-size:12px;font-weight:650}
    .courier-live-map-stats article strong{display:block;margin-top:4px;font-size:23px}
    .courier-live-map-updated{margin-left:auto;color:var(--clm-muted);font-size:12px}
    .courier-live-map-layout{display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:16px;align-items:stretch}
    .courier-live-map-frame,.courier-live-map-list{min-width:0;border:1px solid var(--clm-border);background:#fff}
    #courier-live-map{height:min(68vh,720px);min-height:390px;background:#e9edf1;z-index:1}
    .courier-live-map-legend{display:flex;gap:16px;flex-wrap:wrap;padding:10px 14px;color:#4d5666;font-size:12px}
    .courier-live-map-legend span{display:inline-flex;align-items:center;gap:7px}
    .courier-live-map-legend i{width:10px;height:10px;border-radius:50%;background:#617489}
    .courier-live-map-legend i.assigned{background:#d08a19}.courier-live-map-legend i.en-route{background:#851b1b}
    .courier-live-map-list{max-height:min(68vh,720px);overflow:auto;padding:16px}
    .courier-live-map-list h2{margin:0 0 4px;font-size:17px;font-weight:800}
    .courier-live-map-list>p{margin:0 0 12px;color:var(--clm-muted);font-size:12px;line-height:1.5}
    .courier-live-map-couriers{display:grid;gap:9px}
    .courier-live-map-card{padding:11px;border:1px solid var(--clm-border);border-left:3px solid #617489;background:#fff}
    .courier-live-map-card.assigned{border-left-color:#d08a19}.courier-live-map-card.en_route{border-left-color:var(--clm-red)}
    .courier-live-map-card strong{display:block;font-size:14px}.courier-live-map-card span,.courier-live-map-card small{display:block;margin-top:3px;color:var(--clm-muted);font-size:12px;line-height:1.4;overflow-wrap:anywhere}
    .courier-live-map-card a{display:inline-block;margin-top:7px;color:var(--clm-red);font-size:12px;font-weight:750}
    .courier-live-map-empty{padding:18px 10px;border:1px dashed var(--clm-border);color:var(--clm-muted);font-size:13px;text-align:center}
    .courier-live-marker{display:grid;place-items:center;width:28px;height:28px;border:3px solid #fff;border-radius:50%;background:#617489;box-shadow:0 2px 9px #1c263544}
    .courier-live-marker::after{width:8px;height:8px;border-radius:50%;background:#fff;content:""}
    .courier-live-marker.assigned{background:#d08a19}.courier-live-marker.en_route{background:var(--clm-red)}
    .courier-live-marker.is-fresh{animation:courier-live-pulse 2s ease-out infinite}
    @keyframes courier-live-pulse{0%{box-shadow:0 0 0 0 #851b1b55,0 2px 9px #1c263544}70%{box-shadow:0 0 0 10px #851b1b00,0 2px 9px #1c263544}100%{box-shadow:0 0 0 0 #851b1b00,0 2px 9px #1c263544}}
    .courier-live-map-card .courier-live-place,.courier-live-popup .courier-live-place{color:#292d38;font-weight:700}
    .courier-live-tabs{display:grid;grid-template-columns:1fr 1fr;gap:4px;margin:0 0 12px;padding:4px;border-radius:10px;background:#f2f4f7}
    .courier-live-tabs button{padding:8px;border:0;border-radius:7px;background:transparent;color:#5b6475;font-size:13px;font-weight:750;cursor:pointer}
    .courier-live-tabs button.is-active{background:#fff;color:var(--clm-red);box-shadow:0 1px 4px #1c26351f}
    .courier-live-map-frame{position:relative}
    .courier-trail-banner{position:absolute;top:10px;left:50%;transform:translateX(-50%);z-index:500;display:flex;align-items:center;gap:10px;max-width:calc(100% - 20px);padding:8px 10px 8px 14px;border-radius:999px;background:#292d38;color:#fff;font-size:12px;font-weight:700;box-shadow:0 6px 20px #0003}
    .courier-trail-banner[hidden]{display:none}
    .courier-trail-banner button{padding:5px 10px;border:0;border-radius:999px;background:#fff;color:#292d38;font-size:11px;font-weight:800;cursor:pointer}
    .courier-trail-button{margin-top:8px;padding:6px 10px;border:1px solid var(--clm-red);border-radius:6px;background:#fff;color:var(--clm-red);font-size:12px;font-weight:800;cursor:pointer}
    .courier-trail-button:hover,.courier-trail-button.is-active{background:var(--clm-red);color:#fff}
    .courier-trail-stop{display:grid;place-items:center;width:22px;height:22px;border:3px solid #fff;border-radius:50%;color:#fff;font-size:10px;font-weight:900;box-shadow:0 2px 8px #0004}
    .courier-trail-stop.start{background:#318b57}.courier-trail-stop.end{background:#851b1b}
    .courier-live-popup strong,.courier-live-popup span{display:block;margin:3px 0}
    .courier-live-popup span{color:#616b7a;font-size:12px}
    @media(max-width:900px){.courier-live-map-layout{grid-template-columns:minmax(0,1fr) 290px}}
    @media(max-width:700px){.courier-live-map-page{padding:4px 0 20px}.courier-live-map-heading{align-items:flex-start;flex-direction:column}.courier-live-map-refresh{align-self:flex-start}.courier-live-map-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:7px}.courier-live-map-stats article{min-width:0;padding:10px}.courier-live-map-stats article span{font-size:10px}.courier-live-map-stats article strong{font-size:19px}.courier-live-map-updated{grid-column:1/-1;margin-left:0}.courier-live-map-layout{grid-template-columns:1fr}#courier-live-map{height:52vh;min-height:320px}.courier-live-map-list{max-height:none}.courier-live-map-couriers{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:430px){.courier-live-map-couriers{grid-template-columns:1fr}.courier-live-map-legend{gap:9px;font-size:11px}}
</style>
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js"></script>
<script>
    (function () {
        var mapElement = document.getElementById('courier-live-map');
        var listElement = document.querySelector('[data-courier-list]');
        var updatedElement = document.querySelector('[data-map-updated]');
        var markers = new Map();
        var fitted = false;
        if (!mapElement || !listElement) return;
        if (!window.L) {
            updatedElement.textContent = 'La carte est indisponible. Recharge la page pour réessayer.';
            return;
        }

        var map = L.map(mapElement, {scrollWheelZoom: false}).setView([6.1375, 1.2123], 12);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a> contributors'
        }).addTo(map);

        function statusLabel(courier) {
            if (courier.status === 'en_route') return 'En route';
            if (courier.status === 'assigned') return 'Course attribuée';
            return 'Disponible';
        }

        function currentLocationUrl(courier) {
            return 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(courier.latitude + ',' + courier.longitude);
        }

        function markerIcon(courier) {
            var className = 'courier-live-marker is-fresh' + (courier.status === 'available' ? '' : ' ' + courier.status);
            return L.divIcon({className: '', html: '<span class="' + className + '"></span>', iconSize: [28, 28], iconAnchor: [14, 14]});
        }

        var trailLayer = null;
        var activeTrailId = null;
        var trailBanner = document.querySelector('[data-trail-banner]');
        var trailTitle = document.querySelector('[data-trail-title]');
        var historyList = document.querySelector('[data-history-list]');
        var historyUrl = @json(route('courier-live-map.history'));
        var courierHistoryUrl = @json(route('courier-live-map.history.courier', ['courier' => '__ID__']));

        function timeLabel(iso) {
            return iso ? new Date(iso).toLocaleTimeString('fr-FR', {hour:'2-digit', minute:'2-digit'}) : '—';
        }

        function distanceLabel(meters) {
            return meters < 1000 ? meters + ' m' : (meters / 1000).toLocaleString('fr-FR', {maximumFractionDigits: 1}) + ' km';
        }

        function trailButton(courierId, courierName) {
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'courier-trail-button' + (String(activeTrailId) === String(courierId) ? ' is-active' : '');
            button.textContent = 'Voir le trajet du jour';
            button.addEventListener('click', function () { showTrail(courierId, courierName); });
            return button;
        }

        function hideTrail() {
            if (trailLayer) map.removeLayer(trailLayer);
            trailLayer = null;
            activeTrailId = null;
            trailBanner.hidden = true;
            document.querySelectorAll('.courier-trail-button.is-active').forEach(function (button) { button.classList.remove('is-active'); });
        }

        async function showTrail(courierId, courierName) {
            hideTrail();
            activeTrailId = courierId;
            trailBanner.hidden = false;
            trailTitle.textContent = 'Chargement du trajet de ' + courierName + '…';
            try {
                var response = await fetch(courierHistoryUrl.replace('__ID__', courierId), {headers: {'Accept':'application/json'}, credentials:'same-origin', cache:'no-store'});
                if (!response.ok) throw new Error('Trajet indisponible.');
                var data = await response.json();
                if (activeTrailId !== courierId) return;
                var points = (data.points || []).map(function (point) { return [point.latitude, point.longitude]; });
                if (!points.length) {
                    trailTitle.textContent = courierName + ' : aucun déplacement enregistré aujourd’hui.';
                    return;
                }
                var first = data.points[0];
                var last = data.points[data.points.length - 1];
                trailLayer = L.layerGroup([
                    L.polyline(points, {color: '#851b1b', weight: 4, opacity: .8, dashArray: '8 6'}),
                    L.marker(points[0], {icon: L.divIcon({className: '', html: '<span class="courier-trail-stop start">D</span>', iconSize: [22, 22], iconAnchor: [11, 11]})})
                        .bindTooltip('Départ à ' + timeLabel(first.recorded_at)),
                    L.marker(points[points.length - 1], {icon: L.divIcon({className: '', html: '<span class="courier-trail-stop end">F</span>', iconSize: [22, 22], iconAnchor: [11, 11]})})
                        .bindTooltip('Dernière position à ' + timeLabel(last.recorded_at))
                ]).addTo(map);
                if (points.length === 1) map.setView(points[0], 15);
                else map.fitBounds(points, {padding: [40, 40], maxZoom: 16});
                trailTitle.textContent = courierName + ' · ' + timeLabel(first.recorded_at) + ' → ' + timeLabel(last.recorded_at) + ' · ' + distanceLabel(data.distance_meters || 0) + ' parcourus';
                document.querySelectorAll('.courier-trail-button').forEach(function (button) { button.classList.remove('is-active'); });
            } catch (error) {
                trailTitle.textContent = error.message || 'Trajet indisponible.';
            }
        }

        document.querySelector('[data-trail-hide]').addEventListener('click', hideTrail);

        async function loadHistory() {
            try {
                var response = await fetch(historyUrl, {headers: {'Accept':'application/json'}, credentials:'same-origin', cache:'no-store'});
                if (!response.ok) throw new Error('Historique indisponible.');
                var data = await response.json();
                historyList.replaceChildren();
                if (!data.couriers || !data.couriers.length) {
                    var empty = document.createElement('div');
                    empty.className = 'courier-live-map-empty';
                    empty.textContent = 'Aucun trajet enregistré aujourd’hui.';
                    historyList.append(empty);
                    return;
                }
                data.couriers.forEach(function (courier) {
                    var card = document.createElement('article');
                    card.className = 'courier-live-map-card';
                    var name = document.createElement('strong');
                    name.textContent = courier.name;
                    var start = document.createElement('span');
                    start.textContent = 'Départ à ' + timeLabel(courier.first_at) + (courier.start_place ? ' · vers ' + courier.start_place : '');
                    var end = document.createElement('span');
                    end.className = 'courier-live-place';
                    end.textContent = 'Dernière position à ' + timeLabel(courier.last_at) + (courier.end_place ? ' · vers ' + courier.end_place : '');
                    var distance = document.createElement('small');
                    distance.textContent = '≈ ' + distanceLabel(courier.distance_meters || 0) + ' parcourus';
                    card.append(name, start, end, distance, trailButton(courier.id, courier.name));
                    historyList.append(card);
                });
            } catch (error) {
                historyList.replaceChildren();
                var failed = document.createElement('div');
                failed.className = 'courier-live-map-empty';
                failed.textContent = error.message || 'Historique indisponible.';
                historyList.append(failed);
            }
        }

        document.querySelectorAll('[data-tab]').forEach(function (tab) {
            tab.addEventListener('click', function () {
                document.querySelectorAll('[data-tab]').forEach(function (other) {
                    var selected = other === tab;
                    other.classList.toggle('is-active', selected);
                    other.setAttribute('aria-selected', selected ? 'true' : 'false');
                });
                document.querySelectorAll('[data-panel]').forEach(function (panel) {
                    panel.hidden = panel.dataset.panel !== tab.dataset.tab;
                });
                if (tab.dataset.tab === 'history') loadHistory();
            });
        });

        function neighborhoodLabel(courier) {
            return courier.neighborhood
                ? '📍 Vers ' + courier.neighborhood
                : '📍 Quartier en cours de recherche…';
        }

        function markerPopup(courier) {
            var popup = document.createElement('div');
            popup.className = 'courier-live-popup';
            var name = document.createElement('strong');
            name.textContent = courier.name;
            popup.append(name);
            var state = document.createElement('span');
            state.textContent = statusLabel(courier) + (courier.order ? ' · ' + courier.order.code : '');
            popup.append(state);
            var place = document.createElement('span');
            place.className = 'courier-live-place';
            place.textContent = neighborhoodLabel(courier);
            popup.append(place);
            var currentLocation = document.createElement('a');
            currentLocation.href = currentLocationUrl(courier);
            currentLocation.target = '_blank';
            currentLocation.rel = 'noopener noreferrer';
            currentLocation.textContent = 'Voir sa position / le lieu proche sur Google Maps';
            popup.append(currentLocation);
            if (courier.order && courier.order.address) {
                var address = document.createElement('span');
                address.textContent = 'Destination : ' + courier.order.address;
                popup.append(address);
            }
            if (courier.order && courier.order.location_url) {
                var link = document.createElement('a');
                link.href = courier.order.location_url;
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
                link.textContent = 'Ouvrir la destination';
                popup.append(link);
            }
            return popup;
        }

        function renderList(couriers) {
            listElement.replaceChildren();
            if (!couriers.length) {
                var empty = document.createElement('div');
                empty.className = 'courier-live-map-empty';
                empty.textContent = 'Aucune position récente partagée. Les livreurs apparaîtront après avoir accepté le partage.';
                listElement.append(empty);
                return;
            }

            couriers.forEach(function (courier) {
                var card = document.createElement('article');
                card.className = 'courier-live-map-card' + (courier.status === 'available' ? '' : ' ' + courier.status);
                var name = document.createElement('strong');
                name.textContent = courier.name;
                var state = document.createElement('span');
                state.textContent = statusLabel(courier) + (courier.order ? ' · ' + courier.order.code : '');
                var updated = document.createElement('small');
                updated.textContent = 'Position actualisée il y a ' + Math.max(0, Math.floor(courier.age_seconds)) + ' s';
                var currentLocation = document.createElement('a');
                currentLocation.href = currentLocationUrl(courier);
                currentLocation.target = '_blank';
                currentLocation.rel = 'noopener noreferrer';
                currentLocation.textContent = 'Voir sa position / le lieu proche sur Google Maps';
                var place = document.createElement('span');
                place.className = 'courier-live-place';
                place.textContent = neighborhoodLabel(courier);
                card.append(name, state, place, updated, currentLocation, trailButton(courier.id, courier.name));
                if (courier.order && courier.order.address) {
                    var address = document.createElement('span');
                    address.textContent = 'Destination : ' + courier.order.address;
                    card.append(address);
                }
                if (courier.order && courier.order.location_url) {
                    var link = document.createElement('a');
                    link.href = courier.order.location_url;
                    link.target = '_blank';
                    link.rel = 'noopener noreferrer';
                    link.textContent = 'Ouvrir la destination';
                    card.append(link);
                }
                listElement.append(card);
            });
        }

        function render(couriers) {
            var active = new Set();
            var points = [];
            couriers.forEach(function (courier) {
                var id = String(courier.id);
                active.add(id);
                var point = [courier.latitude, courier.longitude];
                points.push(point);
                var marker = markers.get(id);
                if (!marker) {
                    marker = L.marker(point, {icon: markerIcon(courier)}).addTo(map);
                    markers.set(id, marker);
                } else {
                    marker.setLatLng(point);
                    marker.setIcon(markerIcon(courier));
                }
                marker.bindPopup(markerPopup(courier));
            });

            markers.forEach(function (marker, id) {
                if (!active.has(id)) { map.removeLayer(marker); markers.delete(id); }
            });
            if (!fitted && points.length) {
                if (points.length === 1) map.setView(points[0], 15);
                else map.fitBounds(points, {padding: [35, 35], maxZoom: 15});
                fitted = true;
            }

            document.querySelector('[data-stat-total]').textContent = String(couriers.length);
            document.querySelector('[data-stat-route]').textContent = String(couriers.filter(function (item) { return item.status === 'en_route'; }).length);
            document.querySelector('[data-stat-assigned]').textContent = String(couriers.filter(function (item) { return item.status === 'assigned'; }).length);
            document.querySelector('[data-stat-available]').textContent = String(couriers.filter(function (item) { return item.status === 'available'; }).length);
            renderList(couriers);
        }

        async function refresh() {
            try {
                var response = await fetch('{{ route('courier-live-map.positions') }}', {headers: {'Accept':'application/json'}, credentials:'same-origin', cache:'no-store'});
                if (!response.ok) throw new Error('Actualisation indisponible.');
                var data = await response.json();
                render(data.couriers || []);
                updatedElement.textContent = 'Mis à jour à ' + new Date(data.updated_at).toLocaleTimeString('fr-FR', {hour:'2-digit',minute:'2-digit',second:'2-digit'});
            } catch (error) {
                updatedElement.textContent = error.message || 'Impossible de charger les positions.';
            }
        }

        refresh();
        window.setInterval(refresh, 15000);
        window.setTimeout(function () { map.invalidateSize(); }, 250);
    })();
</script>
@endsection
