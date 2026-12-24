@extends('layouts.admin')

@section('title', 'Edit Hotel')
@section('page-title', 'Edit Hotel: ' . $hotel->name)

@section('styles')
<style>
    .amenity-option-card {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 14px;
        border: 1px solid #dee2e6;
        border-radius: 10px;
        background: #fff;
        cursor: pointer;
        transition: all 0.2s ease;
        height: 100%;
        margin: 0;
    }
    .amenity-option-card:hover {
        border-color: #012f63;
        background: #f0f9ff;
    }
    .amenity-option-card input {
        margin: 0;
        flex-shrink: 0;
    }
    .amenity-option-card:has(input:checked) {
        border-color: #012f63;
        background: #e7f6ff;
        box-shadow: 0 0 0 1px #012f63;
    }
    .amenity-icon {
        font-size: 1.25rem;
        color: #012f63;
    }
    .amenity-label {
        font-size: 0.85rem;
        font-weight: 500;
        line-height: 1.3;
    }
    .gallery-item-row {
        padding: 12px;
        border: 1px dashed #dee2e6;
        border-radius: 8px;
        background: #fafbfc;
    }
</style>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-10 mx-auto">
        <form action="{{ route('admin.hotels.update', $hotel->id) }}" method="POST" id="hotelForm">
            @csrf
            @method('PUT')
            <input type="hidden" name="images_json" id="images_json">

            <div class="card card-custom mb-4">
                <div class="card-header">
                    <span>Edit Hotel Details</span>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-semibold">Hotel Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" value="{{ old('name', $hotel->name) }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-semibold">Location <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="location" value="{{ old('location', $hotel->location) }}" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label small fw-semibold">Price per Night (₹) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control" name="price" value="{{ old('price', $hotel->price) }}" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label small fw-semibold">Star Rating <span class="text-danger">*</span></label>
                            <select class="form-select" name="rating" required>
                                @foreach([5,4,3,2,1] as $star)
                                    <option value="{{ $star }}" {{ old('rating', $hotel->rating) == $star ? 'selected' : '' }}>{{ $star }} Star</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label small fw-semibold">Publishing Status <span class="text-danger">*</span></label>
                            <select class="form-select" name="status" required>
                                <option value="published" {{ old('status', $hotel->status) === 'published' ? 'selected' : '' }}>Published</option>
                                <option value="draft" {{ old('status', $hotel->status) === 'draft' ? 'selected' : '' }}>Draft</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Hotel Description</label>
                        <textarea class="form-control" name="description" rows="4" placeholder="Describe the hotel, rooms, and nearby attractions...">{{ old('description', $hotel->description) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="card card-custom mb-4">
                <div class="card-header">
                    <span>Hotel Amenities</span>
                </div>
                <div class="card-body">
                    @php
                        $selectedAmenities = old('amenities', $hotel->amenities_list);
                    @endphp
                    @include('admin.hotels._amenities', ['selectedAmenities' => $selectedAmenities])
                </div>
            </div>

            <div class="card card-custom mb-4">
                <div class="card-header">
                    <span>Featured Image (Main Cover)</span>
                </div>
                <div class="card-body">
                    <label class="form-label small fw-semibold">Cover image shown on listings</label>
                    <div class="input-group">
                        <input type="text" class="form-control" name="featured_image" id="hotel_image_input" value="{{ old('featured_image', $hotel->featured_image) }}">
                        <button type="button" class="btn btn-secondary" onclick="openMediaPicker('hotel_image_input', 'hotel_image_preview')">
                            <i class="bi bi-images me-1"></i> Choose from Media
                        </button>
                    </div>
                    <img id="hotel_image_preview" src="{{ $hotel->featured_image ? asset($hotel->featured_image) : '' }}" class="img-thumbnail mt-2 {{ $hotel->featured_image ? '' : 'd-none' }}" style="max-height: 150px;">
                </div>
            </div>

            <div class="card card-custom mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Gallery Images</span>
                    <button type="button" class="btn btn-secondary btn-sm" id="addGalleryImgBtn">
                        <i class="bi bi-plus-circle me-1"></i> Add Image
                    </button>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">Add multiple photos for the hotel details page slider/gallery. The featured image is used if this list is empty.</p>
                    <div id="galleryContainer">
                        @php
                            $gallery = old('images', $hotel->gallery_list);
                            $galleryCounter = 0;
                        @endphp
                        @foreach($gallery as $img)
                            @php $galleryCounter++; @endphp
                            <div class="gallery-item-row mb-3" id="gallery_row_{{ $galleryCounter }}">
                                <div class="input-group mb-2">
                                    <input type="text" class="form-control gallery-item" id="gallery_input_{{ $galleryCounter }}" value="{{ $img }}">
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="openMediaPicker('gallery_input_{{ $galleryCounter }}', 'gallery_preview_{{ $galleryCounter }}')">
                                        <i class="bi bi-images"></i> Browse
                                    </button>
                                    <button type="button" class="btn btn-danger btn-sm" onclick="$('#gallery_row_{{ $galleryCounter }}').remove()">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                                <img id="gallery_preview_{{ $galleryCounter }}" src="{{ asset($img) }}" class="img-thumbnail" style="max-height: 90px;">
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="card card-custom mb-4">
                <div class="card-header">
                    <span>SEO</span>
                </div>
                <div class="card-body">
                    <label class="form-label small fw-semibold">SEO URL Slug (Optional)</label>
                    <input type="text" class="form-control" name="slug" value="{{ old('slug', $hotel->slug) }}">
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mb-5">
                <a href="{{ route('admin.hotels.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary btn-lg px-4">Update Hotel</button>
            </div>
        </form>
    </div>
</div>

@include('admin.media.picker-modal')
@include('admin.hotels._form-scripts', ['galleryCounter' => $galleryCounter ?? 0])
@endsection
