@php
    $testimonialsRaw = \App\Support\PageSettings::testimonials();
@endphp

<div class="card border mb-4">
    <div class="card-header bg-light py-3">
        <h6 class="mb-1 fw-semibold">Homepage Testimonials</h6>
        <p class="small text-muted mb-0">Add traveler reviews with name, photo, rating, and message. Shown on the homepage when the Testimonials section is enabled.</p>
    </div>
    <div class="card-body">
        <div class="row mb-4">
            <div class="col-md-6 mb-3 mb-md-0">
                <label class="form-label small fw-semibold" for="home_testimonials_title">Section title</label>
                <input type="text"
                       class="form-control"
                       id="home_testimonials_title"
                       name="home_testimonials_title"
                       value="{{ App\Models\Setting::get('home_testimonials_title', 'Hear It from Travelers') }}"
                       placeholder="Hear It from Travelers">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold" for="home_testimonials_subtitle">Section subtitle</label>
                <input type="text"
                       class="form-control"
                       id="home_testimonials_subtitle"
                       name="home_testimonials_subtitle"
                       value="{{ App\Models\Setting::get('home_testimonials_subtitle', 'We create unforgettable travel experiences that match your dreams.') }}"
                       placeholder="Short supporting line">
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <label class="form-label small fw-semibold mb-0">Reviews</label>
            <button type="button" class="btn btn-sm btn-primary" id="add-testimonial">
                <i class="bi bi-plus-lg me-1"></i> Add testimonial
            </button>
        </div>

        <div id="testimonials-list">
            @foreach($testimonialsRaw as $index => $item)
                @include('admin.settings.partials.testimonials-row', [
                    'index' => $index,
                    'item' => $item,
                ])
            @endforeach
        </div>

        <p class="small text-muted mb-0" id="testimonials-empty" style="{{ count($testimonialsRaw) ? 'display:none' : '' }}">
            No testimonials yet. Click <strong>Add testimonial</strong> to create one.
        </p>
    </div>
</div>

<template id="testimonial-row-template">
    @include('admin.settings.partials.testimonials-row', [
        'index' => '__INDEX__',
        'item' => [
            'name' => '',
            'role' => '',
            'headline' => '',
            'text' => '',
            'rating' => 5,
            'image' => '',
        ],
    ])
</template>

<script>
(function () {
    var list = document.getElementById('testimonials-list');
    var emptyHint = document.getElementById('testimonials-empty');
    var template = document.getElementById('testimonial-row-template');
    var addBtn = document.getElementById('add-testimonial');
    if (!list || !template || !addBtn) return;

    var nextIndex = list.querySelectorAll('.testimonial-row').length;

    function toggleEmpty() {
        if (!emptyHint) return;
        emptyHint.style.display = list.querySelectorAll('.testimonial-row').length ? 'none' : '';
    }

    function renumber() {
        list.querySelectorAll('.testimonial-row').forEach(function (row, i) {
            var num = row.querySelector('.testimonial-number');
            if (num) num.textContent = String(i + 1);
        });
    }

    function bindRow(row) {
        var removeBtn = row.querySelector('.remove-testimonial');
        if (removeBtn) {
            removeBtn.addEventListener('click', function () {
                row.remove();
                renumber();
                toggleEmpty();
            });
        }
    }

    list.querySelectorAll('.testimonial-row').forEach(bindRow);

    addBtn.addEventListener('click', function () {
        var html = template.innerHTML.split('__INDEX__').join(String(nextIndex));
        var wrap = document.createElement('div');
        wrap.innerHTML = html.trim();
        var row = wrap.firstElementChild;
        if (!row) return;
        list.appendChild(row);
        bindRow(row);
        nextIndex += 1;
        renumber();
        toggleEmpty();
    });
})();
</script>
