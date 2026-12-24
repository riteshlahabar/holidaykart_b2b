@extends('layouts.admin')
@section('title', 'Package Price Changes')
@section('page-title', 'Package Price Changes')

@php($columns = ['from_date' => 'From Date', 'to_date' => 'To Date', 'percentage' => 'Percentage', 'is_active' => 'Status'])

@section('content')
<div class="card card-custom">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <form method="GET" action="{{ route('admin.package-price-periods.index') }}" class="d-flex gap-2">
            <input type="search" name="search" value="{{ $filter->search }}" maxlength="100" class="form-control form-control-sm" placeholder="Date (dd/mm/yyyy) or percentage" aria-label="Search package price changes" style="min-width: 260px;">
            <button class="btn btn-outline-primary btn-sm" type="submit">Search</button>
        </form>
        <div class="d-flex flex-wrap gap-2">
            @include('admin.partials.master-tools', ['path' => 'package-price-periods'])
            <a href="{{ route('admin.package-price-periods.create') }}" class="btn btn-primary btn-sm rounded-pill"><i class="bi bi-plus-circle me-1"></i> Add Price Change</a>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        @foreach ($columns as $column => $label)
                            <th class="{{ $loop->first ? 'ps-4' : '' }}" @if ($filter->sort === $column) aria-sort="{{ $filter->direction === 'asc' ? 'ascending' : 'descending' }}" @endif>
                                <a class="text-decoration-none text-dark" href="{{ route('admin.package-price-periods.index', $filter->sortLink($column)) }}">{{ $label }}
                                    <i class="bi {{ $filter->sort !== $column ? 'bi-arrow-down-up text-muted' : ($filter->direction === 'asc' ? 'bi-arrow-up' : 'bi-arrow-down') }} small"></i></a>
                            </th>
                        @endforeach
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($periods as $period)
                    @php($name = $period->from_date->format('d/m/Y').' to '.$period->to_date->format('d/m/Y'))
                    <tr>
                        <td class="ps-4">{{ $period->from_date->format('d/m/Y') }}</td>
                        <td>{{ $period->to_date->format('d/m/Y') }}</td>
                        <td class="fw-semibold">{{ $period->percentage > 0 ? '+' : '' }}{{ $period->percentage }}%</td>
                        <td>@include('admin.partials.master-toggle', ['path' => 'package-price-periods', 'record' => $period, 'name' => $name])</td>
                        <td class="text-end pe-4">
                            <div class="d-flex justify-content-end gap-2">
                                <a href="{{ route('admin.package-price-periods.edit', $period) }}" class="btn btn-outline-secondary btn-sm rounded-circle" title="Edit" aria-label="Edit {{ $name }}"><i class="bi bi-pencil"></i></a>
                                <form action="{{ route('admin.package-price-periods.destroy', $period) }}" method="POST" onsubmit="return confirm('Delete this price change?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-circle" title="Delete" aria-label="Delete {{ $name }}"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-center py-5 text-muted">No package price changes found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($periods->hasPages())
            <div class="p-3">{{ $periods->links() }}</div>
        @endif
    </div>
</div>
@endsection
