{{-- Filter bar for category and city pages. $choice: name, label, any (text for no choice), options (value => text). --}}
<form method="GET" action="{{ url()->current() }}" class="s-toolbar" id="listing-filters">
    <h2 class="s-count">{{ number_format($businesses->total()) }} {{ Str::plural('business', $businesses->total()) }}</h2>
    <label class="s-check"><input type="checkbox" name="verified" value="1" @checked(! empty($filters['verified']))> Verified</label>
    <label class="s-check"><input type="checkbox" name="premium" value="1" @checked(! empty($filters['premium']))> Premium</label>
    @if ($choice['options']->isNotEmpty())
        <label class="visually-hidden" for="listing-choice">{{ $choice['label'] }}</label>
        <select id="listing-choice" name="{{ $choice['name'] }}" class="form-select">
            <option value="">{{ $choice['any'] }}</option>
            @foreach ($choice['options'] as $value => $text)
                <option value="{{ $value }}" @selected(($filters[$choice['name']] ?? '') === $value)>{{ $text }}</option>
            @endforeach
        </select>
    @endif
    <label class="visually-hidden" for="listing-sort">Sort by</label>
    <select id="listing-sort" name="sort" class="form-select">
        <option value="relevance">Best match</option>
        <option value="rating" @selected($filters['sort'] === 'rating')>Highest rated</option>
        <option value="newest" @selected($filters['sort'] === 'newest')>Recently added</option>
    </select>
    <noscript><button type="submit" class="s-btn">Apply</button></noscript>
    @include('public.partials.view-switch')
</form>

@push('scripts')
<script>
(() => {
    const form = document.getElementById('listing-filters');
    form.addEventListener('change', () => form.requestSubmit());
    form.addEventListener('formdata', ({ formData }) => {
        [...formData].forEach(([key, value]) => {
            if (!value || (key === 'sort' && value === 'relevance')) formData.delete(key);
        });
    });
})();
</script>
@endpush
