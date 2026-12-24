{{-- Needs $filters, $action, $fromLabel and $toLabel. --}}
<form method="GET" action="{{ $action }}" class="row g-3 align-items-end" novalidate>
    <input type="hidden" name="sort" value="{{ $filters->sort }}">
    <input type="hidden" name="direction" value="{{ $filters->direction }}">
    <div class="col-md-3">
        <label class="form-label" for="search">Search</label>
        <input class="form-control @error('search') is-invalid @enderror" id="search" name="search" maxlength="100" value="{{ old('search', $filters->search) }}" placeholder="Reference, name, email, phone">
        @error('search')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-2">
        <label class="form-label" for="type">Type</label>
        <select class="form-select" id="type" name="type">
            <option value="">All</option>
            <option value="package" @selected($filters->type === 'package')>Package / Activity</option>
            <option value="transfer" @selected($filters->type === 'transfer')>Transfer</option>
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label" for="status">Status</label>
        <select class="form-select" id="status" name="status">
            <option value="">All</option>
            @foreach(\Modules\Booking\Support\Panel\BookingStatusLabel::LABELS as $key => $label)
                <option value="{{ $key }}" @selected($filters->status === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label" for="from">{{ $fromLabel }}</label>
        <input type="date" class="form-control @error('from') is-invalid @enderror" id="from" name="from" value="{{ old('from', $filters->from) }}">
        @error('from')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-2">
        <label class="form-label" for="to">{{ $toLabel }}</label>
        <input type="date" class="form-control @error('to') is-invalid @enderror" id="to" name="to" value="{{ old('to', $filters->to) }}">
        @error('to')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-12 col-xl-1 d-flex gap-2">
        <button class="btn btn-primary px-3" type="submit" title="Filter" aria-label="Filter"><i class="fa fa-search"></i></button>
        <a class="btn btn-outline-secondary px-3" href="{{ $action }}" title="Clear filters" aria-label="Clear filters"><i class="fa fa-times"></i></a>
    </div>
</form>
