<section class="hc-home-hero" id="home-search" data-time="day" aria-labelledby="home-title">
    {{-- Set before first paint so evening visitors never see a flash of daylight. --}}
    <script>
        (() => {
            const hour = new Date().getHours();
            document.getElementById('home-search').dataset.time = hour >= 18 || hour < 6 ? 'night' : 'day';
        })();
    </script>

    <div class="hc-sky" aria-hidden="true">
        <span class="hc-sky-night"></span>
        <span class="hc-moon"></span>
        <span class="hc-clouds"></span>
        <span class="hc-sun"></span>
    </div>

    <div class="hc-home-shell hc-hero-copy">
        <p class="hc-nameplate">
            <span>Local businesses in</span>
            <strong id="hero-city" aria-live="polite">All India</strong>
        </p>
        <h1 id="home-title"><span class="hc-hero-line"><span>The right local business</span></span> <span class="hc-hero-line"><span>is just around the corner.</span></span></h1>

        <div class="hc-home-search">
            @include('public.partials.search-bar', ['cities' => $popularCities, 'searchPlaceholder' => 'Business, service, or PIN code'])
        </div>
        <div class="hc-home-queries">
            <span>Popular searches</span>
            @foreach (['AC repair', 'Dental clinic', 'Restaurants', 'Legal services'] as $query)
                <a href="{{ route('search', ['q' => $query]) }}">{{ $query }}</a>
            @endforeach
        </div>
    </div>

    <div class="hc-street">
        <svg class="hc-skyline" viewBox="0 0 1440 300" preserveAspectRatio="xMidYMax slice" aria-hidden="true">
            <path d="M0 300V170h70v-40h60v60h50V96h16V70h8v26h16v94h60v-60q0-34 34-40V74h4v16q34 6 34 40v60h50V120h80v70h40l14-60 10-34 8-26 4-20 4 20 8 26 10 34 14 60h50v-50h70v-60h50v110h44v-64h20q0-60 60-72V52h4v22q60 12 60 72h20v64h50V90h76v100h40v-70h64v70h40l12-54 10-32 8-24 4-20 4 20 8 24 10 32 12 54h40V110h20V84h40v26h20v80h56v-40h70V300Z"/>
        </svg>

        @if ($popularCategories->isNotEmpty())
            <nav class="hc-shops" aria-label="Explore by category">
                @foreach ($popularCategories as $category)
                    <a class="hc-shop" href="{{ route('category.show', $category->slug) }}" style="--i: {{ $loop->index }}">
                        <span class="hc-shop-floor" aria-hidden="true"><span></span><span></span><span></span></span>
                        <strong class="hc-shop-sign">{{ $category->name }}</strong>
                        <span class="hc-shop-awning" aria-hidden="true"></span>
                        <span class="hc-shop-front">
                            <span class="hc-shop-inside">
                                <i class="bi {{ $category->icon_class ?: 'bi-shop' }}" aria-hidden="true"></i>
                                <small>{{ number_format($category->published_businesses_count) }} {{ Str::plural('listing', $category->published_businesses_count) }}</small>
                            </span>
                            <span class="hc-shop-shutter" aria-hidden="true"></span>
                        </span>
                    </a>
                @endforeach
            </nav>
        @endif

        <div class="hc-road" role="group" tabindex="0" aria-label="Animated storefront scene. Hover to pause or click to toggle motion." title="Hover to pause or click to toggle motion">
            <svg class="hc-vehicle hc-scooter" viewBox="0 0 84 78" aria-hidden="true">
                <path class="hc-beam" d="M10 38-40 30V66Z"/>
                <rect x="50" y="16" width="26" height="24" rx="3" fill="#e2553d"/><path d="M50 26h26" stroke="#fff" stroke-width="3"/>
                <path d="M14 32 22 62H34L38 48H74Q78 60 66 62H30" fill="#7fd0c0"/><path d="M8 30h12" stroke="#152e46" stroke-width="4" stroke-linecap="round"/>
                <path d="M36 46 34 60H26" fill="none" stroke="#152e46" stroke-width="6" stroke-linejoin="round"/>
                <path d="M34 22h12l4 26H34Z" fill="#175a92"/><path d="M38 27 18 33" stroke="#175a92" stroke-width="6" stroke-linecap="round"/>
                <circle cx="39" cy="12" r="9" fill="#ffce32"/><path d="M29 12h9v6h-7Z" fill="#152e46"/>
                <g fill="#0b1726" stroke="#8fa3b5" stroke-width="3"><circle cx="18" cy="66" r="9"/><circle cx="66" cy="66" r="9"/></g>
            </svg>
            <svg class="hc-vehicle hc-rickshaw" viewBox="0 0 120 84" aria-hidden="true">
                <path class="hc-beam" d="M108 52 172 40V80Z"/>
                <path d="M12 42Q10 10 36 8H76Q90 9 98 42Z" fill="#ffce32"/>
                <path d="M8 40H98L108 50Q114 64 104 68H16Q6 68 6 56Z" fill="#1f7a53"/>
                <path d="M30 18H56V54H30Z" fill="#12263b"/><path d="M34 40H56V54H34Z" fill="#8c4a35"/>
                <path d="M63 18H76Q84 20 90 42H63Z" fill="#cfe8f5"/><circle cx="73" cy="29" r="6" fill="#7a4a30"/><path d="M65 42q0-8 8-8t8 8Z" fill="#c98a3c"/>
                <path d="M8 46H102" stroke="#ffce32" stroke-width="3"/><circle cx="107" cy="54" r="4" fill="#fff3c4"/>
                <g fill="#0b1726" stroke="#8fa3b5" stroke-width="3"><circle cx="26" cy="70" r="10"/><circle cx="94" cy="70" r="10"/></g>
            </svg>
            <div class="hc-scene-controls">
                <button type="button" id="hero-time"><i class="bi bi-moon-stars" aria-hidden="true"></i> <span>Night view</span></button>
            </div>
        </div>
    </div>
</section>

@push('scripts')
    <script>
        (() => {
            const hero = document.getElementById('home-search');
            const timeButton = document.getElementById('hero-time');
            const setButton = (button, icon, label) => {
                button.querySelector('i').className = `bi ${icon}`;
                button.querySelector('span').textContent = label;
            };

            const showTime = (time) => {
                hero.dataset.time = time;
                const night = time === 'night';
                setButton(timeButton, night ? 'bi-sun' : 'bi-moon-stars', night ? 'Day view' : 'Night view');
            };
            showTime(hero.dataset.time);
            timeButton.addEventListener('click', () => showTime(hero.dataset.time === 'night' ? 'day' : 'night'));

            let paused = false;
            const road = hero.querySelector('.hc-road');
            const toggleMotion = () => {
                paused = !paused;
                hero.classList.toggle('is-click-paused', paused);
                road.setAttribute('aria-label', `${paused ? 'Paused' : 'Animated'} storefront scene. Hover to pause or click to ${paused ? 'resume' : 'pause'} motion.`);
            };
            road.addEventListener('click', (event) => {
                if (event.target.closest('button, a, input, select, textarea')) return;
                toggleMotion();
            });
            road.addEventListener('keydown', (event) => {
                if (event.key !== 'Enter' && event.key !== ' ') return;
                if (event.target.closest('button, a, input, select, textarea')) return;
                event.preventDefault();
                toggleMotion();
            });

            // Nothing needs to animate while the hero is scrolled out of view.
            new IntersectionObserver(([entry]) => hero.classList.toggle('is-offscreen', !entry.isIntersecting)).observe(hero);

            const city = document.getElementById('hc-location-city');
            const plate = document.getElementById('hero-city');
            const showCity = () => {
                const name = city.value ? city.selectedOptions[0].textContent.trim() : 'All India';
                if (plate.textContent === name) return;
                plate.textContent = name;
                plate.classList.remove('is-flipping');
                void plate.offsetWidth;
                plate.classList.add('is-flipping');
            };
            // Select2 reports changes through jQuery, not native events.
            window.jQuery ? jQuery(city).on('change', showCity) : city.addEventListener('change', showCity);
            showCity();

            if (matchMedia('(hover: hover) and (prefers-reduced-motion: no-preference)').matches) {
                let frame = 0;
                hero.addEventListener('pointermove', (event) => {
                    if (paused || hero.matches(':hover') || frame) return;
                    frame = requestAnimationFrame(() => {
                        frame = 0;
                        hero.style.setProperty('--look', (event.clientX / innerWidth - .5).toFixed(3));
                    });
                });
            }
        })();
    </script>
@endpush
