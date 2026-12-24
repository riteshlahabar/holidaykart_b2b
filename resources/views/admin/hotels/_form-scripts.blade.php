@push('scripts')
<script>
    $(document).ready(function() {
        let galleryCount = {{ $galleryCounter ?? 0 }};

        $('#addGalleryImgBtn').on('click', function() {
            galleryCount++;
            const inputId = `gallery_input_${galleryCount}`;
            const previewId = `gallery_preview_${galleryCount}`;
            const rowId = `gallery_row_${galleryCount}`;
            const item = `
                <div class="gallery-item-row mb-3" id="${rowId}">
                    <div class="input-group mb-2">
                        <input type="text" class="form-control gallery-item" id="${inputId}" placeholder="uploads/your-image.jpg">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="openMediaPicker('${inputId}', '${previewId}')">
                            <i class="bi bi-images"></i> Browse
                        </button>
                        <button type="button" class="btn btn-danger btn-sm" onclick="$('#${rowId}').remove()">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                    <img id="${previewId}" src="" class="img-thumbnail d-none" style="max-height: 90px;">
                </div>
            `;
            $('#galleryContainer').append(item);
        });

        $('#hotelForm').on('submit', function() {
            const images = [];
            $('.gallery-item').each(function() {
                const val = $(this).val().trim();
                if (val) images.push(val);
            });
            $('#images_json').val(JSON.stringify(images));

            const featured = $('#hotel_image_input').val().trim();
            if (!featured && images.length > 0) {
                $('#hotel_image_input').val(images[0]);
            }
        });
    });
</script>
@endpush
