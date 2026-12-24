@extends('layouts.admin')

@section('title', 'Taxes')
@section('page-title', 'Taxes')

@section('content')
@php
    $customPackageTaxIds = $customPackageTaxIds ?? [];
@endphp

<div class="card card-custom mb-4">
    <div class="card-header">
        <span class="fw-semibold"><i class="bi bi-sliders me-1"></i> Customize Package Taxes</span>
        <p class="text-muted small mb-0 mt-1">
            These taxes apply to <strong>all</strong> customize packages (on the package total). Create tax rates below, then tick which ones apply here.
        </p>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.taxes.custom-package') }}" method="POST">
            @csrf
            @if($taxes->where('is_active', true)->isEmpty())
                <div class="alert alert-warning small mb-0">
                    No active tax rates yet. <a href="{{ route('admin.taxes.create') }}">Add a tax rate</a> first, then assign it here.
                </div>
            @else
                <div class="row g-2 mb-3">
                    @foreach($taxes as $tax)
                        <div class="col-md-4 col-sm-6">
                            <label class="d-flex align-items-center gap-2 border rounded p-2 mb-0 w-100 {{ in_array($tax->id, $customPackageTaxIds) ? 'border-primary bg-primary-subtle' : '' }}" style="cursor:pointer;">
                                <input type="checkbox"
                                       class="form-check-input mt-0"
                                       name="tax_ids[]"
                                       value="{{ $tax->id }}"
                                       {{ in_array($tax->id, $customPackageTaxIds) ? 'checked' : '' }}
                                       {{ ! $tax->is_active ? 'disabled' : '' }}>
                                <span class="small">
                                    <strong>{{ $tax->name }}</strong>
                                    <span class="text-muted">({{ number_format($tax->percentage, 2) }}%)</span>
                                    @if(! $tax->is_active)
                                        <span class="badge bg-secondary ms-1">Inactive</span>
                                    @endif
                                </span>
                            </label>
                        </div>
                    @endforeach
                </div>
                <button type="submit" class="btn btn-primary btn-sm rounded-pill">
                    <i class="bi bi-check2 me-1"></i> Save Customize Package Taxes
                </button>
            @endif
        </form>
    </div>
</div>

<div class="card card-custom">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <span class="fw-semibold">Tax Rates</span>
            <p class="text-muted small mb-0 mt-1">Create tax rates here, then assign them to packages, activities, transfers, or customize packages.</p>
        </div>
        <a href="{{ route('admin.taxes.create') }}" class="btn btn-primary btn-sm rounded-pill">
            <i class="bi bi-plus-circle me-1"></i> Add Tax
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Tax Name</th>
                        <th>Rate</th>
                        <th>Linked Items</th>
                        <th>Customize Package</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($taxes as $tax)
                        <tr>
                            <td class="ps-4 fw-semibold">{{ $tax->name }}</td>
                            <td><span class="badge bg-primary-subtle text-primary fs-6 px-3 py-2">{{ number_format($tax->percentage, 2) }}%</span></td>
                            <td>
                                <span class="text-muted small">{{ $tax->packages_count }} package(s) / activity(ies)</span>
                            </td>
                            <td>
                                @if(in_array($tax->id, $customPackageTaxIds))
                                    <span class="badge bg-info-subtle text-info">Yes</span>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge py-1.5 px-3 rounded-pill {{ $tax->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                    {{ $tax->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('admin.taxes.edit', $tax) }}" class="btn btn-outline-secondary btn-sm rounded-circle" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('admin.taxes.destroy', $tax) }}" method="POST" onsubmit="return confirm('Delete this tax?');">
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
                                <i class="bi bi-percent fs-1 d-block mb-2"></i>
                                No taxes yet. Add your first tax rate (e.g. GST, VAT).
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
