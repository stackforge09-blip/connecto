{{-- Look, offer, highlights, questions, social links and photos for the Premium page. --}}
@php use App\Support\MicrositeExtras; @endphp
<section class="card mb-4">
    <h2 class="card-header">Your page</h2>
    <form class="card-body" method="POST" action="{{ route('business.microsite.extras', $business) }}">
        @csrf
        @method('PATCH')
        <fieldset class="mb-4">
            <legend class="form-label fs-6">Page colour</legend>
            <div class="d-themes">
                @foreach (MicrositeExtras::THEMES as $key => $label)
                    <label class="t-{{ $key }}"><input type="radio" name="theme" value="{{ $key }}" @checked(old('theme', $extras['theme']) === $key)><span>{{ $label }}</span></label>
                @endforeach
            </div>
        </fieldset>

        <h3 class="d-sub">Special offer</h3>
        <div class="row g-3 mb-4">
            <div class="col-md-4"><label class="form-label" for="offer-title">Offer</label><input id="offer-title" name="offer_title" maxlength="80" class="form-control" value="{{ old('offer_title', $offer['title'] ?? '') }}" placeholder="10% off your first visit"></div>
            <div class="col-md-5"><label class="form-label" for="offer-details">Details</label><input id="offer-details" name="offer_details" maxlength="200" class="form-control" value="{{ old('offer_details', $offer['details'] ?? '') }}"></div>
            <div class="col-md-3"><label class="form-label" for="offer-ends">Last day</label><input id="offer-ends" type="date" name="offer_ends_on" class="form-control" value="{{ old('offer_ends_on', $offer['ends_on'] ?? '') }}"></div>
            <div class="col-12 form-text mt-1">The offer hides itself after its last day. Leave the date empty to keep it showing.</div>
        </div>

        <h3 class="d-sub">Why people choose you</h3>
        <div class="row g-3 mb-4">
            @for ($i = 0; $i < MicrositeExtras::MAX_HIGHLIGHTS; $i++)
                <div class="col-md-6"><input name="highlights[]" maxlength="80" class="form-control" aria-label="Reason {{ $i + 1 }}" value="{{ old("highlights.$i", $extras['highlights'][$i] ?? '') }}" @if ($i === 0) placeholder="Open on Sundays" @endif></div>
            @endfor
        </div>

        <h3 class="d-sub">Common questions</h3>
        <div class="d-faqs mb-4">
            @for ($i = 0; $i < MicrositeExtras::MAX_FAQS; $i++)
                @php $question = old("faqs.$i.question", $extras['faqs'][$i]['question'] ?? ''); $answer = old("faqs.$i.answer", $extras['faqs'][$i]['answer'] ?? ''); @endphp
                <details @if ($question || $answer || $i === 0) open @endif>
                    <summary>Question {{ $i + 1 }}</summary>
                    <input name="faqs[{{ $i }}][question]" maxlength="150" class="form-control mb-2" aria-label="Question {{ $i + 1 }}" value="{{ $question }}" @if ($i === 0) placeholder="Do I need an appointment?" @endif>
                    <textarea name="faqs[{{ $i }}][answer]" maxlength="600" rows="2" class="form-control" aria-label="Answer {{ $i + 1 }}" @if ($i === 0) placeholder="Your answer" @endif>{{ $answer }}</textarea>
                </details>
            @endfor
        </div>

        <h3 class="d-sub">Social links</h3>
        <div class="row g-3 mb-4">
            @foreach (MicrositeExtras::SOCIALS as $key => $label)
                <div class="col-md-4"><label class="form-label" for="social-{{ $key }}">{{ $label }}</label><input id="social-{{ $key }}" type="url" name="socials[{{ $key }}]" maxlength="255" class="form-control" value="{{ old("socials.$key", $extras['socials'][$key] ?? '') }}" placeholder="https://"></div>
            @endforeach
        </div>
        <button class="btn btn-primary">Save page</button>
    </form>
</section>

<section class="card mb-4">
    <h2 class="card-header">Photos ({{ count($extras['photos']) }} of {{ MicrositeExtras::MAX_PHOTOS }})</h2>
    <div class="card-body">
        @if ($extras['photos'])
            <ul class="d-photos">
                @foreach ($extras['photos'] as $photo)
                    <li>
                        <img src="{{ $photo['url'] }}" alt="Photo {{ $loop->iteration }}">
                        <form method="POST" action="{{ route('business.microsite.photos.destroy', [$business, basename($photo['path'])]) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger w-100">Remove<span class="visually-hidden"> photo {{ $loop->iteration }}</span></button></form>
                    </li>
                @endforeach
            </ul>
        @endif
        @if (count($extras['photos']) < MicrositeExtras::MAX_PHOTOS)
            <form method="POST" enctype="multipart/form-data" action="{{ route('business.microsite.photos.store', $business) }}" class="d-filter">
                @csrf
                <input type="file" name="photos[]" class="form-control" aria-label="Choose photos" accept="image/jpeg,image/png,image/webp" multiple required>
                <button class="btn btn-primary">Add photos</button>
            </form>
            <p class="form-text">JPG, PNG or WebP, up to 4 MB each. The first one is used at the top of your page if you have no cover image.</p>
        @endif
    </div>
</section>
