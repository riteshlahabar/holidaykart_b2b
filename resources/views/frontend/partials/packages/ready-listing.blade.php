<form action="{{ route('packages', ['tab' => 'ready']) }}" method="GET" class="hk-filter-card">
    <input type="hidden" name="tab" value="ready">
    <div class="row g-3 align-items-end">
        <div class="col-lg-10 col-md-9">
            <label class="form-label">Search ready packages</label>
            <input type="text" name="keyword" class="form-control" placeholder="Search by name or location…" value="{{ request('keyword') }}">
        </div>
        <div class="col-lg-2 col-md-3">
            <button type="submit" class="hk-btn-filter">
                <i class="bi bi-search me-1"></i> Search
            </button>
        </div>
    </div>
    @if(request()->filled('keyword'))
        <div class="mt-3 pt-2 border-top">
            <a href="{{ route('packages', ['tab' => 'ready']) }}" class="text-danger small text-decoration-none">
                <i class="bi bi-x-circle me-1"></i>Clear search
            </a>
        </div>
    @endif
</form>

<div class="hk-results-bar">
    <p>Showing <strong>{{ $packages->firstItem() ?? 0 }}–{{ $packages->lastItem() ?? 0 }}</strong> of <strong>{{ $packages->total() }}</strong> ready packages</p>
    <a href="{{ route('packages', ['tab' => 'customize']) }}" class="hk-pkg-switch-link">
        Prefer to design your own? <strong>Customize Package →</strong>
    </a>
</div>

<div class="row gy-4">
    @forelse($packages as $package)
            @include('frontend.partials.package-card', ['package' => $package, 'colClass' => 'col-lg-4 col-md-6'])
    @empty
        <div class="col-12">
            <div class="hk-empty-state">
                <i class="bi bi-compass d-block"></i>
                <h5 class="mb-2">No ready packages found</h5>
                <p class="text-muted mb-3">Try different keywords, or build a custom package instead.</p>
                <a href="{{ route('packages', ['tab' => 'customize']) }}" class="hk-btn-book">Customize Package</a>
            </div>
        </div>
    @endforelse
</div>

@if($packages->hasPages())
    <div class="d-flex justify-content-center mt-5">
        {{ $packages->withQueryString()->links() }}
    </div>
@endif
