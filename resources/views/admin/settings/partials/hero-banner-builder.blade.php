@php
    $heroSlidesRaw = $heroSlidesRaw ?? \App\Support\PageSettings::heroSlidesRaw();
    if ($heroSlidesRaw === []) {
        $heroSlidesRaw = \App\Support\PageSettings::heroSlides();
    }
    $heroBannerMode = \App\Support\PageSettings::heroBannerMode();
@endphp

<div class="card border mb-4">
    <div class="card-header bg-light py-3">
        <h6 class="mb-1 fw-semibold">Homepage Hero Banner</h6>
        <p class="small text-muted mb-0">Add images or videos for the top banner. Choose <strong>Static</strong> for one slide, or <strong>Slider</strong> to rotate multiple slides.</p>
    </div>
    <div class="card-body">
        <div class="mb-4">
            <label class="form-label small fw-semibold d-block">Display mode</label>
            <div class="btn-group" role="group" aria-label="Hero banner display mode">
                <input type="radio" class="btn-check" name="hero_banner_mode" id="hero_mode_static" value="static" {{ $heroBannerMode === 'static' ? 'checked' : '' }}>
                <label class="btn btn-outline-primary btn-sm" for="hero_mode_static">Static (single)</label>
                <input type="radio" class="btn-check" name="hero_banner_mode" id="hero_mode_slider" value="slider" {{ $heroBannerMode === 'slider' ? 'checked' : '' }}>
                <label class="btn btn-outline-primary btn-sm" for="hero_mode_slider">Slider (multiple)</label>
            </div>
            <p class="small text-muted mt-2 mb-0" id="hero-mode-hint">
                @if($heroBannerMode === 'slider')
                    Slider mode shows all slides with fade transitions. Add at least 2 slides.
                @else
                    Static mode uses only the first slide.
                @endif
            </p>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <label class="form-label small fw-semibold mb-0">Banner slides</label>
            <button type="button" class="btn btn-sm btn-primary" id="add-hero-slide">
                <i class="bi bi-plus-lg me-1"></i> Add slide
            </button>
        </div>

        <div id="hero-slides-list">
            @forelse($heroSlidesRaw as $index => $slide)
                @include('admin.settings.partials.hero-banner-slide-row', [
                    'index' => $index,
                    'slide' => $slide,
                ])
            @empty
            @endforelse
        </div>

        <p class="small text-muted mb-0" id="hero-slides-empty" style="{{ count($heroSlidesRaw) ? 'display:none' : '' }}">
            No slides yet. Click <strong>Add slide</strong> to upload an image or video.
        </p>
    </div>
</div>

<template id="hero-slide-row-template">
    @include('admin.settings.partials.hero-banner-slide-row', [
        'index' => '__INDEX__',
        'slide' => ['type' => 'image', 'media' => ''],
    ])
</template>

<script>
(function() {
    var list = document.getElementById('hero-slides-list');
    var emptyHint = document.getElementById('hero-slides-empty');
    var template = document.getElementById('hero-slide-row-template');
    var addBtn = document.getElementById('add-hero-slide');
    var modeHint = document.getElementById('hero-mode-hint');
    if (!list || !template || !addBtn) return;

    var nextIndex = list.querySelectorAll('.hero-banner-slide-row').length;

    function toggleEmpty() {
        if (!emptyHint) return;
        emptyHint.style.display = list.querySelectorAll('.hero-banner-slide-row').length ? 'none' : '';
    }

    function updateModeHint() {
        if (!modeHint) return;
        var isSlider = document.getElementById('hero_mode_slider') && document.getElementById('hero_mode_slider').checked;
        modeHint.textContent = isSlider
            ? 'Slider mode shows all slides with fade transitions. Add at least 2 slides.'
            : 'Static mode uses only the first slide.';
    }

    function renumberSlides() {
        list.querySelectorAll('.hero-banner-slide-row').forEach(function(row, i) {
            var num = row.querySelector('.slide-number');
            if (num) num.textContent = String(i + 1);
        });
    }

    function syncPreview(row) {
        var typeSelect = row.querySelector('.hero-slide-type');
        var input = row.querySelector('.hero-slide-media-input');
        var wrap = row.querySelector('.hero-slide-preview-wrap');
        if (!typeSelect || !input || !wrap) return;

        var isVideo = typeSelect.value === 'video';
        var path = (input.value || '').trim();
        var url = path ? (path.indexOf('http') === 0 ? path : @json(asset('')) + path.replace(/^\//, '')) : '';

        wrap.innerHTML = '';
        if (!url) return;

        if (isVideo) {
            var vid = document.createElement('video');
            vid.className = 'hero-slide-preview-video';
            vid.src = url;
            vid.muted = true;
            vid.playsInline = true;
            vid.loop = true;
            vid.style.maxHeight = '100px';
            vid.style.maxWidth = '100%';
            wrap.appendChild(vid);
        } else {
            var img = document.createElement('img');
            img.className = 'img-thumbnail hero-slide-preview-img';
            img.src = url;
            img.style.maxHeight = '100px';
            img.alt = '';
            wrap.appendChild(img);
        }
    }

    function bindRow(row) {
        var typeSelect = row.querySelector('.hero-slide-type');
        var input = row.querySelector('.hero-slide-media-input');
        var removeBtn = row.querySelector('.remove-hero-slide');

        if (typeSelect) {
            typeSelect.addEventListener('change', function() { syncPreview(row); });
        }
        if (input) {
            input.addEventListener('change', function() { syncPreview(row); });
            input.addEventListener('input', function() { syncPreview(row); });
        }
        if (removeBtn) {
            removeBtn.addEventListener('click', function() {
                row.remove();
                renumberSlides();
                toggleEmpty();
            });
        }
    }

    list.querySelectorAll('.hero-banner-slide-row').forEach(bindRow);

    addBtn.addEventListener('click', function() {
        var html = template.innerHTML.replace(/__INDEX__/g, String(nextIndex++));
        var temp = document.createElement('div');
        temp.innerHTML = html.trim();
        var row = temp.firstElementChild;
        list.appendChild(row);
        bindRow(row);
        renumberSlides();
        toggleEmpty();
    });

    document.querySelectorAll('input[name="hero_banner_mode"]').forEach(function(radio) {
        radio.addEventListener('change', updateModeHint);
    });

    toggleEmpty();
    updateModeHint();
})();
</script>
