@extends('layouts.admin')

@section('title', 'Edit Trading Country')
@section('page-title', 'Edit: ' . $country->name)

@section('content')
<div class="row">
    <div class="col-lg-8 mx-auto">
        <form action="{{ route('admin.trading-countries.update', $country) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card card-custom">
                <div class="card-header">Country & Currency Details</div>
                <div class="card-body">
                    @include('admin.trading-countries._form')
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-3 mb-5">
                <a href="{{ route('admin.trading-countries.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary px-4">Update Country</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.getElementById('currency_symbol_input')?.addEventListener('input', function() {
    document.getElementById('currency_preview').textContent = (this.value || 'Rs.') + ' 1,250.00';
});
</script>
@endsection
