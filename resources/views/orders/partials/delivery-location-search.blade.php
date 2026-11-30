<div class="delivery-location-search" data-delivery-location-search
     data-address-id="{{ $addressInputId }}"
     data-map-url-id="{{ $mapUrlInputId }}"
     data-country-code="{{ $countryCode ?? 'TG' }}"
     data-country-select-id="{{ $countrySelectId ?? '' }}"
     data-search-url="{{ route('orders.delivery-location-search') }}">
    <small class="delivery-location-search__selection" data-location-selection hidden></small>
    <dialog class="delivery-location-search__dialog" data-location-dialog aria-labelledby="deliveryLocationDialogTitle-{{ $addressInputId }}">
        <div class="delivery-location-search__head">
            <div>
                <span>Adresse de livraison</span>
                <h2 id="deliveryLocationDialogTitle-{{ $addressInputId }}">Choisir le bon emplacement</h2>
            </div>
            <button type="button" data-close-dialog aria-label="Fermer">×</button>
        </div>
        <label class="delivery-location-search__label" for="{{ $addressInputId }}-location-query">Adresse ou repère</label>
        <input type="search" id="{{ $addressInputId }}-location-query" data-location-query autocomplete="off" placeholder="Ville, quartier, rue ou repère…">
        <p class="delivery-location-search__status" data-search-status role="status" aria-live="polite">Saisis une adresse pour rechercher les emplacements proches.</p>
        <div class="delivery-location-search__results" data-search-results></div>
        <small class="delivery-location-search__attribution">Résultats cartographiques © OpenStreetMap contributors · Nominatim</small>
    </dialog>
</div>

<style>
    .delivery-location-search{margin-top:6px}
    .delivery-location-search__selection{display:block;margin-top:6px;color:#526071;font-size:12px;line-height:1.45}
    .delivery-location-search__dialog{width:min(560px,calc(100vw - 28px));max-height:min(82vh,680px);padding:0;border:1px solid #dfe3e9;border-radius:12px;color:#292d38;box-shadow:0 24px 80px #10182840}
    .delivery-location-search__dialog::backdrop{background:#11182780;backdrop-filter:blur(2px)}
    .delivery-location-search__head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;padding:20px 22px 14px;border-bottom:1px solid #edf0f4}
    .delivery-location-search__head span{color:#851b1b;font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
    .delivery-location-search__head h2{margin:4px 0 0;font-size:21px;font-weight:800}
    .delivery-location-search__head button{width:36px;height:36px;border:1px solid #dfe3e9;border-radius:7px;background:#fff;color:#4b5563;font-size:24px;line-height:1;cursor:pointer}
    .delivery-location-search__label{display:block;margin:18px 22px 6px;font-size:13px;font-weight:750}
    .delivery-location-search__dialog input{display:block;width:calc(100% - 44px);min-height:46px;margin:0 22px;padding:10px 12px;border:1px solid #cfd5df;border-radius:7px;font:inherit;font-size:15px;outline:none}
    .delivery-location-search__dialog input:focus{border-color:#851b1b;box-shadow:0 0 0 3px #851b1b18}
    .delivery-location-search__status{margin:10px 22px;color:#6c7585;font-size:13px;line-height:1.45}
    .delivery-location-search__results{display:grid;gap:7px;max-height:44vh;overflow:auto;padding:0 22px 16px}
    .delivery-location-search__result{padding:11px 12px;border:1px solid #e2e6ec;border-radius:7px;background:#fff;color:#303644;text-align:left;font:inherit;font-size:13px;line-height:1.45;cursor:pointer}
    .delivery-location-search__result:hover,.delivery-location-search__result:focus{border-color:#851b1b;background:#fffafa;outline:none}
    .delivery-location-search__attribution{display:block;padding:10px 22px;border-top:1px solid #edf0f4;color:#7a8391;font-size:11px}
    @media(max-width:600px){.delivery-location-search__head{padding:16px}.delivery-location-search__label{margin:16px 16px 6px}.delivery-location-search__dialog input{width:calc(100% - 32px);margin:0 16px}.delivery-location-search__status{margin:10px 16px}.delivery-location-search__results{padding:0 16px 14px}.delivery-location-search__attribution{padding:9px 16px}}
</style>

<script>
    (() => {
        const script = document.currentScript;
        const root = script?.previousElementSibling?.previousElementSibling;
        if (!root?.matches?.('[data-delivery-location-search]') || root.dataset.initialized === '1') return;
        root.dataset.initialized = '1';

        const address = document.getElementById(root.dataset.addressId);
        const mapUrl = document.getElementById(root.dataset.mapUrlId);
        const country = root.dataset.countrySelectId ? document.getElementById(root.dataset.countrySelectId) : null;
        const dialog = root.querySelector('[data-location-dialog]');
        const queryInput = root.querySelector('[data-location-query]');
        const status = root.querySelector('[data-search-status]');
        const results = root.querySelector('[data-search-results]');
        const selection = root.querySelector('[data-location-selection]');
        const closeButton = root.querySelector('[data-close-dialog]');
        let timer = null;
        let request = null;
        let selectedQuery = '';
        let syncingAddress = false;

        const openDialog = () => {
            if (!dialog.open) {
                dialog.showModal();
                window.requestAnimationFrame(() => {
                    queryInput.focus();
                    const end = queryInput.value.length;
                    queryInput.setSelectionRange(end, end);
                });
            }
        };

        const updateAddress = (value) => {
            if (!address || address.value === value) return;
            address.value = value;
            syncingAddress = true;
            address.dispatchEvent(new Event('input', { bubbles: true }));
            address.dispatchEvent(new Event('change', { bubbles: true }));
            syncingAddress = false;
        };

        async function search(value) {
            const query = value.trim();
            if (query.length < 3) {
                status.textContent = 'Saisis au moins trois caractères pour rechercher une adresse.';
                results.replaceChildren();
                return;
            }

            request?.abort();
            request = new AbortController();
            status.textContent = 'Recherche des emplacements…';
            results.replaceChildren();

            try {
                const params = new URLSearchParams({
                    address: query,
                    country_code: country?.value || root.dataset.countryCode || 'TG',
                });
                const response = await fetch(`${root.dataset.searchUrl}?${params}`, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                    signal: request.signal,
                });
                const payload = await response.json();
                if (!response.ok) throw new Error(payload.message || 'La recherche des adresses a échoué.');
                if (queryInput.value.trim() !== query) return;

                if (!payload.results?.length) {
                    status.textContent = 'Aucune adresse trouvée. Ajoute la ville, le quartier ou un repère plus précis.';
                    return;
                }

                status.textContent = 'Choisis l’emplacement qui correspond à l’adresse de livraison :';
                payload.results.forEach((item) => {
                    const option = document.createElement('button');
                    option.type = 'button';
                    option.className = 'delivery-location-search__result';
                    option.textContent = item.label;
                    option.addEventListener('click', () => {
                        if (mapUrl) {
                            mapUrl.value = item.map_url;
                            mapUrl.dispatchEvent(new Event('input', { bubbles: true }));
                            mapUrl.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                        queryInput.value = item.label;
                        updateAddress(item.label);
                        selectedQuery = item.label;
                        selection.textContent = 'Position GPS associée à cette adresse.';
                        selection.hidden = false;
                        dialog.close();
                    });
                    results.append(option);
                });
            } catch (error) {
                if (error.name !== 'AbortError') status.textContent = error.message || 'La recherche cartographique est momentanément indisponible.';
            }
        }

        function queueSearch(value, shouldOpen) {
            window.clearTimeout(timer);
            queryInput.value = value;
            if (selectedQuery && value.trim() !== selectedQuery) {
                selectedQuery = '';
                if (mapUrl) mapUrl.value = '';
                selection.hidden = true;
            }
            if (shouldOpen) openDialog();
            timer = window.setTimeout(() => search(value), 700);
        }

        address?.addEventListener('input', () => {
            if (!syncingAddress) queueSearch(address.value, true);
        });
        queryInput.addEventListener('input', () => {
            updateAddress(queryInput.value);
            queueSearch(queryInput.value, true);
        });
        country?.addEventListener('change', () => {
            if (dialog.open) queueSearch(queryInput.value, true);
        });
        closeButton.addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });
        dialog.addEventListener('close', () => request?.abort());
    })();
</script>
