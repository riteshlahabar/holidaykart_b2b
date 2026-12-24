@extends('agent::layouts.panel')

@section('title', 'Reports')

@section('content')
<div class="card">
    <div class="card-body">
        @include('booking::panel.partials.booking-filters', [
            'action' => route('agent.reports.index'),
            'fromLabel' => 'Booked from',
            'toLabel' => 'Booked to',
        ])
    </div>
</div>
<div class="row">
    <div class="col-xl-8">
        <div class="row">
            @include('booking::panel.partials.stat', ['width' => 6, 'label' => 'Total Bookings', 'value' => $counts['total'], 'note' => $counts['confirmed'].' confirmed', 'icon' => 'calendar', 'colour' => 'primary'])
            @include('booking::panel.partials.stat', ['width' => 6, 'label' => 'Cancelled', 'value' => $counts['cancelled'], 'icon' => 'x-circle', 'colour' => 'danger'])
            @include('booking::panel.partials.stat', ['width' => 6, 'label' => 'Package Bookings', 'value' => $counts['package'], 'icon' => 'briefcase', 'colour' => 'success'])
            @include('booking::panel.partials.stat', ['width' => 6, 'label' => 'Transfer Bookings', 'value' => $counts['transfer'], 'icon' => 'truck', 'colour' => 'info'])
        </div>
    </div>
    <div class="col-xl-4">@include('booking::panel.partials.sales')</div>
</div>
<div class="card">
    <div class="card-header"><h5 class="mb-0">Bookings</h5></div>
    <div class="card-body p-0">@include('booking::panel.partials.booking-table')</div>
</div>
@endsection
