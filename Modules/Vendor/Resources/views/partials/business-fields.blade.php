{{-- Expects: $vendor (or null), $locked (true when email and PAN cannot be changed) --}}
<x-agent::field name="business_name" label="Business name" :value="$vendor?->business_name" maxlength="150" autocomplete="organization" required />
<x-agent::field name="name" label="Contact person" :value="$vendor?->name" maxlength="150" autocomplete="name" required />
<x-agent::field name="phone" label="Mobile number" type="tel" :value="$vendor?->phone" maxlength="16" autocomplete="tel" required />
@if ($locked)
    <div class="col-md-6">
        <label class="form-label" for="locked_email">Email</label>
        <input type="email" id="locked_email" class="form-control" value="{{ $vendor->email }}" disabled>
        <small class="text-muted">Contact Holiday Kart to change the email or PAN.</small>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="locked_pan">PAN</label>
        <input type="text" id="locked_pan" class="form-control" value="{{ $vendor->pan_number }}" disabled>
    </div>
@else
    <x-agent::field name="email" label="Email" type="email" :value="$vendor?->email" maxlength="190" autocomplete="email" required />
    <x-agent::field name="pan_number" label="PAN" :value="$vendor?->pan_number" maxlength="10" placeholder="ABCDE1234F" class="text-uppercase" required />
@endif
<x-agent::field name="gst_number" label="GST number" :value="$vendor?->gst_number" maxlength="15" placeholder="27ABCDE1234F1Z5" class="text-uppercase" help="Only if your business is registered for GST" />
<x-agent::file name="logo" id="logo" label="Business logo" accept=".png,.jpg,.jpeg,image/png,image/jpeg" help="PNG or JPEG, up to 2 MB. Printed on your booking PDFs." />
