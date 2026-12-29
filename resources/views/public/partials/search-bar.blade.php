<form id="directory-search" method="GET" action="{{ route('search') }}" class="s-search" role="search" aria-label="Search local businesses">
    <div class="s-search-row">
        <div class="s-search-field hc-search-field">
            <label for="hc-location-city">Where</label>
            <select id="hc-location-city" name="city" class="form-select hc-city-select" data-placeholder="All of India">
                <option value="">All of India</option>
                @foreach ($cities ?? collect() as $cityOption)
                    <option value="{{ $cityOption->slug }}" @selected(($filters['city'] ?? request('city')) === $cityOption->slug)>
                        {{ $cityOption->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="s-search-field s-search-what">
            <label for="hc-search-input">What</label>
            <input
                type="search"
                id="hc-search-input"
                name="q"
                value="{{ $filters['q'] ?? request('q') }}"
                placeholder="{{ $searchPlaceholder ?? 'Business, service or PIN code' }}"
                autocomplete="off"
                aria-autocomplete="list"
                aria-controls="hc-suggestions-list"
            >
            <div id="hc-suggestions-list" class="list-group shadow hc-suggestions-menu d-none" role="listbox"></div>
        </div>

        <button type="submit" class="s-btn s-search-submit"><i class="bi bi-search" aria-hidden="true"></i> Search</button>
    </div>

    <div class="s-search-options">
        <label class="s-check"><input type="checkbox" id="hc-verified-filter" name="verified" value="1" @checked(! empty($filters['verified']))> Verified only</label>
        <label class="s-check"><input type="checkbox" id="hc-premium-filter" name="premium" value="1" @checked(! empty($filters['premium']))> Premium only</label>
        <input type="hidden" name="location_consent" id="hc-location-consent" value="{{ ! empty($filters['location_consent']) ? '1' : '0' }}">
        <input type="hidden" name="lat" id="hc-lat" value="">
        <input type="hidden" name="lng" id="hc-lng" value="">
        <button type="button" id="hc-near-me-btn" class="s-link"><i class="bi bi-crosshair" aria-hidden="true"></i> Use my location</button>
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
            placeholder: citySelect.dataset.placeholder || 'All of India',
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

        ['click', 'focusin'].forEach((type) => document.addEventListener(type, (event) => {
            if (!input.contains(event.target) && !menu.contains(event.target)) {
                hideMenu();
            }
        }));
    }

    if (nearMeBtn && navigator.geolocation) {
        nearMeBtn.addEventListener('click', () => {
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    consentInput.value = '1';
                    latInput.value = position.coords.latitude.toFixed(6);
                    lngInput.value = position.coords.longitude.toFixed(6);
                    nearMeBtn.innerHTML = '<i class="bi bi-check-circle-fill "></i> Using your location';
                },
                () => {
                    consentInput.value = '0';
                    latInput.value = '';
                    lngInput.value = '';
                    nearMeBtn.textContent = 'Location access was declined';
                }
            );
        });
    }
})();
</script>
@endpush
