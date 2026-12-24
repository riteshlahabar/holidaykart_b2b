@extends('layouts.admin')

@section('title', 'Edit Post')
@section('page-title', 'Edit Blog Post')

@section('content')
<div class="row">
    <div class="col-lg-9 mx-auto">
        <div class="card card-custom">
            <div class="card-header">
                <span>Article Details</span>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.blog.update', $post->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <!-- Title -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Article Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="title" value="{{ old('title', $post->title) }}" required>
                    </div>

                    <div class="row">
                        <!-- Category -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-semibold">Blog Category <span class="text-danger">*</span></label>
                            <select class="form-select" name="category_id" required>
                                <option value="">Select Category</option>
                                @foreach(\App\Models\BlogCategory::all() as $cat)
                                    <option value="{{ $cat->id }}" {{ old('category_id', $post->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        
                        <!-- Status -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-semibold">Publishing Status <span class="text-danger">*</span></label>
                            <select class="form-select" name="status" required>
                                <option value="published" {{ old('status', $post->status) === 'published' ? 'selected' : '' }}>Published</option>
                                <option value="draft" {{ old('status', $post->status) === 'draft' ? 'selected' : '' }}>Draft</option>
                            </select>
                        </div>
                    </div>

                    <!-- Custom Slug -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">SEO URL Slug (Optional)</label>
                        <input type="text" class="form-control" name="slug" value="{{ old('slug', $post->slug) }}">
                    </div>

                    <!-- Content -->
                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Article Body Content <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="content" rows="12" required>{{ old('content', $post->content) }}</textarea>
                    </div>

                    <!-- Featured Image -->
                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Cover Featured Image</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="featured_image" id="blog_image_input" value="{{ old('featured_image', $post->featured_image) }}">
                            <button type="button" class="btn btn-secondary" onclick="openMediaPicker('blog_image_input', 'blog_image_preview')">
                                <i class="bi bi-images me-1"></i> Choose from Media
                            </button>
                        </div>
                        <img id="blog_image_preview" src="{{ $post->featured_image ? asset($post->featured_image) : '' }}" class="img-thumbnail mt-2 {{ $post->featured_image ? '' : 'd-none' }}" style="max-height: 150px;">
                    </div>

                    <!-- SEO Section -->
                    <div class="border-top pt-4 mt-4">
                        <h6 class="fw-semibold text-primary mb-3"><i class="bi bi-search me-1"></i> Search Optimization Tags</h6>
                        
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Meta SEO Title</label>
                            <input type="text" class="form-control" name="seo_title" value="{{ old('seo_title', $post->seo_title) }}">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Meta SEO Description</label>
                            <textarea class="form-control" name="seo_description" rows="2">{{ old('seo_description', $post->seo_description) }}</textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Meta SEO Keywords</label>
                            <input type="text" class="form-control" name="seo_keywords" value="{{ old('seo_keywords', $post->seo_keywords) }}">
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="d-flex justify-content-end gap-2 border-top pt-4 mt-4">
                        <a href="{{ route('admin.blog.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Update Article</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@include('admin.media.picker-modal')
@endsection
