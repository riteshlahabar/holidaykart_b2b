@extends('agent::layouts.panel')
@section('title', 'Profile & Documents')

@php($onFile = $vendor->documentTypesOnFile())

@section('content')
<div class="card">
    <div class="card-header"><h5>Business details</h5></div>
    <div class="card-body">
        <form method="POST" action="{{ route('agent.profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @if ($logoUrl)
                <div class="mb-3"><img src="{{ $logoUrl }}" alt="Your logo" style="max-height: 80px; max-width: 220px;"></div>
            @endif
            <div class="row g-3">
                @include('agent::partials.business-fields', ['locked' => true])
            </div>
            <h6 class="mt-4 mb-3">Address</h6>
            <div class="row g-3">
                @include('agent::partials.address-fields')
            </div>
            <h6 class="mt-4 mb-3">Add a document</h6>
            <div class="row g-3">
                @foreach (Modules\Vendor\Enums\DocumentType::cases() as $type)
                    @if ($type === Modules\Vendor\Enums\DocumentType::GstCertificate)
                        <x-agent::file name="documents[{{ $type->value }}]" id="documents_{{ $type->value }}" :label="$type->label()" help="Needed when you add or change the GST number. PDF, JPG or PNG, up to 5 MB" />
                    @elseif (! in_array($type->value, $onFile, true))
                        <x-agent::file name="documents[{{ $type->value }}]" id="documents_{{ $type->value }}" :label="$type->label()" />
                    @endif
                @endforeach
            </div>
            <button class="btn btn-primary mt-4" type="submit">Save</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h5>My documents</h5></div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light"><tr><th>Document</th><th>File</th><th>Uploaded</th><th></th></tr></thead>
                <tbody>
                    @forelse ($vendor->documents as $document)
                        <tr>
                            <td>{{ $document->type->label() }}</td>
                            <td>{{ $document->original_name }}</td>
                            <td>{{ $document->updated_at->timezone('Asia/Kolkata')->format('d/m/Y H:i') }}</td>
                            <td><a class="btn btn-outline-primary btn-sm" href="{{ route('agent.profile.document', $document->id) }}" target="_blank" rel="noopener">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">No documents uploaded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h5>Change password</h5></div>
    <div class="card-body">
        <form method="POST" action="{{ route('agent.profile.password') }}">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <x-agent::field name="current_password" label="Current password" type="password" col="col-md-4" autocomplete="current-password" required />
                <x-agent::field name="password" label="New password" type="password" col="col-md-4" autocomplete="new-password" help="At least 8 characters with letters and numbers" required />
                <x-agent::field name="password_confirmation" label="Confirm password" type="password" col="col-md-4" autocomplete="new-password" required />
            </div>
            <button class="btn btn-primary mt-4" type="submit">Change password</button>
        </form>
    </div>
</div>
@endsection
