@php
    // Pins sit on images/site/india.svg, drawn with the same scale. The side is where the city's label goes.
    $places = [
        'new-delhi' => [28.61, 77.21, 'right'],
        'mumbai' => [19.08, 72.88, 'left'],
        'pune' => [18.52, 73.86, 'right'],
        'kolhapur' => [16.70, 74.24, 'left'],
        'hyderabad' => [17.39, 78.49, 'right'],
        'bengaluru' => [12.97, 77.59, 'left'],
        'chennai' => [13.08, 80.27, 'right'],
        'ahmedabad' => [23.02, 72.57, 'left'],
        'kolkata' => [22.57, 88.36, 'right'],
        'jaipur' => [26.91, 75.79, 'left'],
        'lucknow' => [26.85, 80.95, 'right'],
        'patna' => [25.59, 85.14, 'right'],
        'guwahati' => [26.14, 91.74, 'right'],
        'raipur' => [21.25, 81.63, 'right'],
        'visakhapatnam' => [17.69, 83.22, 'right'],
        'kochi' => [9.93, 76.27, 'left'],
        'shimla' => [31.10, 77.17, 'right'],
        'indore' => [22.72, 75.86, 'right'],
        'bhubaneswar' => [20.30, 85.82, 'right'],
        'ranchi' => [23.34, 85.31, 'right'],
    ];
    $spot = fn (array $place) => [
        round(($place[1] - 67.8) * 0.9205 * 20, 1),
        round((37.3 - $place[0]) * 20, 1),
    ];
    $open = $popularCities->filter(fn ($city) => $city->published_businesses_count > 0 && isset($places[$city->slug]))->values();
@endphp
<div class="s-map" id="hero-map" role="group" aria-label="Choose a city on the map">
    <img src="{{ asset('images/site/india.svg') }}" alt="" width="548" height="616">
    <svg viewBox="0 0 548 616" aria-hidden="true">
        @foreach (Arr::except($places, $open->pluck('slug')->all()) as $place)
            <circle cx="{{ $spot($place)[0] }}" cy="{{ $spot($place)[1] }}" r="4"/>
        @endforeach
        <path id="hero-route" pathLength="1"/>
    </svg>
    @foreach ($open as $city)
        @php [$x, $y] = $spot($places[$city->slug]); @endphp
        <button type="button" class="s-pin s-pin-{{ $places[$city->slug][2] }}" style="left: {{ round($x / 5.48, 2) }}%; top: {{ round($y / 6.16, 2) }}%"
            data-city="{{ $city->slug }}" data-name="{{ $city->name }}" data-x="{{ $x }}" data-y="{{ $y }}" aria-pressed="false">
            <i aria-hidden="true"></i>
            <span>{{ $city->name }}@if ($city->published_businesses_count >= 5) <small>{{ number_format($city->published_businesses_count) }}<span class="visually-hidden"> businesses</span></small>@endif</span>
        </button>
    @endforeach
</div>
