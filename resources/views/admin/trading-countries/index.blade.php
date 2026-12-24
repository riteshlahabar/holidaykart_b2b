@extends('layouts.admin')

@section('title', 'Trading Countries')
@section('page-title', 'Trading Countries & Currencies')

@section('content')
<div class="card card-custom">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <span class="fw-semibold">Countries You Trade In</span>
            <p class="text-muted small mb-0 mt-1">Attach a currency to each country. Packages and activities use this for pricing symbols.</p>
        </div>
        <a href="{{ route('admin.trading-countries.create') }}" class="btn btn-primary btn-sm rounded-pill">
            <i class="bi bi-plus-circle me-1"></i> Add Country
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Country</th>
                        <th>Code</th>
                        <th>Currency</th>
                        <th>Symbol</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($countries as $country)
                        <tr>
                            <td class="ps-4 fw-semibold">{{ $country->name }}</td>
                            <td><span class="badge bg-light text-dark">{{ $country->code ?: '—' }}</span></td>
                            <td>{{ $country->currency_code }}</td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary fs-6 px-3 py-2">{{ $country->currency_symbol }}</span>
                            </td>
                            <td>
                                <span class="badge py-1.5 px-3 rounded-pill {{ $country->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                    {{ $country->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('admin.trading-countries.edit', $country) }}" class="btn btn-outline-secondary btn-sm rounded-circle" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('admin.trading-countries.destroy', $country) }}" method="POST" onsubmit="return confirm('Delete this country?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-circle" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-globe2 fs-1 d-block mb-2"></i>
                                No trading countries yet. Add your first country and currency.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
