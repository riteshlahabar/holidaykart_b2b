@php
    $index = $index ?? 0;
    $slide = $slide ?? ['type' => 'image', 'media' => ''];
    $slideType = ($slide['type'] ?? 'image') === 'video' ? 'video' : 'image';
    $mediaPath = trim((string) ($slide['media'] ?? ''));
    $previewUrl = $mediaPath ? asset($mediaPath) : '';
    $inputId = 'hero_slide_media_' . $index;
    $previewId = 'hero_slide_preview_' . $index;
@endphp
<div class="card border mb-3 hero-banner-slide-row" data-index="{{ $index }}">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-3">
            <h6 class="mb-0 fw-semibold">Slide <span class="slide-number">{{ is_numeric($index) ? ((int) $index + 1) : $index }}</span></h6>
            <button type="button" class="btn btn-sm btn-outline-danger remove-hero-slide" title="Remove slide">
                <i class="bi bi-trash"></i>
            </button>
        </div>
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label small">Media type</label>
                <select class="form-select form-select-sm hero-slide-type" name="hero_slides[{{ $index }}][type]">
                    <option value="image" {{ $slideType === 'image' ? 'selected' : '' }}>Image</option>
                    <option value="video" {{ $slideType === 'video' ? 'selected' : '' }}>Video</option>
                </select>
            </div>
            <div class="col-md-9">
                <label class="form-label small">File path (from Media Manager)</label>
                <div class="input-group input-group-sm">
                    <input type="text"
                           class="form-control hero-slide-media-input"
                           name="hero_slides[{{ $index }}][media]"
                           id="{{ $inputId }}"
                           value="{{ $mediaPath }}"
                           placeholder="/uploads/banner.jpg or assets/video/banner.mp4">
                    <button type="button" class="btn btn-secondary" onclick="openMediaPicker('{{ $inputId }}', '{{ $previewId }}', this.closest('.hero-banner-slide-row').querySelector('.hero-slide-type').value === 'video' ? 'video' : 'photo')">Browse</button>
                </div>
                <p class="small text-muted mb-2 mt-1">Choose the media type first, then browse: photos (PNG, JPEG) or videos (MP4, WebM).</p>
                <div class="hero-slide-preview-wrap">
                    @if($slideType === 'video' && $previewUrl)
                        <video id="{{ $previewId }}" src="{{ $previewUrl }}" class="hero-slide-preview-video" muted playsinline loop style="max-height:100px;max-width:100%;"></video>
                    @else
                        <img id="{{ $previewId }}" src="{{ $previewUrl }}" class="img-thumbnail hero-slide-preview-img {{ $previewUrl ? '' : 'd-none' }}" style="max-height:100px;" alt="">
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
