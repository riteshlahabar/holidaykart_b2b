<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Admin\Http\Requests\MediaUploadRequest;
use Modules\Admin\Repositories\MediaRepository;
use Modules\Admin\Services\MediaService;

class MediaController extends Controller
{
    public function __construct(
        private readonly MediaService $media,
        private readonly MediaRepository $files,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        $currentFolder = $request->string('folder', '/')->value() ?: '/';
        $files = $this->files->inFolder($currentFolder);
        $folders = $this->files->folders();

        return $this->wantsJson($request)
            ? response()->json(compact('files', 'folders', 'currentFolder'))
            : view('admin.media.index', compact('files', 'folders', 'currentFolder') + ['mediaFiles' => $files]);
    }

    public function store(MediaUploadRequest $request): JsonResponse|RedirectResponse
    {
        $media = $this->media->upload($request->file('file'), $request->validated('folder'), $request->allowedTypes());

        return $this->wantsJson($request)
            ? response()->json(['success' => true, 'media' => $media])
            : back()->with('success', 'File uploaded successfully.');
    }

    public function destroy(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $this->media->delete($this->files->find((int) $id));

        return $this->wantsJson($request)
            ? response()->json(['success' => true])
            : back()->with('success', 'File deleted successfully.');
    }

    private function wantsJson(Request $request): bool
    {
        return $request->ajax() || $request->wantsJson() || $request->boolean('ajax');
    }
}
