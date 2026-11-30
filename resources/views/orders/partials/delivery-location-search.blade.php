<div class="delivery-location-search" data-delivery-location-search
     data-address-id="{{ $addressInputId }}"
     data-map-url-id="{{ $mapUrlInputId }}"
     data-country-code="{{ $countryCode ?? 'TG' }}"
     data-country-select-id="{{ $countrySelectId ?? '' }}"
     data-search-url="{{ route('orders.delivery-location-search') }}">
    <button type="button" class="delivery-location-search__button" data-search-button>
        <span aria-hidden="true">⌖</span> Rechercher cette adresse sur la carte
    </button>
    <small class="delivery-location-search__hint">La recherche envoie l’adresse à OpenStreetMap. Choisis le bon résultat : un quartier seul peut désigner un point approximatif.</small>
    <div class="delivery-location-search__status" data-search-status role="status" aria-live="polite"></div>
    <div class="delivery-location-search__results" data-search-results></div>
</div>

<style>
    .delivery-location-search { margin-top:8px; }
    .delivery-location-search__button { display:inline-flex; align-items:center; gap:8px; min-height:40px; padding:8px 13px; border:1px solid #851b1b; border-radius:7px; background:#fff; color:#851b1b; font:inherit; font-size:14px; font-weight:700; cursor:pointer; }
    .delivery-location-search__button:hover { background:#fff7f5; }
    .delivery-location-search__button:disabled { opacity:.6; cursor:wait; }
    .delivery-location-search__hint { display:block; margin-top:7px; color:#747b89; line-height:1.45; }
    .delivery-location-search__status { margin-top:7px; color:#505867; font-size:13px; }
    .delivery-location-search__results { display:grid; gap:6px; margin-top:8px; }
    .delivery-location-search__result { padding:9px 11px; border:1px solid #e3e6ec; border-radius:6px; background:#fff; color:#303644; text-align:left; font:inherit; font-size:13px; cursor:pointer; }
    .delivery-location-search__result:hover { border-color:#851b1b; background:#fffafa; }
    .delivery-location-search__attribution { color:#747b89; font-size:11px; }
    @media(max-width:600px) { .delivery-location-search__button { width:100%; justify-content:center; } }
</style>

<script>
    (() => {
        const root = document.currentScript.previousElementSibling?.previousElementSibling?.previousElementSibling;
        const searchRoot = root?.matches?.('[data-delivery-location-search]') ? root : document.querySelector('[data-delivery-location-search]:not([data-initialized])');
        if (!searchRoot || searchRoot.dataset.initialized === '1') return;
        searchRoot.dataset.initialized = '1';

        const button = searchRoot.querySelector('[data-search-button]');
        const status = searchRoot.querySelector('[data-search-status]');
        const resultsBox = searchRoot.querySelector('[data-search-results]');

        button.addEventListener('click', async () => {
            const addressInput = document.getElementById(searchRoot.dataset.addressId);
            const mapUrlInput = document.getElementById(searchRoot.dataset.mapUrlId);
            const countrySelect = searchRoot.dataset.countrySelectId ? document.getElementById(searchRoot.dataset.countrySelectId) : null;
            const address = addressInput?.value?.trim() || '';

            resultsBox.replaceChildren();
            if (address.length < 3) {
                status.textContent = 'Saisis au moins trois caractères dans l’adresse avant la recherche.';
                return;
            }

            button.disabled = true;
            status.textContent = 'Recherche des lieux correspondants…';

            try {
                const query = new URLSearchParams({ address, country_code: countrySelect?.value || searchRoot.dataset.countryCode || 'TG' });
                const response = await fetch(`${searchRoot.dataset.searchUrl}?${query}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                const payload = await response.json();
                if (!response.ok) throw new Error(payload.message || 'La recherche a échoué.');

                if (!payload.results?.length) {
                    status.textContent = 'Aucun lieu trouvé. Ajoute la ville ou un repère plus précis, ou colle le lien Maps partagé par la cliente.';
                    return;
                }

                status.textContent = 'Choisis le résultat qui correspond à l’adresse de livraison :';
                payload.results.forEach((result) => {
                    const option = document.createElement('button');
                    option.type = 'button';
                    option.className = 'delivery-location-search__result';
                    option.textContent = result.label;
                    option.addEventListener('click', () => {
                        mapUrlInput.value = result.map_url;
                        mapUrlInput.dispatchEvent(new Event('input', { bubbles: true }));
                        mapUrlInput.dispatchEvent(new Event('change', { bubbles: true }));
                        status.textContent = 'Position ajoutée. Vérifie qu’elle correspond bien à la cliente avant d’enregistrer.';
                        resultsBox.replaceChildren();
                    });
                    resultsBox.append(option);
                });

                const attribution = document.createElement('small');
                attribution.className = 'delivery-location-search__attribution';
                attribution.textContent = payload.attribution || '© OpenStreetMap contributors';
                resultsBox.append(attribution);
            } catch (error) {
                status.textContent = error.message || 'La recherche cartographique est momentanément indisponible.';
            } finally {
                button.disabled = false;
            }
        });
    })();
</script>
