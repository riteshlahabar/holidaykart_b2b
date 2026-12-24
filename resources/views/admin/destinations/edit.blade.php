@extends('layouts.admin')

@section('title', 'Edit Destination')
@section('page-title', 'Edit Destination: ' . $destination->name)

@section('content')
<div class="row">
    <div class="col-lg-9 mx-auto">
        <div class="card card-custom">
            <div class="card-header">
                <span>Edit Destination Details</span>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.destinations.update', $destination->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="row">
                        <!-- Name -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-semibold">Destination Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" value="{{ old('name', $destination->name) }}" required>
                        </div>
                        
                        <!-- Country -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-semibold">Country <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="country" value="{{ old('country', $destination->country) }}" required>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Slug -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-semibold">SEO URL Slug (Optional)</label>
                            <input type="text" class="form-control" name="slug" value="{{ old('slug', $destination->slug) }}" placeholder="e.g. goa-tour-packages">
                        </div>
                        
                        <!-- Status -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-semibold">Publishing Status <span class="text-danger">*</span></label>
                            <select class="form-select" name="status" required>
                                <option value="published" {{ old('status', $destination->status) === 'published' ? 'selected' : '' }}>Published</option>
                                <option value="draft" {{ old('status', $destination->status) === 'draft' ? 'selected' : '' }}>Draft</option>
                            </select>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Description</label>
                        <textarea class="form-control" name="description" rows="5">{{ old('description', $destination->description) }}</textarea>
                    </div>

                    <!-- Featured Image -->
                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Featured Image URL</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="featured_image" id="featured_image_input" value="{{ old('featured_image', $destination->featured_image) }}">
                            <button type="button" class="btn btn-secondary" onclick="openMediaPicker('featured_image_input', 'featured_image_preview')">
                                <i class="bi bi-images me-1"></i> Choose from Media
                            </button>
                        </div>
                        <img id="featured_image_preview" src="{{ $destination->featured_image ? asset($destination->featured_image) : '' }}" class="img-thumbnail mt-2 {{ $destination->featured_image ? '' : 'd-none' }}" style="max-height: 150px;">
                    </div>

                    <!-- Map Embed Code -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Google Map Embed Link (src attribute only)</label>
                        <input type="text" class="form-control" name="map" value="{{ old('map', $destination->map) }}">
                        <span class="text-muted small">Insert only the URL inside the embed source iframe.</span>
                    </div>

                    <div class="border-top pt-4 mt-4">
                        <h6 class="fw-semibold text-primary mb-3"><i class="bi bi-search me-1"></i> SEO Meta Data (Optional)</h6>
                        
                        <!-- SEO Title -->
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">SEO Title</label>
                            <input type="text" class="form-control" name="seo_title" value="{{ old('seo_title', $destination->seo_title) }}">
                        </div>
                        
                        <!-- SEO Description -->
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">SEO Description</label>
                            <textarea class="form-control" name="seo_description" rows="2">{{ old('seo_description', $destination->seo_description) }}</textarea>
                        </div>
                        
                        <!-- SEO Keywords -->
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">SEO Keywords</label>
                            <input type="text" class="form-control" name="seo_keywords" value="{{ old('seo_keywords', $destination->seo_keywords) }}">
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="d-flex justify-content-end gap-2 border-top pt-4 mt-4">
                        <a href="{{ route('admin.destinations.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Update Destination</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@include('admin.media.picker-modal')
@endsection
