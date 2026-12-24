<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Admin\Actions\DeleteRecord;
use Modules\Admin\Http\Requests\BlogCategoryRequest;
use Modules\Admin\Repositories\BlogCategoryRepository;
use Modules\Admin\Support\SlugMaker;

class BlogCategoryController extends Controller
{
    public function __construct(
        private readonly BlogCategoryRepository $categories,
        private readonly SlugMaker $slugs,
    ) {}

    public function index(): View
    {
        return view('admin.blog-categories.index', ['categories' => $this->categories->withPostCounts()]);
    }

    public function store(BlogCategoryRequest $request): RedirectResponse
    {
        $this->categories->create($this->withSlug($request->validated()));

        return redirect()->route('admin.blog-categories.index')->with('success', 'Category created successfully.');
    }

    public function update(BlogCategoryRequest $request, BlogCategory $category): RedirectResponse
    {
        $this->categories->update($category, $this->withSlug($request->validated(), $category->id));

        return redirect()->route('admin.blog-categories.index')->with('success', 'Category updated successfully.');
    }

    public function destroy(BlogCategory $category, DeleteRecord $delete): RedirectResponse
    {
        $delete->handle($category);

        return redirect()->route('admin.blog-categories.index')->with('success', 'Category deleted successfully.');
    }

    private function withSlug(array $data, ?int $id = null): array
    {
        return ['slug' => $this->slugs->make(BlogCategory::class, $data['slug'] ?? null, $data['name'], $id)] + $data;
    }
}
