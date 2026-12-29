{{--
    One or two lists in two columns. Needs $lists, each ['heading' => ..., 'cells' => [...]].
    Two short lists stand side by side. A single or a long list uses both columns.
--}}
@php
    $lists = array_values(array_filter($lists, fn (array $list): bool => $list['cells'] !== []));
    $isPair = count($lists) === 2 && max(count($lists[0]['cells']), count($lists[1]['cells'])) <= 12;
    $blocks = $isPair
        ? [['headings' => array_column($lists, 'heading'), 'rows' => array_map(null, $lists[0]['cells'], $lists[1]['cells'])]]
        : array_map(fn (array $list): array => [
            'headings' => [$list['heading']],
            'rows' => array_map(fn (array $row): array => array_pad($row, 2, null), array_chunk($list['cells'], 2)),
        ], $lists);
@endphp
@foreach($blocks as $block)
    <div class="section {{ count($block['rows']) <= 12 ? 'keep' : '' }}">
        @unless($isPair)<h2>{{ $block['headings'][0] }}</h2>@endunless
        <table class="pair wrap">
            @if($isPair)
                <tr><th class="head half"><h2>{{ $block['headings'][0] }}</h2></th><th class="gap"></th><th class="head half"><h2>{{ $block['headings'][1] }}</h2></th></tr>
            @endif
            @foreach($block['rows'] as $row)
                <tr>
                    @foreach($row as $cell)
                        <td class="half {{ $cell === null ? '' : 'cell' }}">
                            @if($cell instanceof \Modules\Booking\Support\Voucher\VoucherItem)
                                <strong>{{ $cell->title }}</strong>
                                @if($cell->text !== '')<p>{!! nl2br(e($cell->text)) !!}</p>@endif
                            @elseif($cell !== null)
                                <div class="mark {{ $cell['mark'] }}"><span>{{ $cell['mark'] === 'yes' ? "\u{2713}" : "\u{2715}" }}</span>{{ $cell['text'] }}</div>
                            @endif
                        </td>
                        @if($loop->first)<td class="gap"></td>@endif
                    @endforeach
                </tr>
            @endforeach
        </table>
    </div>
@endforeach
