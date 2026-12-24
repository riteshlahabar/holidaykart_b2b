@if(isset($recentPosts) && $recentPosts->count() > 0)
<div class="home1-blog-section mb-100">
    <div class="container">
        <div class="row justify-content-center mb-50 wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
            <div class="col-xl-6 col-lg-8">
                <div class="section-title text-center">
                    <h2>{{ \App\Support\PageSettings::get('home_blog_title', 'Travel Tips & Stories') }}</h2>
                    <p>{{ \App\Support\PageSettings::get('home_blog_subtitle', 'Latest travel insights and inspiring stories from our team.') }}</p>
                </div>
            </div>
        </div>
        <div class="row gy-4">
            @foreach($recentPosts as $post)
            <div class="col-lg-4 col-md-6 wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
                <div class="blog-card">
                    <div class="blog-img">
                        <a href="{{ route('blog.details', $post->slug) }}">
                            <img src="{{ asset($post->featured_image ?: 'assets/img/home1/blog-img1.jpg') }}" alt="{{ $post->title }}">
                        </a>
                    </div>
                    <div class="blog-content">
                        <div class="blog-meta">
                            <span><i class="bi bi-calendar3"></i> {{ $post->created_at->timezone('Asia/Kolkata')->format('d/m/Y') }}</span>
                            @if($post->category)<span><i class="bi bi-tag"></i> {{ $post->category->name }}</span>@endif
                        </div>
                        <h5><a href="{{ route('blog.details', $post->slug) }}">{{ Str::limit($post->title, 60) }}</a></h5>
                        <p>{{ Str::limit(strip_tags($post->content), 120) }}</p>
                        <a href="{{ route('blog.details', $post->slug) }}" class="read-more">Read More <i class="bi bi-arrow-right"></i></a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        <div class="text-center mt-5">
            <a href="{{ route('blog') }}" class="primary-btn1">
                <span>View All Posts <i class="bi bi-arrow-right ms-2"></i></span>
                <span>View All Posts <i class="bi bi-arrow-right ms-2"></i></span>
            </a>
        </div>
    </div>
</div>
@endif
