<?php

namespace Modules\Admin\Http\Requests;

use App\Models\SmtpSetting;
use Illuminate\Contracts\Validation\ValidationRule;

class SmtpSettingRequest extends AdminRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Staff may open the page, but only an admin may change the mail server.
        return parent::authorize() && $this->user('web')->isAdmin();
    }

    /**
     * Prepare the data for validation (trim whitespace from string inputs).
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'host' => trim($this->host ?? ''),
            'port' => trim($this->port ?? ''),
            'username' => trim($this->username ?? ''),
            'password' => is_null($this->password) ? null : trim($this->password),
            'from_email' => trim($this->from_email ?? ''),
            'from_name' => trim($this->from_name ?? ''),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $hasSavedSetting = SmtpSetting::exists();
        $hasPasswordSaved = false;

        if ($hasSavedSetting) {
            $setting = SmtpSetting::first();
            $hasPasswordSaved = ! empty($setting->getRawOriginal('password'));
        }

        return [
            'host' => 'required|string|max:255',
            'port' => 'required|integer|min:1|max:65535',
            'username' => 'nullable|string|max:255',
            'password' => $hasPasswordSaved ? 'nullable|string' : 'required|string',
            'encryption' => 'required|in:tls,ssl,none',
            'from_email' => 'required|email|max:255',
            'from_name' => 'required|string|max:255',
            'status' => 'nullable|boolean',
        ];
    }

    /**
     * Custom messages for validation.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.required' => 'An SMTP password is required since no password is saved yet.',
            'encryption.in' => 'Encryption type must be TLS, SSL, or None.',
        ];
    }
}
