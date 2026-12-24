@extends('layouts.frontend')

@section('title', 'Travel Blog - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))
@section('meta_description', 'Travel tips, destination guides, and inspiring stories from the HolidayKart team.')

@section('content')

    {{-- Page Banner --}}
    <div class="inner-banner-section">
        <div class="container">
            <div class="inner-banner-content">
                <h1>Travel Blog</h1>
                <ul class="bread-crumb">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li>Blog</li>
                </ul>
            </div>
        </div>
    </div>

    {{-- Blog Section --}}
    <div class="blog-listing-section mb-100 mt-60">
        <div class="container">
            <div class="row gy-4">

                {{-- Blog Posts Column --}}
                <div class="col-lg-8">

                    {{-- Search & Filter --}}
                    <form action="{{ route('blog') }}" method="GET" class="mb-40">
                        <div class="input-group">
                            <input type="text" name="keyword" class="form-control" placeholder="Search blog posts..." value="{{ request('keyword') }}">
                            @if(request('category'))
                            <input type="hidden" name="category" value="{{ request('category') }}">
                            @endif
                            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
                        </div>
                    </form>

                    {{-- Posts --}}
                    @forelse($posts as $post)
                    <article class="blog-card-horizontal mb-4 border rounded overflow-hidden wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
                        <div class="row g-0">
                            <div class="col-md-4">
                                <a href="{{ route('blog.details', $post->slug) }}">
                                    @if($post->featured_image)
                                        <img src="{{ asset($post->featured_image) }}" alt="{{ $post->title }}" style="width:100%; height:220px; object-fit:cover;">
                                    @else
                                        <img src="{{ asset('assets/img/home1/blog-img1.jpg') }}" alt="{{ $post->title }}" style="width:100%; height:220px; object-fit:cover;">
                                    @endif
                                </a>
                            </div>
                            <div class="col-md-8">
                                <div class="p-4 h-100 d-flex flex-column justify-content-center">
                                    <div class="blog-meta mb-2">
                                        <span class="text-muted small me-3">
                                            <i class="bi bi-calendar3 me-1"></i>{{ $post->created_at->timezone('Asia/Kolkata')->format('d/m/Y') }}
                                        </span>
                                        @if($post->category)
                                        <a href="{{ route('blog') }}?category={{ $post->category->slug }}" class="badge bg-primary text-decoration-none">
                                            {{ $post->category->name }}
                                        </a>
                                        @endif
                                    </div>
                                    <h4 class="mb-2">
                                        <a href="{{ route('blog.details', $post->slug) }}" class="text-decoration-none text-dark">{{ $post->title }}</a>
                                    </h4>
                                    <p class="text-muted mb-3">{{ Str::limit(strip_tags($post->content), 150) }}</p>
                                    <a href="{{ route('blog.details', $post->slug) }}" class="primary-btn1 d-inline-block align-self-start">
                                        <span>Read More <i class="bi bi-arrow-right ms-1"></i></span>
                                        <span>Read More <i class="bi bi-arrow-right ms-1"></i></span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </article>
                    @empty
                    <div class="text-center py-5">
                        <i class="bi bi-journal-text fs-1 text-muted d-block mb-3"></i>
                        <h5>No blog posts found</h5>
                        <p class="text-muted">Try a different search or check back soon!</p>
                    </div>
                    @endforelse

                    {{-- Pagination --}}
                    @if($posts->hasPages())
                    <div class="d-flex justify-content-center mt-4">
                        {{ $posts->withQueryString()->links() }}
                    </div>
                    @endif
                </div>

                {{-- Sidebar --}}
                <div class="col-lg-4">
                    <div class="blog-sidebar">

                        {{-- Categories --}}
                        @if($categories->count() > 0)
                        <div class="sidebar-widget mb-4 p-4 border rounded">
                            <h5 class="widget-title mb-3">Categories</h5>
                            <ul class="list-unstyled">
                                <li class="mb-2">
                                    <a href="{{ route('blog') }}" class="d-flex justify-content-between text-decoration-none {{ !request('category') ? 'fw-bold text-primary' : 'text-dark' }}">
                                        <span>All Posts</span>
                                        <span class="badge bg-secondary">{{ $posts->total() }}</span>
                                    </a>
                                </li>
                                @foreach($categories as $cat)
                                <li class="mb-2">
                                    <a href="{{ route('blog') }}?category={{ $cat->slug }}" class="d-flex justify-content-between text-decoration-none {{ request('category') === $cat->slug ? 'fw-bold text-primary' : 'text-dark' }}">
                                        <span>{{ $cat->name }}</span>
                                        <span class="badge bg-secondary">{{ $cat->posts_count }}</span>
                                    </a>
                                </li>
                                @endforeach
                            </ul>
                        </div>
                        @endif

                        {{-- Recent Posts --}}
                        @if($recentPosts->count() > 0)
                        <div class="sidebar-widget mb-4 p-4 border rounded">
                            <h5 class="widget-title mb-3">Recent Posts</h5>
                            @foreach($recentPosts as $rp)
                            <div class="recent-post d-flex gap-3 mb-3 pb-3 {{ !$loop->last ? 'border-bottom' : '' }}">
                                <a href="{{ route('blog.details', $rp->slug) }}" class="flex-shrink-0">
                                    @if($rp->featured_image)
                                        <img src="{{ asset($rp->featured_image) }}" alt="{{ $rp->title }}" style="width:70px; height:60px; object-fit:cover; border-radius:8px;">
                                    @else
                                        <img src="{{ asset('assets/img/home1/blog-img1.jpg') }}" alt="{{ $rp->title }}" style="width:70px; height:60px; object-fit:cover; border-radius:8px;">
                                    @endif
                                </a>
                                <div>
                                    <h6 class="mb-1 small"><a href="{{ route('blog.details', $rp->slug) }}" class="text-decoration-none text-dark">{{ Str::limit($rp->title, 50) }}</a></h6>
                                    <small class="text-muted">{{ $rp->created_at->timezone('Asia/Kolkata')->format('d/m/Y') }}</small>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @endif

                        {{-- Quick Contact CTA --}}
                        <div class="sidebar-widget p-4 border rounded" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                            <h5 class="mb-2">Plan Your Trip</h5>
                            <p class="small mb-3 opacity-75">Let our experts help you plan the perfect holiday.</p>
                            <a href="{{ route('contact') }}" class="btn btn-light btn-sm w-100">
                                <i class="bi bi-envelope me-2"></i> Get in Touch
                            </a>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </div>

@endsection
