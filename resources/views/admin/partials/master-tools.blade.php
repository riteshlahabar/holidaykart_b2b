{{-- Expects: $path (route name of the list) --}}
<div class="dropdown">
    <button type="button" class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-download me-1"></i> Export</button>
    <ul class="dropdown-menu dropdown-menu-end">
        @foreach (['csv', 'xlsx', 'xls'] as $format)
            <li><a class="dropdown-item" href="{{ route("admin.{$path}.export", $format) }}">{{ strtoupper($format) }}</a></li>
        @endforeach
    </ul>
</div>
<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#importModal"><i class="bi bi-upload me-1"></i> Import</button>

@push('scripts')
<div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" action="{{ route("admin.{$path}.import") }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title h5" id="importModalTitle">Import</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">Export the list first and change that file. A row with an ID changes that record. A row with an empty ID adds a new one. If one row is wrong, nothing is saved.</p>
                <label class="form-label" for="importFile">File (CSV, XLSX or XLS) <span class="text-danger">*</span></label>
                <input type="file" id="importFile" name="import_file" accept=".csv,.xlsx,.xls" required class="form-control @error('import_file') is-invalid @enderror">
                @error('import_file')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">Import</button>
            </div>
        </form>
    </div>
</div>
@error('import_file')
<script>
    const importModal = document.getElementById('importModal');
    importModal.addEventListener('shown.bs.modal', () => document.getElementById('importFile').focus());
    bootstrap.Modal.getOrCreateInstance(importModal).show();
</script>
@enderror
@endpush
