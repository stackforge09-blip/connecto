@php
    $isRevenue = $metric === 'revenue_paise';
    $peak = $activity->max($metric);
    $step = $isRevenue ? max(1000, (int) ceil($peak / 4000) * 1000) : max(1, (int) ceil($peak / 4));
    $ceiling = 4 * $step;
    $formatValue = fn (int $value) => $isRevenue ? \App\Support\Money::formatInr($value) : number_format($value);
@endphp

<figure id="{{ $isRevenue ? 'monthly-revenue' : 'monthly-inquiries' }}" class="card hc-admin-panel h-100 m-0">
    <div class="card-body">
        <figcaption class="mb-3">
            <h2 class="h5 mb-1">{{ $title }}</h2>
            <p class="small text-body-secondary mb-0">{{ $activity->first()['month']->format('M Y') }} &ndash; {{ $activity->last()['month']->format('M Y') }}</p>
        </figcaption>

        <div class="hc-admin-plot">
            <ul class="hc-admin-scale list-unstyled mb-0" aria-hidden="true">
                @foreach (range(4, 0) as $tick)
                    <li>{{ $formatValue($tick * $step) }}</li>
                @endforeach
            </ul>
            <div>
                <div class="hc-admin-chart-track" aria-hidden="true">
                    @if ($isRevenue)
                        <div class="hc-admin-chart-bars">
                            @foreach ($activity as $point)
                                <span class="hc-admin-chart-bar" style="height: {{ ($point[$metric] / $ceiling) * 100 }}%"></span>
                            @endforeach
                        </div>
                    @else
                        <canvas class="hc-admin-chart-line" data-dashboard-area="{{ $activity->pluck($metric)->implode(',') }}" data-ceiling="{{ $ceiling }}"></canvas>
                    @endif
                </div>

                <ul class="hc-admin-chart-labels list-unstyled mb-0">
                    @foreach ($activity as $point)
                        <li>
                            <time datetime="{{ $point['month']->format('Y-m') }}">
                                <span aria-hidden="true">{{ $point['month']->format('M') }}</span>
                                <span class="visually-hidden">{{ $point['month']->format('F Y') }}</span>
                            </time>
                            <span class="hc-admin-chart-value">{{ $formatValue($point[$metric]) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</figure>
