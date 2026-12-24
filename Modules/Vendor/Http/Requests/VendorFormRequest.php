<?php

namespace Modules\Vendor\Http\Requests;

use App\Support\IndianStates;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Vendor\Enums\DocumentType;
use Modules\Vendor\Models\B2bVendor;
use Modules\Vendor\Support\VendorSubmission;

/** Formats and messages shared by every form that edits a travel agent. */
abstract class VendorFormRequest extends FormRequest
{
    private const MAX_FILE_KB = 5120;

    private const MAX_LOGO_KB = 2048;

    /** Details and files as one object. Anything not validated is left out. */
    public function submission(): VendorSubmission
    {
        $valid = $this->validated();

        return new VendorSubmission(
            collect($valid)->except(['logo', 'documents'])->all(),
            $valid['logo'] ?? null,
            array_filter($valid['documents'] ?? []),
        );
    }

    protected function prepareForValidation(): void
    {
        $this->reformat('email', fn (string $value) => mb_strtolower($value));
        $this->reformat('pan_number', fn (string $value) => strtoupper(preg_replace('/\s+/', '', $value)));
        $this->reformat('gst_number', fn (string $value) => strtoupper(preg_replace('/\s+/', '', $value)));
        $this->reformat('phone', fn (string $value) => preg_replace('/^(\+?91|0)(?=\d{10}$)/', '', preg_replace('/[\s-]+/', '', $value)));
    }

    /** @return array<string, array<int, mixed>> */
    protected function detailRules(?B2bVendor $vendor = null): array
    {
        return [
            'business_name' => ['required', 'string', 'max:150'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'regex:/^[6-9][0-9]{9}$/D', Rule::unique(B2bVendor::class)->ignore($vendor)],
            'email' => ['required', 'string', 'email', 'max:190', Rule::unique(B2bVendor::class)->ignore($vendor)],
            'pan_number' => ['required', 'string', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/D'],
            'gst_number' => ['nullable', 'string', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/D'],
            'address' => ['required', 'string', 'max:255'],
            'area' => ['required', 'string', 'max:150'],
            'city' => ['required', 'string', 'max:150'],
            'landmark' => ['nullable', 'string', 'max:150'],
            'district' => ['required', 'string', 'max:150'],
            'state' => ['required', 'string', Rule::in(IndianStates::list())],
            'pincode' => ['required', 'string', 'regex:/^[1-9][0-9]{5}$/D'],
        ];
    }

    /** Only for the admin forms: vendors must never set their own discount. */
    protected function discountRules(): array
    {
        return ['discount_percent' => ['required', 'numeric', 'decimal:0,2', 'between:0,99']];
    }

    /**
     * @param  array<string, mixed>  $conditions  extra rule per DocumentType value; documents are optional otherwise
     * @return array<string, array<int, mixed>>
     */
    protected function fileRules(array $conditions = []): array
    {
        $types = array_column(DocumentType::cases(), 'value');
        $rules = [
            'logo' => [
                'bail', 'nullable', 'file', 'mimetypes:image/png,image/jpeg', 'extensions:png,jpg,jpeg',
                'max:'.self::MAX_LOGO_KB, 'dimensions:max_width=3000,max_height=3000',
            ],
            'documents' => ['nullable', 'array:'.implode(',', $types)],
        ];

        foreach ($types as $type) {
            $rules["documents.$type"] = array_values(array_filter([
                $conditions[$type] ?? null, 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.self::MAX_FILE_KB,
            ]));
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'required' => 'Please enter the :attribute.',
            'state.required' => 'Please select the state.',
            'state.in' => 'Please select a state from the list.',
            'phone.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'phone.unique' => 'This mobile number is already registered.',
            'email.unique' => 'This email is already registered.',
            'pan_number.regex' => 'Enter a valid PAN, for example ABCDE1234F.',
            'gst_number.regex' => 'Enter a valid 15-character GST number, for example 27ABCDE1234F1Z5.',
            'pincode.regex' => 'Enter a valid 6-digit pincode.',
            'discount_percent.*' => 'Enter a discount from 0 to 99, with up to 2 decimals.',
            'logo.mimetypes' => 'Only PNG and JPEG photos are allowed.',
            'logo.extensions' => 'Only PNG and JPEG photos are allowed.',
            'logo.*' => 'The logo must be up to 2 MB and 3000 x 3000 pixels.',
            'documents.*.required' => 'Please upload the :attribute.',
            'documents.*.required_with' => 'Please upload the GST certificate for this GST number.',
            'documents.*.prohibited' => 'The :attribute is already on file. Contact Holiday Kart to change it.',
            'documents.*.mimes' => 'The :attribute must be a PDF, JPG or PNG file.',
            'documents.*.max' => 'The :attribute must not be larger than 5 MB.',
            'documents.*.uploaded' => 'The :attribute could not be uploaded. It must not be larger than 5 MB.',
            'password.confirmed' => 'The two passwords do not match.',
        ];
    }

    public function attributes(): array
    {
        $names = [
            'name' => 'contact person', 'phone' => 'mobile number', 'pan_number' => 'PAN',
            'gst_number' => 'GST number', 'area' => 'area / locality', 'city' => 'city / village',
        ];

        foreach (DocumentType::cases() as $type) {
            $names["documents.{$type->value}"] = $type->label();
        }

        return $names;
    }

    /** @param callable(string): string $change */
    private function reformat(string $field, callable $change): void
    {
        $value = $this->input($field);

        if (is_string($value)) {
            $this->merge([$field => $change($value)]);
        }
    }
}
