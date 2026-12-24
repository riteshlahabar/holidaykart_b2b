@php
    $infoSections = $package->activePackageInfoSections();
    $sectionIcons = [
        'about_us' => 'bi-info-circle',
        'terms_conditions' => 'bi-file-earmark-text',
        'cancellation_policy' => 'bi-calendar-x',
        'privacy_policy' => 'bi-shield-check',
    ];
    $infoAllowedTags = '<p><br><strong><b><em><i><u><ul><ol><li><a><h2><h3><h4><h5><span><div>';
@endphp

@if(count($infoSections))
<section class="hk-pkg-section" id="pkg-info-sections">
    <div class="hk-pkg-card">
        <h2 class="hk-pkg-card__title">Important Information</h2>
        <div class="accordion hk-pkg-accordion hk-pkg-info-accordion" id="packageInfoAccordion">
            @foreach($infoSections as $index => $section)
            @php
                $collapseId = 'pkgInfoCollapse' . $index;
                $headingId = 'pkgInfoHeading' . $index;
                $icon = $sectionIcons[$section['key']] ?? 'bi-chevron-down';
                $rawContent = $section['content'];
                if (preg_match('/<\/?[a-z][\s\S]*>/i', $rawContent)) {
                    $sectionHtml = strip_tags($rawContent, $infoAllowedTags);
                } else {
                    $sectionHtml = nl2br(e($rawContent));
                }
            @endphp
            <div class="accordion-item">
                <h2 class="accordion-header" id="{{ $headingId }}">
                    <button
                        class="accordion-button {{ $index > 0 ? 'collapsed' : '' }}"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#{{ $collapseId }}"
                        aria-expanded="{{ $index === 0 ? 'true' : 'false' }}"
                        aria-controls="{{ $collapseId }}"
                    >
                        <i class="bi {{ $icon }} hk-pkg-info-accordion__icon"></i>
                        <span>{{ $section['label'] }}</span>
                    </button>
                </h2>
                <div
                    id="{{ $collapseId }}"
                    class="accordion-collapse collapse {{ $index === 0 ? 'show' : '' }}"
                    aria-labelledby="{{ $headingId }}"
                    data-bs-parent="#packageInfoAccordion"
                >
                    <div class="accordion-body hk-pkg-prose">
                        {!! $sectionHtml !!}
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif
