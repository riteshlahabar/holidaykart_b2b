<h2>Your trip at a glance</h2>
<table class="calendar {{ count($weeks) > 2 ? 'long' : '' }}">
    <thead>
        <tr>@foreach($weeks[0] as $cell)<th>{{ $cell['date']->format('D') }}</th>@endforeach</tr>
    </thead>
    <tbody>
        @foreach($weeks as $week)
            <tr>
                @foreach($week as $cell)
                    <td class="{{ $cell['day'] ? 'trip' : '' }} {{ $loop->last ? 'last' : '' }}">
                        @if($cell['day'])
                            <div><span class="num">{{ $cell['date']->format('j') }}</span> <span class="month">{{ $cell['date']->format('M') }}</span></div>
                            @foreach($cell['titles'] as $title)<p class="wrap">{{ $title }}</p>@endforeach
                            @if($cell['more'] > 0)<p class="soft">and {{ $cell['more'] }} more</p>@endif
                        @else
                            <span class="num out">{{ $cell['date']->format('j') }}</span>
                        @endif
                    </td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
