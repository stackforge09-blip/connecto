{{-- List or grid switch for the results in #results-list. The choice is remembered. --}}
<div class="s-views" role="group" aria-label="Layout">
    <button type="button" data-view="list" aria-pressed="true" aria-label="List"><i class="bi bi-list-ul" aria-hidden="true"></i></button>
    <button type="button" data-view="grid" aria-pressed="false" aria-label="Grid"><i class="bi bi-grid" aria-hidden="true"></i></button>
</div>

@push('scripts')
<script>
(() => {
    const list = document.getElementById('results-list');
    const views = [...document.querySelectorAll('.s-views button')];
    const setView = (view) => {
        list.classList.toggle('is-grid', view === 'grid');
        views.forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.view === view)));
    };
    try { if (localStorage.getItem('hc-view') === 'grid') setView('grid'); } catch {}
    views.forEach((button) => button.addEventListener('click', () => {
        setView(button.dataset.view);
        try { localStorage.setItem('hc-view', button.dataset.view); } catch {}
    }));

    const tiles = document.querySelector('.s-tiles');
    const chosen = tiles?.querySelector('[aria-current]');
    if (chosen) tiles.scrollLeft = chosen.offsetLeft - (tiles.clientWidth - chosen.offsetWidth) / 2;
})();
</script>
@endpush
