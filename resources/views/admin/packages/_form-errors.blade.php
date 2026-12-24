@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <strong><i class="bi bi-exclamation-triangle-fill me-1"></i> Please fix the following before saving:</strong>
        <ul class="mb-0 mt-2 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="package-required-legend">
    <span class="text-danger">*</span> = Required fields (must be filled before you can save).
    Cover image, overview, package details, itinerary, inclusions, exclusions, policies, gallery, and SEO are optional.
</div>
