<div class="section {{ mb_strlen($voucher->notes) < 1500 ? 'keep' : '' }}">
    <div class="notes wrap">
        <h2>Special notes</h2>
        <p>{!! nl2br(e($voucher->notes)) !!}</p>
    </div>
</div>
