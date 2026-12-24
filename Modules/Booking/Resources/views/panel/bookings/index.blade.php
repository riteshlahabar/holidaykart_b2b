@extends('agent::layouts.panel')

@section('title', 'My Bookings')

@section('content')
<div class="card">
    <div class="card-header">
        @include('booking::panel.partials.booking-filters', [
            'action' => route('agent.bookings.index'),
            'fromLabel' => 'Travel from',
            'toLabel' => 'Travel to',
        ])
    </div>
    <div class="card-body p-0">@include('booking::panel.partials.booking-table')</div>
</div>
@endsection
