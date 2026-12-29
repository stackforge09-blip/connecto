<div class="s-micro t-{{ $extras['theme'] }}">
<nav class="s-micro-nav" aria-label="{{ $business->name }}">
    <div class="s-wrap">
        <strong>{{ $business->name }}</strong>
        <div>
            <a href="#overview">About</a>
            @if ($services->isNotEmpty())<a href="#services">Services</a>@endif
            @if ($products->isNotEmpty())<a href="#products">Products</a>@endif
            @if ($photos->count() > 1)<a href="#photos">Photos</a>@endif
            @if ($extras['faqs'])<a href="#faqs">Questions</a>@endif
            <a href="#contact">Contact</a>
        </div>
        <a class="s-btn s-btn-sun" href="#inquiry">Send an inquiry</a>
    </div>
</nav>
<header class="s-biz-hero">
    <div class="s-wrap {{ $photos->isEmpty() && ! $categoryPhoto ? 'is-plain' : '' }}">
        <div>
            <nav aria-label="Breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    @if ($business->city)
                        <li class="breadcrumb-item"><a href="{{ route('location.city', ['state' => $business->state->slug, 'city' => $business->city->slug]) }}">{{ $business->city->name }}</a></li>
                    @endif
                    @if ($business->primaryCategory)
                        <li class="breadcrumb-item"><a href="{{ route('category.show', $business->primaryCategory->slug) }}">{{ $business->primaryCategory->name }}</a></li>
                    @endif
                </ol>
            </nav>
            @if ($business->logo_path)
                <img class="s-biz-logo" src="{{ Storage::url($business->logo_path) }}" alt="{{ $business->name }} logo">
            @endif
            <h1>{{ $business->name }}</h1>
            @if ($business->tagline)
                <p class="s-biz-tagline">{{ $business->tagline }}</p>
            @endif
            <p class="s-biz-meta">
                @if ($business->total_reviews > 0)
                    <span><b class="s-biz-score"><i class="bi bi-star-fill" aria-hidden="true"></i><span class="visually-hidden">Rated</span> {{ number_format((float) $business->average_rating, 1) }}</b> {{ number_format($business->total_reviews) }} {{ Str::plural('rating', $business->total_reviews) }}</span>
                @endif
                @if ($isVerified)
                    <span><i class="bi bi-patch-check-fill" aria-hidden="true"></i> Verified</span>
                @endif
                <span><i class="bi bi-gem" aria-hidden="true"></i> Premium</span>
                <span><i class="bi bi-geo-alt-fill" aria-hidden="true"></i> {{ collect([$locality, $business->city?->name])->filter()->unique()->implode(', ') }}</span>
            </p>
        </div>
        @if ($photos->isNotEmpty() || $categoryPhoto)
            <figure class="s-biz-photo">
                <div>
                    <img src="{{ $photos->first()['src'] ?? $categoryPhoto }}" alt="{{ $photos->first()['alt'] ?? '' }}">
                </div>
                @if ($categoryPhoto)
                    {{-- Not this business's own photo, so say so. --}}
                    <figcaption>Category photo. No own photos yet.</figcaption>
                @endif
            </figure>
        @endif
    </div>
</header>

<div class="s-wrap">
    <div class="s-strip" id="biz-actions">
        <a class="is-call" href="{{ $callUrl }}" rel="nofollow"><i class="bi bi-telephone-fill" aria-hidden="true"></i><span><strong>Call now</strong>{{ $phone }}</span></a>
        <a class="is-chat" href="{{ $chatUrl }}" rel="nofollow"><i class="bi bi-whatsapp" aria-hidden="true"></i><span><strong>WhatsApp</strong>Start a chat</span></a>
        <a href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-sign-turn-right-fill" aria-hidden="true"></i><span><strong>Directions</strong>Open in Maps</span></a>
        <a href="{{ route('business.card', $publicSlug) }}"><i class="bi bi-person-vcard-fill" aria-hidden="true"></i><span><strong>Save contact</strong>Add to your phone</span></a>
    </div>
</div>

@if ($extras['offer'])
    <div class="s-wrap">
        <section class="s-offer" aria-labelledby="offer-title">
            <i class="bi bi-tag-fill" aria-hidden="true"></i>
            <div>
                <h2 id="offer-title">{{ $extras['offer']['title'] }}</h2>
                @if ($extras['offer']['details'])<p>{{ $extras['offer']['details'] }}</p>@endif
            </div>
            @if ($extras['offer']['ends_on'])<p class="s-offer-end">Ends {{ $extras['offer']['ends_on']->format('j M Y') }}</p>@endif
            <button class="s-btn" type="button" aria-pressed="false" data-pick="Offer: {{ $extras['offer']['title'] }}"><i class="bi bi-plus-lg" aria-hidden="true"></i><span data-label>Add</span><span class="visually-hidden"> this offer to your inquiry</span></button>
        </section>
    </div>
@endif

<div class="s-wrap s-biz-grid">
    <div class="s-biz-main">
        <section id="overview" class="s-overview">
            <p class="s-section-kicker">About</p>
            <h2>{{ $business->name }}</h2>
            <p class="s-lead">{{ $business->description ?: 'Local business listed on HelpConnect.' }}</p>
            @if ($business->established_year)
                <p>Established in {{ $business->established_year }}.</p>
            @endif
        </section>

        @if ($extras['highlights'])
            <section id="highlights">
                <h2>Why people choose us</h2>
                <ul class="s-perks">
                    @foreach ($extras['highlights'] as $highlight)
                        <li><i class="bi bi-check-lg" aria-hidden="true"></i>{{ $highlight }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        @foreach (['services' => ['Services and prices', $services], 'products' => ['Products', $products]] as $key => [$heading, $items])
            @if ($items->isNotEmpty())
                <section id="{{ $key }}">
                    <h2>{{ $heading }}</h2>
                    @if ($key === 'services' || $services->isEmpty())
                        <p class="s-pick-hint">Pick what you need and we’ll add it to your inquiry.</p>
                    @endif
                    <ul class="s-picks">
                        @foreach ($items as $item)
                            {{-- "X by Business." and "X available at Business." only repeat what the page already says. --}}
                            @php $blurb = in_array($item->short_description, [$item->name.' by '.$business->name.'.', $item->name.' available at '.$business->name.'.'], true) ? null : $item->short_description; @endphp
                            <li>
                                @if ($item->image_path)
                                    <img src="{{ Storage::url($item->image_path) }}" alt="" loading="lazy">
                                @endif
                                <div>
                                    <h3>{{ $item->name }}</h3>
                                    @if ($blurb)<p>{{ $blurb }}</p>@endif
                                    @if ($item->duration_minutes)<p><i class="bi bi-clock" aria-hidden="true"></i> {{ $item->duration_minutes }} min</p>@endif
                                </div>
                                <strong>{{ $item->formattedPrice() }}@if ($item->unit)<small> / {{ $item->unit }}</small>@endif</strong>
                                <button type="button" aria-pressed="false" data-pick="{{ $item->name }}" data-price="{{ $item->formattedPrice() }}"><i class="bi bi-plus-lg" aria-hidden="true"></i><span data-label>Add</span><span class="visually-hidden"> {{ $item->name }} to your inquiry</span></button>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @endforeach

        @if ($photos->count() > 1)
            <section id="photos">
                <h2>Photos</h2>
                <div class="s-shots">
                    @foreach ($photos as $photo)
                        <button type="button" data-shot aria-label="Open photo {{ $loop->iteration }} of {{ $photos->count() }}"><img src="{{ $photo['src'] }}" alt="{{ $photo['alt'] }}" loading="lazy"></button>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($extras['faqs'])
            <section id="faqs">
                <h2>Common questions</h2>
                <div class="s-faqs">
                    @foreach ($extras['faqs'] as $faq)
                        <details><summary>{{ $faq['question'] }}</summary><p>{{ $faq['answer'] }}</p></details>
                    @endforeach
                </div>
            </section>
        @endif

        <section id="contact">
            <h2>{{ $business->upi_id || $upiQr ? 'Visit or pay' : 'Visit' }}</h2>
            <div class="s-visit">
                <div class="s-visit-place">
                    <i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
                    <div>
                        <h3>Address</h3>
                        <p>{{ $address }}</p>
                        <a class="s-link" href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer">Get directions</a>
                    </div>
                    @if ($business->email || $business->website_url || $extras['socials'])
                        <div>
                            <h3>Online</h3>
                            @if ($business->email)<a class="s-link" href="mailto:{{ $business->email }}">{{ $business->email }}</a>@endif
                            @if ($business->website_url)<a class="s-link" href="{{ $business->website_url }}" target="_blank" rel="noopener noreferrer">Visit website</a>@endif
                            @foreach ($extras['socials'] as $network => $url)<a class="s-link" href="{{ $url }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-{{ $network }}" aria-hidden="true"></i> {{ \App\Support\MicrositeExtras::SOCIALS[$network] ?? 'Social' }}</a>@endforeach
                        </div>
                    @endif
                </div>
                @if ($business->business_hours)
                    <div>
                        <h3>Business hours</h3>
                        <dl class="s-hours">
                            @foreach ($business->business_hours as $day => $hours)
                                <div @class(['is-today' => strtolower($day) === $today])><dt>{{ ucfirst(str_replace('_', ' ', $day)) }}</dt><dd>{{ $hours }}</dd></div>
                            @endforeach
                        </dl>
                    </div>
                @endif
                @if ($business->upi_id || $upiQr)
                    <div class="s-code">
                        @if ($upiQr)
                            <img src="{{ $upiQrService->imageUrl($upiQr->upi_uri) }}" alt="UPI payment QR code for {{ $business->name }}" width="136" height="136" loading="lazy">
                        @endif
                        <div>
                            <h3>UPI payment QR code</h3>
                            <p>Pay {{ $business->upi_display_name ?: $business->name }}</p>
                            @if ($business->upi_id)
                                <button class="s-link" type="button" data-copy="{{ $business->upi_id }}" hidden>Copy UPI ID</button>
                            @endif
                        </div>
                        <p class="s-qr-note">{{ $business->upi_id }}@if ($upiQr)<br>This QR code does not prove that a payment succeeded.@endif</p>
                    </div>
                @endif
                <div class="s-code" id="whatsapp">
                    <img src="{{ $upiQrService->imageUrl($whatsappUrl) }}" alt="QR code to chat with {{ $business->name }} on WhatsApp" width="136" height="136" loading="lazy">
                    <div>
                        <h3>Chat on WhatsApp</h3>
                        <p>Scan this code with your phone to start a chat.</p>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <aside>
        <section id="inquiry" class="s-ask">
            <h2>Send an inquiry</h2>
            <p>Your message goes straight to {{ $business->name }}.</p>
            <p class="s-ask-picked" id="picked" role="status" hidden></p>
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0 ps-3">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            <form method="POST" action="{{ route('business.inquiries.store', $publicSlug) }}">
                @csrf
                <div class="d-none"><label>Website</label><input name="website" tabindex="-1" autocomplete="off"></div>
                <input type="hidden" name="source_url" value="{{ url()->current() }}">
                <div><label for="sender_name">Your name</label><input id="sender_name" name="sender_name" autocomplete="name" maxlength="120" class="form-control" value="{{ old('sender_name') }}" required></div>
                <div><label for="sender_phone">Indian mobile number</label><input id="sender_phone" name="sender_phone" type="tel" autocomplete="tel" class="form-control" value="{{ old('sender_phone') }}" required></div>
                <div><label for="sender_email">Email (optional)</label><input id="sender_email" name="sender_email" type="email" autocomplete="email" maxlength="150" class="form-control" value="{{ old('sender_email') }}"></div>
                <div><label for="subject">Subject</label><input id="subject" name="subject" maxlength="200" class="form-control" value="{{ old('subject') }}" required></div>
                <div><label for="message">Message</label><textarea id="message" name="message" maxlength="3000" class="form-control" rows="3" required>{{ old('message') }}</textarea></div>
                <fieldset>
                    <legend>How should they reply?</legend>
                    <div class="s-reply">
                        @foreach (['phone' => 'Phone', 'whatsapp' => 'WhatsApp', 'email' => 'Email'] as $value => $label)
                            <label><input type="radio" name="preferred_contact_method" value="{{ $value }}" @checked(old('preferred_contact_method') === $value) required><span>{{ $label }}</span></label>
                        @endforeach
                    </div>
                </fieldset>
                <label class="s-consent"><input type="checkbox" name="consent" value="1" required><span>I consent to this business receiving my details to respond to this inquiry.</span></label>
                <button class="s-btn s-btn-sun s-btn-wide">Send inquiry</button>
            </form>
        </section>
    </aside>
</div>

@if ($photos->count() > 1)
    <dialog class="s-viewer" id="shot-viewer" aria-label="Photos of {{ $business->name }}">
        <button type="button" data-close aria-label="Close"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
        <button type="button" data-step="-1" aria-label="Previous photo"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
        <img src="" alt="">
        <button type="button" data-step="1" aria-label="Next photo"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
    </dialog>
@endif
</div>

@push('scripts')
<script>
(() => {
    // Photos open full size.
    const viewer = document.getElementById('shot-viewer');
    const large = viewer?.querySelector('img');
    const shots = [...document.querySelectorAll('[data-shot] img')];
    let at = 0;
    const open = (index) => {
        at = (index + shots.length) % shots.length;
        large.src = shots[at].src;
        large.alt = shots[at].alt;
        if (!viewer.open) viewer.showModal();
    };
    shots.forEach((shot, index) => shot.parentElement.addEventListener('click', () => open(index)));
    viewer?.addEventListener('click', (event) => {
        const step = event.target.closest('[data-step]');
        if (step) open(at + Number(step.dataset.step));
        else if (event.target !== large) viewer.close();
    });
    viewer?.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowRight') open(at + 1);
        if (event.key === 'ArrowLeft') open(at - 1);
    });

    // Picked services and products fill in the inquiry, but never overwrite what the visitor typed.
    const picks = [...document.querySelectorAll('[data-pick]')];
    const subject = document.getElementById('subject');
    const message = document.getElementById('message');
    const picked = document.getElementById('picked');
    const filled = { subject: '', message: '' };
    const fill = (field, text) => {
        if (field.value !== '' && field.value !== filled[field.id]) return;
        field.value = filled[field.id] = text;
    };
    picks.forEach((button) => button.addEventListener('click', () => {
        const on = button.getAttribute('aria-pressed') !== 'true';
        button.setAttribute('aria-pressed', on);
        button.querySelector('[data-label]').textContent = on ? 'Added' : 'Add';
        button.querySelector('i').className = on ? 'bi bi-check-lg' : 'bi bi-plus-lg';
        const chosen = picks.filter((pick) => pick.getAttribute('aria-pressed') === 'true');
        const names = chosen.map((pick) => pick.dataset.pick);
        fill(subject, names.join(', ').slice(0, 200));
        fill(message, chosen.length ? 'I’d like to know more about:\n' + chosen.map((pick) => `- ${pick.dataset.pick}` + (pick.dataset.price ? ` (${pick.dataset.price})` : '')).join('\n') : '');
        picked.hidden = !chosen.length;
        picked.textContent = names.length ? 'Asking about: ' + names.join(', ') : '';
        const go = document.getElementById('pick-go');
        go.hidden = !chosen.length;
        go.querySelector('b').textContent = chosen.length;
    }));

    document.querySelectorAll('[data-copy]').forEach((button) => {
        if (!navigator.clipboard) return;
        button.hidden = false;
        button.addEventListener('click', async () => {
            try { await navigator.clipboard.writeText(button.dataset.copy); button.textContent = 'Copied'; }
            catch { button.textContent = 'Couldn’t copy'; }
            setTimeout(() => { button.textContent = 'Copy UPI ID'; }, 2000);
        });
    });

    @if ($errors->any())
        document.getElementById('inquiry')?.scrollIntoView();
    @endif
})();
</script>
@endpush
