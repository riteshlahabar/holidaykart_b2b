<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Admin\Actions\DeleteRecord;
use Modules\Admin\Http\Requests\BlogPostRequest;
use Modules\Admin\Repositories\BlogCategoryRepository;
use Modules\Admin\Repositories\BlogPostRepository;
use Modules\Admin\Support\SlugMaker;

class BlogPostController extends Controller
{
    public function __construct(
        private readonly BlogPostRepository $posts,
        private readonly BlogCategoryRepository $categories,
        private readonly SlugMaker $slugs,
    ) {}

    public function index(): View
    {
        return view('admin.blog.index', ['posts' => $this->posts->paginate()]);
    }

    public function create(): View
    {
        return view('admin.blog.create', ['categories' => $this->categories->all()]);
    }

    public function store(BlogPostRequest $request): RedirectResponse
    {
        $this->posts->create($this->withSlug($request->validated()));

        return redirect()->route('admin.blog.index')->with('success', 'Blog post created successfully.');
    }

    public function edit(BlogPost $blog): View
    {
        return view('admin.blog.edit', ['post' => $blog, 'categories' => $this->categories->all()]);
    }

    public function update(BlogPostRequest $request, BlogPost $blog): RedirectResponse
    {
        $this->posts->update($blog, $this->withSlug($request->validated(), $blog->id));

        return redirect()->route('admin.blog.index')->with('success', 'Blog post updated successfully.');
    }

    public function destroy(BlogPost $blog, DeleteRecord $delete): RedirectResponse
    {
        $delete->handle($blog);

        return redirect()->route('admin.blog.index')->with('success', 'Blog post deleted successfully.');
    }

    private function withSlug(array $data, ?int $id = null): array
    {
        return ['slug' => $this->slugs->make(BlogPost::class, $data['slug'] ?? null, $data['title'], $id)] + $data;
    }
}
