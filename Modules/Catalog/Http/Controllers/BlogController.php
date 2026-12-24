<?php

namespace Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Modules\Catalog\Http\Requests\CatalogSearchRequest;
use Modules\Catalog\Repositories\BlogRepository;

class BlogController extends Controller
{
    private const SIDEBAR_POSTS = 5;

    public function __construct(private readonly BlogRepository $blog) {}

    public function index(CatalogSearchRequest $request): View
    {
        return view('frontend.blog', [
            'posts' => $this->blog->search($request->validated('keyword'), $request->validated('category')),
            'categories' => $this->blog->categories(),
            'recentPosts' => $this->blog->latest(self::SIDEBAR_POSTS),
        ]);
    }

    public function show(string $slug): View
    {
        $post = $this->blog->findLive($slug);

        return view('frontend.blog-details', [
            'post' => $post,
            'categories' => $this->blog->categories(),
            'recentPosts' => $this->blog->latest(self::SIDEBAR_POSTS, $post->id),
        ]);
    }
}
