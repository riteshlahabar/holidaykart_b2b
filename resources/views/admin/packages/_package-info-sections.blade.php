@php
    $sectionDefs = \App\Models\TravelPackage::packageInfoSectionDefinitions();
    $infoItem = $package ?? $activity ?? null;
    $infoLabel = isset($activity) ? 'activity' : 'package';
    $stored = old('package_info_sections', $infoItem ? ($infoItem->package_info_sections ?? []) : []);
    if (! is_array($stored)) {
        $stored = [];
    }
    $icons = [
        'about_us' => 'bi-info-circle',
        'terms_conditions' => 'bi-file-earmark-text',
        'cancellation_policy' => 'bi-calendar-x',
        'privacy_policy' => 'bi-shield-check',
    ];
@endphp

<div class="card card-custom mb-4">
    <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-journal-text text-primary"></i>
        <span>Information sections (expandable on {{ $infoLabel }} page)</span>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-3">
            Add content for each section below. Use the toolbar to bold and format text. Only sections with content appear on the {{ $infoLabel }} page as expand/collapse panels.
        </p>
        <div class="row g-3">
            @foreach($sectionDefs as $key => $label)
            <div class="col-12">
                <label class="form-label small fw-semibold d-flex align-items-center gap-2 mb-1" for="package_info_{{ $key }}">
                    <i class="bi {{ $icons[$key] ?? 'bi-chevron-down' }} text-primary"></i>
                    {{ $label }}
                </label>
                <textarea
                    class="form-control js-package-info-editor @error('package_info_sections.'.$key) is-invalid @enderror"
                    id="package_info_{{ $key }}"
                    name="package_info_sections[{{ $key }}]"
                    rows="6"
                    placeholder="Enter {{ strtolower($label) }} for this {{ $infoLabel }}…"
                >{{ old('package_info_sections.'.$key, $stored[$key] ?? '') }}</textarea>
                @error('package_info_sections.'.$key)
                <div class="field-error-hint">{{ $message }}</div>
                @enderror
            </div>
            @endforeach
        </div>
    </div>
</div>

@once
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tinymce@7.6.1/tinymce.min.js" referrerpolicy="origin"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.tinymce || !document.querySelector('.js-package-info-editor')) {
        return;
    }

    tinymce.init({
        selector: '.js-package-info-editor',
        license_key: 'gpl',
        height: 260,
        menubar: false,
        branding: false,
        promotion: false,
        plugins: 'lists link autolink code',
        toolbar: 'undo redo | styles | bold italic underline | alignleft aligncenter alignright | bullist numlist | link | removeformat | code',
        content_style: 'body { font-family: Plus Jakarta Sans, system-ui, sans-serif; font-size: 14px; line-height: 1.6; }',
        convert_urls: false,
        relative_urls: false,
        setup: function (editor) {
            editor.on('change input undo redo', function () {
                editor.save();
            });
        }
    });

    document.querySelectorAll('form').forEach(function (form) {
        if (!form.querySelector('.js-package-info-editor')) {
            return;
        }
        form.addEventListener('submit', function () {
            if (window.tinymce) {
                tinymce.triggerSave();
            }
        });
    });
});
</script>
@endpush
@endonce
