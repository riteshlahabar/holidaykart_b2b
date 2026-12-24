{{-- Expects: $onFile (types already uploaded), $mandatory (PAN card and address proof are needed) --}}
@foreach (Modules\Vendor\Enums\DocumentType::cases() as $type)
    @php($has = in_array($type->value, $onFile, true))
    @php($isGst = $type === Modules\Vendor\Enums\DocumentType::GstCertificate)
    <x-agent::file name="documents[{{ $type->value }}]" id="documents_{{ $type->value }}" :label="$type->label()"
        :required="$mandatory && ! $isGst && ! $has"
        :help="($has ? 'On file. Choose a file only to replace it. ' : ($isGst && $mandatory ? 'Needed if you give a GST number. ' : '')).'PDF, JPG or PNG, up to 5 MB'" />
@endforeach
