@php
    $featuredSectionsRaw = $featuredSectionsRaw ?? [];
    $packageOptions = $packageOptions ?? collect();
    $hotelOptions = $hotelOptions ?? collect();
@endphp

<div class="card border mb-4">
    <div class="card-header bg-light d-flex justify-content-between align-items-center py-3">
        <div>
            <h6 class="mb-0 fw-semibold">Curated Featured Sections</h6>
            <p class="small text-muted mb-0">Add homepage blocks like “Popular Travel Package” — pick hotels or packages and set your own heading.</p>
        </div>
        <button type="button" class="btn btn-sm btn-primary" id="add-featured-section">
            <i class="bi bi-plus-lg me-1"></i> Add Section
        </button>
    </div>
    <div class="card-body">
        <div id="featured-sections-list">
            @forelse($featuredSectionsRaw as $index => $section)
                @include('admin.settings.partials.featured-section-row', [
                    'index' => $index,
                    'section' => $section,
                    'packageOptions' => $packageOptions,
                    'hotelOptions' => $hotelOptions,
                ])
            @empty
            @endforelse
        </div>
        <p class="small text-muted mb-0" id="featured-sections-empty" style="{{ count($featuredSectionsRaw) ? 'display:none' : '' }}">
            No sections yet. Click <strong>Add Section</strong> to create one.
        </p>
    </div>
</div>

<template id="featured-section-row-template">
    @include('admin.settings.partials.featured-section-row', [
        'index' => '__INDEX__',
        'section' => [
            'enabled' => true,
            'type' => 'package',
            'title' => '',
            'subtitle' => '',
            'ids' => [],
            'show_hot_badge' => true,
            'cta_text' => '',
            'cta_link' => '',
        ],
        'packageOptions' => $packageOptions,
        'hotelOptions' => $hotelOptions,
    ])
</template>

<script>
(function() {
    var list = document.getElementById('featured-sections-list');
    var emptyHint = document.getElementById('featured-sections-empty');
    var template = document.getElementById('featured-section-row-template');
    var addBtn = document.getElementById('add-featured-section');
    if (!list || !template || !addBtn) return;

    var nextIndex = list.querySelectorAll('.featured-section-row').length;

    function toggleEmpty() {
        if (!emptyHint) return;
        emptyHint.style.display = list.querySelectorAll('.featured-section-row').length ? 'none' : '';
    }

    function bindRow(row) {
        var typeSelect = row.querySelector('.section-type-select');
        var packagePick = row.querySelector('.item-picker-package');
        var hotelPick = row.querySelector('.item-picker-hotel');

        function syncType() {
            var isHotel = typeSelect && typeSelect.value === 'hotel';
            if (packagePick) {
                packagePick.style.display = isHotel ? 'none' : '';
                var pkgSelect = packagePick.querySelector('select');
                if (pkgSelect) pkgSelect.disabled = isHotel;
            }
            if (hotelPick) {
                hotelPick.style.display = isHotel ? '' : 'none';
                var hotelSelect = hotelPick.querySelector('select');
                if (hotelSelect) hotelSelect.disabled = !isHotel;
            }
        }

        if (typeSelect) {
            typeSelect.addEventListener('change', syncType);
            syncType();
        }

        var removeBtn = row.querySelector('.remove-featured-section');
        if (removeBtn) {
            removeBtn.addEventListener('click', function() {
                row.remove();
                toggleEmpty();
            });
        }
    }

    function addRow() {
        var html = template.innerHTML.replace(/__INDEX__/g, String(nextIndex++));
        var wrap = document.createElement('div');
        wrap.innerHTML = html.trim();
        var row = wrap.firstElementChild;
        list.appendChild(row);
        bindRow(row);
        toggleEmpty();
    }

    list.querySelectorAll('.featured-section-row').forEach(bindRow);
    addBtn.addEventListener('click', addRow);
    toggleEmpty();
})();
</script>
