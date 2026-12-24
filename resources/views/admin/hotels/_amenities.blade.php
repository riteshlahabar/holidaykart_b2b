@php
    $amenityOptions = [
        ['label' => 'Free Wi-Fi', 'icon' => 'bi-wifi'],
        ['label' => 'Swimming Pool', 'icon' => 'bi-water'],
        ['label' => 'Spa & Wellness', 'icon' => 'bi-flower1'],
        ['label' => 'Fitness Center / Gym', 'icon' => 'bi-heart-pulse'],
        ['label' => 'Restaurant', 'icon' => 'bi-cup-hot'],
        ['label' => 'Bar & Lounge', 'icon' => 'bi-cup-straw'],
        ['label' => 'Room Service', 'icon' => 'bi-bell'],
        ['label' => 'Air Conditioning', 'icon' => 'bi-snow'],
        ['label' => 'Free Parking', 'icon' => 'bi-p-circle'],
        ['label' => 'Beachfront', 'icon' => 'bi-umbrella'],
        ['label' => 'Airport Shuttle', 'icon' => 'bi-bus-front'],
        ['label' => 'Kids Play Area', 'icon' => 'bi-emoji-smile'],
    ];
    $selected = $selectedAmenities ?? [];
@endphp
<div class="amenities-picker">
    <div class="row g-3">
        @foreach($amenityOptions as $option)
            @php $slug = Str::slug($option['label']); @endphp
            <div class="col-lg-3 col-md-4 col-sm-6">
                <label class="amenity-option-card" for="amenity_{{ $slug }}">
                    <input class="form-check-input" type="checkbox" name="amenities[]" value="{{ $option['label'] }}" id="amenity_{{ $slug }}" {{ in_array($option['label'], $selected) ? 'checked' : '' }}>
                    <i class="bi {{ $option['icon'] }} amenity-icon"></i>
                    <span class="amenity-label">{{ $option['label'] }}</span>
                </label>
            </div>
        @endforeach
    </div>
</div>
