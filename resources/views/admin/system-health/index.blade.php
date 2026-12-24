@extends('layouts.admin')
@section('title', 'Database Health')
@section('page-title', 'Database Health')
@section('content')

<div class="alert alert-info small">
    <i class="bi bi-info-circle me-1"></i>
    This checks every table your app's migrations expect against what actually exists in the database — useful if a table was
    accidentally dropped (e.g. via phpMyAdmin). Simply re-running <code>php artisan migrate</code> will <strong>not</strong> fix a
    manually-dropped table, since Laravel already thinks that migration ran. Use the tool below instead.
</div>

<div class="card card-custom mb-4">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-check-circle text-success me-1"></i> Present tables ({{ count($present) }})</span>
        <a href="{{ route('admin.system-health.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-clockwise me-1"></i> Re-check</a>
    </div>
    <div class="card-body">
        @if(empty($present))
            <p class="text-muted mb-0">None found.</p>
        @else
            <div class="d-flex flex-wrap gap-2">
                @foreach($present as $table)
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-2">
                        <i class="bi bi-check-lg me-1"></i>{{ $table }}
                    </span>
                @endforeach
            </div>
        @endif
    </div>
</div>

<div class="card card-custom">
    <div class="card-header">
        <i class="bi bi-exclamation-triangle text-danger me-1"></i> Missing tables ({{ count($missing) }})
    </div>
    <div class="card-body">
        @if(empty($missing))
            <p class="text-success mb-0"><i class="bi bi-check-circle-fill me-1"></i> All expected tables exist. Your database schema looks healthy.</p>
        @else
            <p class="text-muted small">Select the tables you want to (re)create, then click <strong>Create Selected Tables</strong>. The exact <code>CREATE TABLE</code> SQL is shown below each one — you can also copy it and run it manually in phpMyAdmin instead.</p>

            <form action="{{ route('admin.system-health.fix') }}" method="POST">
                @csrf
                @foreach($missing as $table)
                <div class="border rounded-3 p-3 mb-3">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="tables[]" value="{{ $table }}" id="fix_{{ $table }}" {{ isset($sql[$table]) ? 'checked' : 'disabled' }}>
                        <label class="form-check-label fw-semibold text-danger" for="fix_{{ $table }}">
                            <i class="bi bi-table me-1"></i>{{ $table }}
                        </label>
                    </div>

                    @if(isset($sql[$table]))
                        <div class="position-relative">
                            <pre class="bg-dark text-light p-3 rounded-3 small mb-0" style="max-height: 220px; overflow:auto;" id="sql_{{ $table }}">{{ $sql[$table] }}</pre>
                            <button type="button" class="btn btn-sm btn-outline-light position-absolute top-0 end-0 m-2" onclick="copySql('sql_{{ $table }}')">
                                <i class="bi bi-clipboard"></i> Copy SQL
                            </button>
                        </div>
                    @else
                        <div class="alert alert-warning small mb-0">
                            Could not auto-generate SQL for this table. Please run <code>php artisan migrate</code> for it, or check the related migration file manually.
                        </div>
                    @endif
                </div>
                @endforeach

                <button type="submit" class="btn btn-danger" onclick="return confirm('This will run CREATE TABLE for every checked table directly on your live database. Continue?')">
                    <i class="bi bi-hammer me-1"></i> Create Selected Tables
                </button>
            </form>
        @endif
    </div>
</div>

<script>
function copySql(id) {
    var el = document.getElementById(id);
    if (!el) return;
    navigator.clipboard.writeText(el.textContent).then(function () {
        var btn = event.target.closest('button');
        var original = btn.innerHTML;
        btn.innerHTML = '<i class="bi bi-check-lg"></i> Copied!';
        setTimeout(function () { btn.innerHTML = original; }, 1500);
    });
}
</script>
@endsection
