<div class="s-finds" id="results-list">
    @forelse ($businesses as $business)
        @include('public.partials.search-result', ['business' => $business])
    @empty
        <div class="s-empty">
            <h3>No businesses found</h3>
            <p>{{ $emptyText }}</p>
            <a href="{{ $resetUrl }}" class="s-btn">{{ $resetText }}</a>
        </div>
    @endforelse
</div>
<div class="s-pages">{{ $businesses->links() }}</div>
