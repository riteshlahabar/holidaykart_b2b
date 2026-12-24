{{-- $documents: from Modules\Admin\Services\BookingDocuments --}}
@if($documents !== [])
<div class="card card-custom mt-3">
    <div class="card-header">Documents</div>
    <div class="card-body">
        @foreach($documents as $document)
        <div class="mb-3 {{ $loop->last ? '' : 'pb-3 border-bottom' }}">
            <div class="small fw-semibold mb-2 text-dark">{{ $document['label'] }}</div>
            @if($document['url'] === null)
                <p class="text-muted small mb-0">File is not available.</p>
            @else
                @if($document['kind'] === 'image')
                    <a href="{{ $document['url'] }}" target="_blank" rel="noopener">
                        <img src="{{ $document['url'] }}" alt="{{ $document['label'] }}" class="img-fluid rounded border" style="max-height: 320px;">
                    </a>
                @else
                    <embed src="{{ $document['url'] }}#toolbar=0" type="application/pdf" class="w-100 rounded border" style="height: 280px;">
                @endif
                <a href="{{ $document['url'] }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary w-100 mt-2">
                    {{ $document['kind'] === 'pdf' ? 'Open PDF' : 'Open full size' }}
                </a>
            @endif
        </div>
        @endforeach
    </div>
</div>
@endif
