@extends('layouts.admin')

@section('title', 'Media Manager')
@section('page-title', 'Media Manager')

@section('content')
<div class="row">
    <!-- Upload and Folder Navigation Panel -->
    <div class="col-lg-3">
        <!-- Directory Creator -->
        <div class="card card-custom mb-4">
            <div class="card-header">
                <span>Folders</span>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    @foreach($folders as $folder)
                        <a href="{{ route('admin.media.index', ['folder' => $folder]) }}" class="list-group-item list-group-item-action d-flex align-items-center {{ $currentFolder === $folder ? 'active' : '' }}">
                            <i class="bi bi-folder-fill text-warning me-2"></i>
                            <span class="text-truncate">{{ $folder === '/' ? 'Root' : $folder }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Uploader -->
        <div class="card card-custom">
            <div class="card-header">
                <span>Upload Media</span>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.media.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="folder" value="{{ $currentFolder }}">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Target Destination</label>
                        <input type="text" class="form-control form-control-sm bg-light" value="{{ $currentFolder }}" disabled>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Choose File <span class="text-danger">*</span></label>
                        <input type="file" class="form-control form-control-sm @error('file') is-invalid @enderror" name="file" accept=".png,.jpg,.jpeg,image/png,image/jpeg" required>
                        @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">PNG or JPEG photo, up to 10 MB.</div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-upload me-1"></i> Upload File</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Media Library Grid -->
    <div class="col-lg-9">
        <div class="card card-custom">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Files in Directory: <strong class="text-primary">{{ $currentFolder }}</strong></span>
            </div>
            <div class="card-body">
                @if(count($files) === 0)
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-images fs-1 d-block mb-2"></i>
                        This folder contains no files. Upload an image on the left.
                    </div>
                @else
                    <div class="row row-cols-2 row-cols-md-4 g-3">
                        @foreach($files as $file)
                            @php
                                $isImage = str_starts_with($file->mime_type, 'image/');
                                $fileUrl = asset($file->filepath);
                            @endphp
                            <div class="col">
                                <div class="card h-100 shadow-sm border border-light-subtle overflow-hidden">
                                    
                                    @if($isImage)
                                        <div style="height: 140px;" class="bg-light d-flex align-items-center justify-content-center overflow-hidden">
                                            <img src="{{ $fileUrl }}" class="img-fluid object-fit-cover w-100 h-100" alt="{{ $file->filename }}">
                                        </div>
                                    @else
                                        <div style="height: 140px;" class="bg-light d-flex align-items-center justify-content-center">
                                            <i class="bi bi-file-earmark-text fs-1 text-secondary"></i>
                                        </div>
                                    @endif
                                    
                                    <div class="card-body p-2 border-top">
                                        <p class="card-text small text-truncate fw-semibold mb-1" title="{{ $file->filename }}">{{ $file->filename }}</p>
                                        <span class="text-muted small d-block mb-2">{{ number_format($file->size / 1024, 1) }} KB</span>
                                        <div class="d-flex gap-1 flex-wrap">
                                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="copyToClipboard(@js($file->filepath), this)" title="Copy path">
                                                <i class="bi bi-link-45deg"></i>
                                            </button>
                                            <a href="{{ $fileUrl }}" target="_blank" class="btn btn-outline-primary btn-sm" title="View">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <form action="{{ route('admin.media.destroy', $file->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this file permanently?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
    function copyToClipboard(text, btn) {
        navigator.clipboard.writeText(text).then(function() {
            const originalHtml = btn.innerHTML;
            btn.innerHTML = '<i class="bi bi-check-lg text-success"></i>';
            btn.classList.add('btn-success');
            btn.classList.remove('btn-light');
            setTimeout(function() {
                btn.innerHTML = originalHtml;
                btn.classList.remove('btn-success');
                btn.classList.add('btn-light');
            }, 1500);
        });
    }
</script>
@endsection
