<div class="card">
    <div class="card-header"><h5 class="mb-0">Customer Details</h5></div>
    <div class="card-body">
        @if($booking->isClosed())
            <div class="row g-3">
                <div class="col-md-4"><small class="text-muted d-block">Name</small><strong>{{ $booking->customerName() }}</strong></div>
                <div class="col-md-4"><small class="text-muted d-block">Email</small><strong>{{ $booking->email() }}</strong></div>
                <div class="col-md-4"><small class="text-muted d-block">Phone</small><strong>{{ $booking->phone() }}</strong></div>
            </div>
        @else
            <form method="POST" action="{{ route('agent.bookings.update', $booking->routeParameters()) }}" novalidate>
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="customer_name">Customer Name <span class="text-danger">*</span></label>
                        <input class="form-control @error('customer_name') is-invalid @enderror" id="customer_name" name="customer_name" maxlength="255" value="{{ old('customer_name', $booking->customerName()) }}" required>
                        @error('customer_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="email">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" maxlength="255" value="{{ old('email', $booking->email()) }}" required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="phone">Phone Number <span class="text-danger">*</span></label>
                        <input type="tel" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" maxlength="20" value="{{ old('phone', $booking->phone()) }}" required>
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @if($booking->travelIsEditable())
                        <div class="col-md-6">
                            <label class="form-label" for="travel_date">Travel Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control @error('travel_date') is-invalid @enderror" id="travel_date" name="travel_date" value="{{ old('travel_date', $booking->travelDate()?->format('Y-m-d')) }}" required>
                            @error('travel_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="notes">Customer Notes / Special Request</label>
                            <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="4" maxlength="2000">{{ old('notes', $booking->notes()) }}</textarea>
                            @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @else
                        <div class="col-md-6">
                            <label class="form-label" for="customer_whatsapp">WhatsApp Number</label>
                            <input type="tel" class="form-control @error('customer_whatsapp') is-invalid @enderror" id="customer_whatsapp" name="customer_whatsapp" maxlength="20" value="{{ old('customer_whatsapp', $booking->record()->customer_whatsapp) }}" placeholder="Leave empty to use the phone number">
                            @error('customer_whatsapp')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endif
                </div>
                <button class="btn btn-primary mt-3" type="submit">Save Changes</button>
            </form>
        @endif
    </div>
</div>
