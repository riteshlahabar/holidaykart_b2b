@extends('layouts.admin')

@section('title', 'Blog Categories')
@section('page-title', 'Manage Blog Categories')

@section('content')
<div class="row">
    <!-- Category Creation Form -->
    <div class="col-lg-4">
        <div class="card card-custom">
            <div class="card-header">
                <span>Create New Category</span>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.blog-categories.store') }}" method="POST">
                    @csrf
                    
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Category Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" placeholder="e.g. Travel Guides" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">SEO URL Slug (Optional)</label>
                        <input type="text" class="form-control" name="slug" placeholder="e.g. travel-guides">
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-plus-circle me-1"></i> Add Category</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Category Listing Table -->
    <div class="col-lg-8">
        <div class="card card-custom">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>All Categories</span>
                <div class="d-flex flex-wrap gap-2">
                    @include('admin.partials.master-tools', ['path' => 'blog-categories'])
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">ID</th>
                                <th>Name</th>
                                <th>Slug</th>
                                <th>Linked Posts</th>
                                <th>Status</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($categories as $cat)
                                <tr>
                                    <td class="ps-4 text-muted small">{{ $cat->id }}</td>
                                    <td class="fw-semibold">{{ $cat->name }}</td>
                                    <td>{{ $cat->slug }}</td>
                                    <td>
                                        {{ \App\Models\BlogPost::where('category_id', $cat->id)->count() }} posts
                                    </td>
                                    <td>@include('admin.partials.master-toggle', ['path' => 'blog-categories', 'record' => $cat, 'name' => $cat->name])</td>
                                    <td class="text-end pe-4">
                                        <div class="d-flex justify-content-end gap-2">
                                            <!-- Simple modal or inline edit could be used. We'll offer a delete directly -->
                                            <form action="{{ route('admin.blog-categories.destroy', $cat->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this category? All linked posts will be uncategorized.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger btn-sm rounded-circle" title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="bi bi-tags fs-1 d-block mb-2"></i>
                                        No categories found. Create one on the left.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
