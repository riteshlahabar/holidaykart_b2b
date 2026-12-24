{{-- Expects: $vendor (or null) --}}
@php($chosenState = old('state', $vendor?->state))
<x-agent::field name="address" label="Address" :value="$vendor?->address" maxlength="255" autocomplete="street-address" col="col-12" required />
<x-agent::field name="area" label="Area/Locality" :value="$vendor?->area" maxlength="150" required />
<x-agent::field name="city" label="City/Village" :value="$vendor?->city" maxlength="150" required />
<x-agent::field name="landmark" label="Landmark" :value="$vendor?->landmark" maxlength="150" />
<x-agent::field name="district" label="District" :value="$vendor?->district" maxlength="150" required />
<div class="col-md-6">
    <label class="form-label" for="state">State <span class="text-danger">*</span></label>
    <select name="state" id="state" class="form-select @error('state') is-invalid @enderror" required>
        <option value="">Select state</option>
        @foreach (App\Support\IndianStates::list() as $state)
            <option value="{{ $state }}" @selected($chosenState === $state)>{{ $state }}</option>
        @endforeach
    </select>
    @error('state')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<x-agent::field name="pincode" label="Pincode" :value="$vendor?->pincode" maxlength="6" inputmode="numeric" autocomplete="postal-code" required />
