@php $counters = \App\Support\PageSettings::counters(); @endphp
@if(count($counters) > 0)
<div class="counter-section">
    <div class="container">
        <div class="row gy-md-5 gy-4">
            @foreach($counters as $i => $counter)
            <div class="col-lg-3 col-sm-6 {{ $i > 0 ? 'divider' : '' }} {{ $i > 0 && $i < 3 ? 'd-flex justify-content-lg-center' : '' }}">
                <div class="single-counter">
                    <div class="content">
                        <div class="number">
                            <h2 class="hk-stat-value">{{ $counter['value'] ?? '0' }}</h2>
                            @if(!empty($counter['suffix']))<span class="hk-stat-suffix">{{ $counter['suffix'] }}</span>@endif
                        </div>
                        <span>{{ $counter['label'] ?? '' }}</span>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endif
