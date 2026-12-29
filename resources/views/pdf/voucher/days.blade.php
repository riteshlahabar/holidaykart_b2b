<div class="days">
    <h2>Day by day</h2>
    @foreach($plan->days as $day)
        @php($date = $voucher->dateOf($day->number))
        <div class="day wrap {{ $day->fitsOnePage() ? 'keep' : '' }}">
            <div class="date">
                <div class="weekday">{{ $date->format('l') }}</div>
                <div class="num">{{ $date->format('j') }}</div>
                <div class="month">{{ $date->format('F') }}</div>
            </div>
            <div class="day-no">Day {{ $day->number }}@if($day->place !== '')<span class="soft"> · {{ $day->place }}</span>@endif</div>
            @foreach($day->items as $item)
                <div class="{{ $loop->first ? '' : 'next' }}">
                    @if($item->title !== '')<h3>{{ $item->title }}</h3>@endif
                    @if($item->text !== '')<p>{!! nl2br(e($item->text)) !!}</p>@endif
                </div>
            @endforeach
        </div>
    @endforeach
</div>
