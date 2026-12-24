@php
    $index = $index ?? 0;
    $item = $item ?? [
        'name' => '',
        'role' => '',
        'headline' => '',
        'text' => '',
        'rating' => 5,
        'image' => '',
    ];
    $imagePath = trim((string) ($item['image'] ?? ''));
    $previewUrl = $imagePath ? asset($imagePath) : '';
    $inputId = 'testimonial_image_' . $index;
    $previewId = 'testimonial_preview_' . $index;
    $rating = (int) ($item['rating'] ?? 5);
    if ($rating < 1 || $rating > 5) {
        $rating = 5;
    }
@endphp
<div class="card border mb-3 testimonial-row" data-index="{{ $index }}">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-3">
            <h6 class="mb-0 fw-semibold">Testimonial <span class="testimonial-number">{{ is_numeric($index) ? ((int) $index + 1) : $index }}</span></h6>
            <button type="button" class="btn btn-sm btn-outline-danger remove-testimonial" title="Remove testimonial">
                <i class="bi bi-trash"></i>
            </button>
        </div>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Customer photo</label>
                <div class="input-group input-group-sm">
                    <input type="text"
                           class="form-control testimonial-image-input"
                           name="testimonials[{{ $index }}][image]"
                           id="{{ $inputId }}"
                           value="{{ $imagePath }}"
                           placeholder="/uploads/customer.jpg">
                    <button type="button" class="btn btn-secondary" onclick="openMediaPicker('{{ $inputId }}', '{{ $previewId }}')">Browse</button>
                </div>
                <p class="small text-muted mb-2 mt-1">Square photo works best.</p>
                <img id="{{ $previewId }}"
                     src="{{ $previewUrl }}"
                     alt=""
                     class="img-thumbnail testimonial-preview-img {{ $previewUrl ? '' : 'd-none' }}"
                     style="width:72px;height:72px;object-fit:cover;">
            </div>
            <div class="col-md-8">
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Name</label>
                        <input type="text"
                               class="form-control form-control-sm"
                               name="testimonials[{{ $index }}][name]"
                               value="{{ $item['name'] ?? '' }}"
                               placeholder="e.g. Sarah Johnson">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Role / title</label>
                        <input type="text"
                               class="form-control form-control-sm"
                               name="testimonials[{{ $index }}][role]"
                               value="{{ $item['role'] ?? '' }}"
                               placeholder="e.g. HolidayKart Traveler">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Headline (optional)</label>
                        <input type="text"
                               class="form-control form-control-sm"
                               name="testimonials[{{ $index }}][headline]"
                               value="{{ $item['headline'] ?? '' }}"
                               placeholder="Short title above the review">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Rating</label>
                        <select class="form-select form-select-sm" name="testimonials[{{ $index }}][rating]">
                            @for($r = 5; $r >= 1; $r--)
                                <option value="{{ $r }}" {{ $rating === $r ? 'selected' : '' }}>{{ $r }} star{{ $r > 1 ? 's' : '' }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Review text</label>
                        <textarea class="form-control form-control-sm"
                                  name="testimonials[{{ $index }}][text]"
                                  rows="3"
                                  placeholder="What did they say about their trip?">{{ $item['text'] ?? '' }}</textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
