<?php

namespace Modules\Shared\MasterData\Http;

use Illuminate\Foundation\Http\FormRequest;

/** The route middleware checks the role and permission. The file is read once and never stored. */
class ImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web') !== null;
    }

    public function rules(): array
    {
        return ['import_file' => ['bail', 'required', 'file', 'extensions:csv,xlsx,xls', 'max:5120']];
    }

    public function messages(): array
    {
        return [
            'import_file.required' => 'Please choose a file to import.',
            'import_file.extensions' => 'The file must be CSV, XLSX or XLS.',
            'import_file.max' => 'The file must not be larger than 5 MB.',
            'import_file.*' => 'The file could not be uploaded. It must not be larger than 5 MB.',
        ];
    }
}
