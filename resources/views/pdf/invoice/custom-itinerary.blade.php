{{-- Day by day plan of a custom package, one row for each transfer or activity. --}}
<p class="plan-title">
    <strong>{{ $invoice->title() }}</strong>
    <span class="muted">| Guests: {{ $booking->persons }}</span>
</p>
@if($invoice->plan !== [])
<table class="details-table">
    <thead>
        <tr>
            <th style="width: 22%;">Day</th>
            <th style="width: 14%;">Type</th>
            <th>Details</th>
            <th class="right" style="width: 20%;">Amount</th>
        </tr>
    </thead>
    <tbody>
        @foreach($invoice->plan as $row)
        <tr>
            <td>
                <strong>{{ $row['day'] }}</strong>{{ $row['city'] === '' ? '' : ' - '.$row['city'] }}
                @if($row['date'])
                <br><span class="muted">{{ $row['date'] }}</span>
                @endif
            </td>
            <td>{{ $row['type'] }}</td>
            <td>
                <strong>{{ $row['title'] }}</strong>
                @foreach($row['details'] as $detail)
                <br><span class="muted">{{ $detail }}</span>
                @endforeach
            </td>
            <td class="right">{{ $row['amount'] }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
@endif
