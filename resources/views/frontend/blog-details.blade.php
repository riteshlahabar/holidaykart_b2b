@extends('layouts.frontend')

@section('title', ($post->meta_title ?? $post->title) . ' - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))
@section('meta_description', $post->meta_description ?? Str::limit(strip_tags($post->content), 160))

@section('content')

    {{-- Hero Image --}}
    @if($post->featured_image)
    <div class="blog-hero mb-0" style="position: relative; max-height: 420px; overflow: hidden;">
        <img src="{{ asset($post->featured_image) }}" alt="{{ $post->title }}" style="width:100%; height:420px; object-fit:cover;">
        <div style="position:absolute; inset:0; background: linear-gradient(to bottom, transparent 30%, rgba(0,0,0,0.7));"></div>
    </div>
    @endif

    {{-- Blog Details Section --}}
    <div class="blog-details-section mb-100 mt-60">
        <div class="container">

            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('blog') }}">Blog</a></li>
                    <li class="breadcrumb-item active">{{ Str::limit($post->title, 40) }}</li>
                </ol>
            </nav>

            <div class="row gy-4">

                {{-- Post Content --}}
                <div class="col-lg-8">
                    <article class="blog-post-article">
                        {{-- Meta --}}
                        <div class="blog-meta mb-3 d-flex flex-wrap gap-3">
                            <span class="text-muted">
                                <i class="bi bi-calendar3 me-1"></i>{{ $post->created_at->timezone('Asia/Kolkata')->format('d/m/Y') }}
                            </span>
                            @if($post->category)
                            <a href="{{ route('blog') }}?category={{ $post->category->slug }}" class="badge bg-primary text-decoration-none py-2 px-3">
                                {{ $post->category->name }}
                            </a>
                            @endif
                        </div>

                        <h1 class="mb-4">{{ $post->title }}</h1>

                        {{-- Post Body --}}
                        <div class="post-body" style="line-height: 1.9; font-size: 1.05rem;">
                            {!! nl2br(e($post->content)) !!}
                        </div>

                        {{-- Tags --}}
                        @if($post->tags)
                        <div class="post-tags mt-4 pt-4 border-top">
                            <strong>Tags:</strong>
                            @foreach((is_array($post->tags) ? $post->tags : explode(',', $post->tags)) as $tag)
                            @if(trim($tag))
                            <a href="{{ route('blog') }}?keyword={{ urlencode(trim($tag)) }}" class="badge bg-secondary text-decoration-none me-1">{{ trim($tag) }}</a>
                            @endif
                            @endforeach
                        </div>
                        @endif

                        {{-- Social Share --}}
                        <div class="post-share mt-4 pt-4 border-top d-flex align-items-center gap-3">
                            <strong>Share:</strong>
                            <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(request()->url()) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-facebook me-1"></i> Facebook
                            </a>
                            <a href="https://twitter.com/intent/tweet?url={{ urlencode(request()->url()) }}&text={{ urlencode($post->title) }}" target="_blank" class="btn btn-sm btn-outline-info">
                                <i class="bi bi-twitter me-1"></i> Twitter
                            </a>
                            <a href="https://wa.me/?text={{ urlencode($post->title . ' ' . request()->url()) }}" target="_blank" class="btn btn-sm btn-outline-success">
                                <i class="bi bi-whatsapp me-1"></i> WhatsApp
                            </a>
                        </div>
                    </article>
                </div>

                {{-- Sidebar --}}
                <div class="col-lg-4">
                    <div class="blog-sidebar">

                        {{-- Categories --}}
                        @if($categories->count() > 0)
                        <div class="sidebar-widget mb-4 p-4 border rounded">
                            <h5 class="widget-title mb-3">Categories</h5>
                            <ul class="list-unstyled">
                                @foreach($categories as $cat)
                                <li class="mb-2">
                                    <a href="{{ route('blog') }}?category={{ $cat->slug }}" class="d-flex justify-content-between text-decoration-none text-dark">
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

                        {{-- CTA --}}
                        <div class="sidebar-widget p-4 border rounded" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                            <h5 class="mb-2">Ready to Travel?</h5>
                            <p class="small mb-3 opacity-75">Browse our curated packages and plan your next adventure.</p>
                            <a href="{{ route('packages') }}" class="btn btn-light btn-sm w-100">
                                <i class="bi bi-suitcase-lg me-2"></i> View Packages
                            </a>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </div>

@endsection
