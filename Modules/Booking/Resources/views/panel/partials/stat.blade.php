<div class="col-sm-6 col-xl-{{ $width }}">
    <div class="card">
        <div class="card-body d-flex align-items-center gap-3">
            <div class="bg-light-{{ $colour }} rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px;">
                <i data-feather="{{ $icon }}" class="txt-{{ $colour }}"></i>
            </div>
            <div>
                <span class="f-light">{{ $label }}</span>
                <h4 class="mb-0">{{ $value }}</h4>
                @isset($note)<small class="text-muted">{{ $note }}</small>@endisset
            </div>
        </div>
    </div>
</div>
