{{-- Needs $bookings (paginator) and $filters. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-primary">
            <tr>
                @foreach(['reference' => 'Booking ID', 'type' => 'Type', 'customer_name' => 'Customer'] as $column => $label)
                    @include('booking::panel.partials.sort-heading', ['sort' => $filters->sort, 'direction' => $filters->direction])
                @endforeach
                <th scope="col">Package / Route</th>
                @foreach(['travel_date' => 'Travel date', 'created_at' => 'Booked on', 'status' => 'Status', 'payment_status' => 'Payment'] as $column => $label)
                    @include('booking::panel.partials.sort-heading', ['sort' => $filters->sort, 'direction' => $filters->direction])
                @endforeach
                <th scope="col" class="text-end">Total</th>
                <th scope="col" class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($bookings as $booking)
                @include('booking::panel.partials.booking-row')
            @empty
                <tr><td colspan="10" class="text-center text-muted py-5">No bookings found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="p-3">{{ $bookings->links() }}</div>
