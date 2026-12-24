<!-- Media Picker Modal -->
<div class="modal fade" id="mediaPickerModal" tabindex="-1" aria-labelledby="mediaPickerModalLabel" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="mediaPickerModalLabel">Select Media</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <!-- Quick Upload -->
                    <div class="col-md-4 border-end">
                        <h6 class="fw-semibold mb-3">Upload New File</h6>
                        <form id="quickMediaUploadForm" enctype="multipart/form-data" method="post" action="#" onsubmit="return false;">
                            <div class="mb-3">
                                <label class="form-label small">Choose File <span class="text-danger">*</span></label>
                                <input type="file" class="form-control" name="file" id="mediaPickerFile" required>
                                <input type="hidden" name="kind" id="mediaPickerKind" value="photo">
                                <div class="form-text" id="mediaPickerHint"></div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small">Target Folder</label>
                                <input type="text" class="form-control" name="folder" value="/" placeholder="/packages">
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm w-100">Upload and Select</button>
                        </form>
                        <div id="quickUploadMessage" class="mt-2 small"></div>
                    </div>
                    
                    <!-- Media Library Grid -->
                    <div class="col-md-8">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-semibold mb-0">Media Library</h6>
                            <select id="mediaPickerFolderSelect" class="form-select form-select-sm w-auto">
                                <option value="/">Root ( / )</option>
                            </select>
                        </div>
                        
                        <div class="row row-cols-3 g-3" id="mediaPickerFilesGrid" style="min-height: 200px;">
                            <!-- Dynamically loaded via Ajax -->
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    let activeMediaInputId = null;
    let activeMediaPreviewId = null;
    const mediaKinds = {
        photo: { accept: '.png,.jpg,.jpeg,image/png,image/jpeg', hint: 'PNG or JPEG photo, up to 10 MB.' },
        video: { accept: '.mp4,.webm,video/mp4,video/webm', hint: 'MP4 or WebM video, up to 10 MB.' }
    };
    const mediaAssetBase = @json(asset(''));

    // kind is "photo" everywhere; only a hero banner slide of the type Video passes "video"
    function openMediaPicker(inputId, previewId = null, kind = 'photo') {
        activeMediaInputId = inputId;
        activeMediaPreviewId = previewId;
        document.getElementById('mediaPickerKind').value = kind;
        document.getElementById('mediaPickerFile').accept = mediaKinds[kind].accept;
        document.getElementById('mediaPickerHint').textContent = mediaKinds[kind].hint;
        $('#quickUploadMessage').empty();
        loadMediaPickerFolders();
        loadMediaPickerFiles('/');
        const modal = new bootstrap.Modal(document.getElementById('mediaPickerModal'));
        modal.show();
    }

    function loadMediaPickerFolders() {
        $.ajax({
            url: "{{ route('admin.media.index') }}?ajax=1",
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                const select = $('#mediaPickerFolderSelect');
                select.empty();
                response.folders.forEach(function(folder) {
                    select.append($('<option>', { value: folder, text: folder }));
                });
                select.val(response.currentFolder);
            }
        });
    }

    function loadMediaPickerFiles(folder = '/') {
        const grid = $('#mediaPickerFilesGrid');
        grid.html('<div class="col-12 text-center py-5 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading media...</div>');

        $.ajax({
            url: "{{ route('admin.media.index') }}?ajax=1&folder=" + encodeURIComponent(folder),
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                grid.empty();
                if (response.files.length === 0) {
                    grid.html('<div class="col-12 text-center py-5 text-muted">No media files in this folder.</div>');
                    return;
                }

                response.files.forEach(function(file) {
                    const isImage = file.mime_type.startsWith('image/');
                    const assetUrl = mediaAssetBase + file.filepath;
                    const preview = isImage
                        ? $('<img>', { src: assetUrl, class: 'card-img-top object-fit-cover', alt: '' }).css('height', '100px')
                        : $('<div class="bg-light d-flex align-items-center justify-content-center" style="height: 100px;"><i class="bi bi-file-earmark fs-1 text-secondary"></i></div>');
                    const name = $('<p>', { class: 'card-text small text-truncate mb-0', title: file.filename, text: file.filename });

                    // Built from elements, so a file name can never be read as HTML.
                    const card = $('<div class="col">').append(
                        $('<div class="card h-100 shadow-sm clickable-media-card" style="cursor: pointer;">')
                            .data('filepath', file.filepath)
                            .append(preview, $('<div class="card-body p-2">').append(name))
                    );
                    grid.append(card);
                });
            }
        });
    }

    function selectMediaFile(filepath) {
        if (activeMediaInputId) {
            const inputEl = document.getElementById(activeMediaInputId);
            inputEl.value = filepath;
            inputEl.dispatchEvent(new Event('input', { bubbles: true }));

            if (activeMediaPreviewId) {
                const previewEl = document.getElementById(activeMediaPreviewId);
                if (previewEl) {
                    const assetUrl = mediaAssetBase + filepath;
                    if (previewEl.tagName === 'VIDEO') {
                        previewEl.src = assetUrl;
                    } else if (previewEl.tagName === 'IMG') {
                        previewEl.src = assetUrl;
                        previewEl.classList.remove('d-none');
                    }
                }
            }
        }

        const modalEl = document.getElementById('mediaPickerModal');
        const modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();
    }

    $(document).ready(function() {
        $('#mediaPickerFilesGrid').on('click', '.clickable-media-card', function() {
            selectMediaFile($(this).data('filepath'));
        });

        $('#mediaPickerFolderSelect').on('change', function() {
            loadMediaPickerFiles($(this).val());
        });

        $('#quickMediaUploadForm').on('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const msg = $('#quickUploadMessage');
            msg.html('<span class="text-info">Uploading...</span>');

            $.ajax({
                url: "{{ route('admin.media.store') }}",
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function(response) {
                    if (response.success) {
                        msg.html('<span class="text-success">Uploaded!</span>');
                        selectMediaFile(response.media.filepath);
                        $('#quickMediaUploadForm')[0].reset();
                    } else {
                        msg.html('<span class="text-danger">Upload failed.</span>');
                    }
                },
                error: function(xhr) {
                    let errorText = 'Upload failed.';
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        errorText = Object.values(xhr.responseJSON.errors).flat().join(' ');
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorText = xhr.responseJSON.message;
                    }
                    msg.empty().append($('<span class="text-danger">').text(errorText));
                }
            });
        });

        if (window.location.search.includes('file=')) {
            window.history.replaceState({}, document.title, window.location.pathname);
        }
    });
</script>
@endpush
