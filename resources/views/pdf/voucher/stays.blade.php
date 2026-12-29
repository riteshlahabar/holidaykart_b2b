@php
    $columns = array_filter(
        ['hotel' => 'Hotel', 'place' => 'Place', 'room' => 'Room', 'meals' => 'Meal plan'],
        fn (string $field): bool => array_filter(array_column($plan->stays, $field)) !== [],
        ARRAY_FILTER_USE_KEY,
    );
@endphp
<div class="section {{ count($plan->stays) <= 8 ? 'keep' : '' }}">
    <h2>Where you will stay</h2>
    <table class="stays wrap">
        <thead><tr>@foreach($columns as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach($plan->stays as $stay)
                <tr>
                    @foreach(array_keys($columns) as $field)
                        <td>@if($loop->first)<strong>{{ $stay->{$field} }}</strong>@else{{ $stay->{$field} }}@endif</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
