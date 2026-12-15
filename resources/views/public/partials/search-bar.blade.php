<form method="GET" action="{{ route('search') }}" class="hc-search-form bg-white text-dark p-3 rounded-3 shadow" role="search" aria-label="Search local businesses">
    <div class="row g-2 align-items-stretch">
        <div class="col-12 col-md-4">
            <label for="hc-location-city" class="visually-hidden">Select City</label>
            <div class="hc-search-field">
                <i class="bi bi-geo-alt-fill hc-search-field-icon" aria-hidden="true"></i>
                <select id="hc-location-city" name="city" class="form-select form-select-lg hc-city-select" data-placeholder="All India Cities">
                <option value="">All India Cities</option>
                @foreach ($cities ?? collect() as $cityOption)
                    <option value="{{ $cityOption->slug }}" @selected(($filters['city'] ?? request('city')) === $cityOption->slug)>
                        {{ $cityOption->name }}
                    </option>
                @endforeach
                </select>
            </div>
        </div>

        <div class="col-12 col-md-5 position-relative">
            <label for="hc-search-input" class="visually-hidden">Search businesses, categories, services, or pincodes</label>
            <div class="hc-search-field">
                <i class="bi bi-search hc-search-field-icon" aria-hidden="true"></i>
                <input
                type="search"
                id="hc-search-input"
                name="q"
                value="{{ $filters['q'] ?? request('q') }}"
                class="form-control form-control-lg"
                placeholder="Search businesses, services, categories, or 6-digit PIN..."
                autocomplete="off"
                aria-autocomplete="list"
                aria-controls="hc-suggestions-list"
                >
            </div>
            <div id="hc-suggestions-list" class="list-group position-absolute w-100 shadow hc-suggestions-menu d-none mt-1" role="listbox"></div>
        </div>

        <div class="col-12 col-md-3 d-grid">
            <button type="submit" class="btn btn-warning btn-lg fw-semibold hc-search-submit">
                Search <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
            </button>
        </div>
    </div>

    <div class="hc-search-options d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2 pt-2 border-top small">
        <div class="d-flex flex-wrap align-items-center gap-3">
            <div class="form-check form-check-inline mb-0">
                <input class="form-check-input" type="checkbox" id="hc-verified-filter" name="verified" value="1" @checked(! empty($filters['verified']))>
                <label class="form-check-label" for="hc-verified-filter">Verified only</label>
            </div>
            <div class="form-check form-check-inline mb-0">
                <input class="form-check-input" type="checkbox" id="hc-premium-filter" name="premium" value="1" @checked(! empty($filters['premium']))>
                <label class="form-check-label" for="hc-premium-filter">Premium listings</label>
            </div>
        </div>

        <div>
            <input type="hidden" name="location_consent" id="hc-location-consent" value="{{ ! empty($filters['location_consent']) ? '1' : '0' }}">
            <input type="hidden" name="lat" id="hc-lat" value="">
            <input type="hidden" name="lng" id="hc-lng" value="">
            <button type="button" id="hc-near-me-btn" class="btn btn-link btn-sm text-decoration-none p-0">
                <i class="bi bi-crosshair me-1" aria-hidden="true"></i>Use my location (with consent)
            </button>
        </div>
    </div>
</form>

@push('scripts')
<script>
(() => {
    const citySelect = document.getElementById('hc-location-city');
    const input = document.getElementById('hc-search-input');
    const menu = document.getElementById('hc-suggestions-list');
    const nearMeBtn = document.getElementById('hc-near-me-btn');
    const consentInput = document.getElementById('hc-location-consent');
    const latInput = document.getElementById('hc-lat');
    const lngInput = document.getElementById('hc-lng');

    if (citySelect && window.jQuery && jQuery.fn.select2) {
        jQuery(citySelect).select2({
            width: '100%',
            placeholder: citySelect.dataset.placeholder || 'All India Cities',
            allowClear: true,
            minimumResultsForSearch: 0,
        });
    }

    if (input && menu) {
        let timer = null;
        let activeController = null;

        const hideMenu = () => {
            menu.classList.add('d-none');
            menu.innerHTML = '';
        };

        input.addEventListener('input', () => {
            clearTimeout(timer);
            const term = input.value.trim();
            if (term.length < 2) {
                hideMenu();
                return;
            }

            timer = setTimeout(async () => {
                if (activeController) activeController.abort();
                activeController = new AbortController();

                try {
                    const response = await fetch(`{{ route('search.suggestions') }}?q=${encodeURIComponent(term)}`, {
                        headers: { 'Accept': 'application/json' },
                        signal: activeController.signal
                    });
                    if (!response.ok) return hideMenu();

                    const payload = await response.json();
                    const items = [
                        ...(payload.groups?.categories || []),
                        ...(payload.groups?.locations || []),
                        ...(payload.groups?.services || []),
                        ...(payload.groups?.businesses || []),
                    ];

                    if (!items.length) return hideMenu();

                    menu.innerHTML = '';
                    items.forEach((item) => {
                        const a = document.createElement('a');
                        a.href = item.url;
                        a.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center';
                        a.setAttribute('role', 'option');

                        const left = document.createElement('div');
                        const title = document.createElement('div');
                        title.className = 'fw-semibold small';
                        title.textContent = item.label;
                        const sub = document.createElement('div');
                        sub.className = 'text-muted';
                        sub.style.fontSize = '0.75rem';
                        sub.textContent = item.subtitle;
                        left.appendChild(title);
                        left.appendChild(sub);

                        const badge = document.createElement('span');
                        badge.className = 'badge text-bg-light border text-secondary';
                        badge.textContent = item.type;

                        a.appendChild(left);
                        a.appendChild(badge);
                        menu.appendChild(a);
                    });

                    menu.classList.remove('d-none');
                } catch (e) {
                    if (e.name !== 'AbortError') hideMenu();
                }
            }, 250);
        });

        document.addEventListener('click', (event) => {
            if (!input.contains(event.target) && !menu.contains(event.target)) {
                hideMenu();
            }
        });
    }

    if (nearMeBtn && navigator.geolocation) {
        nearMeBtn.addEventListener('click', () => {
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    consentInput.value = '1';
                    latInput.value = position.coords.latitude.toFixed(6);
                    lngInput.value = position.coords.longitude.toFixed(6);
                    nearMeBtn.innerHTML = '<i class="bi bi-check-circle-fill text-success me-1"></i>Location consent granted';
                },
                () => {
                    consentInput.value = '0';
                    latInput.value = '';
                    lngInput.value = '';
                    nearMeBtn.textContent = 'Location access declined';
                }
            );
        });
    }
})();
</script>
@endpush
