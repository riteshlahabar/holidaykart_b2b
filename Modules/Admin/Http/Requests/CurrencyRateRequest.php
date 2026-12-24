<?php

namespace Modules\Admin\Http\Requests;

use Illuminate\Validation\Validator;
use Modules\Admin\Repositories\TradingCountryRepository;

class CurrencyRateRequest extends AdminRequest
{
    /** Sends a rejected form back to its own tab. */
    protected function getRedirectUrl(): string
    {
        session()->flash('settings_active_tab', 'currency');

        return route('admin.settings.index');
    }

    public function rules(): array
    {
        return [
            'rates' => 'required|array',
            'rates.*' => ['nullable', 'numeric', 'gt:0', 'lt:1000000', 'decimal:0,4'],
        ];
    }

    public function messages(): array
    {
        $messages = [];

        foreach (array_keys($this->typedRates()) as $currency) {
            $messages["rates.{$currency}.numeric"] = "Enter the {$currency} rate as a number.";
            $messages["rates.{$currency}.gt"] = "The {$currency} rate must be greater than 0.";
            $messages["rates.{$currency}.lt"] = "The {$currency} rate is too large.";
            $messages["rates.{$currency}.decimal"] = "The {$currency} rate can have at most 4 decimals.";
        }

        return $messages;
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $known = app(TradingCountryRepository::class)->foreignCurrencies();

            foreach (array_diff(array_keys($this->typedRates()), $known) as $currency) {
                $validator->errors()->add('rates', 'One of the currencies is not used by any trading country.');
            }
        }];
    }

    /** @return array<string, string> INR per 1 unit with 4 decimals, without the empty fields */
    public function rates(): array
    {
        $rates = array_filter($this->validated('rates'), fn ($rate) => $rate !== null && $rate !== '');

        return array_map(fn ($rate) => number_format((float) $rate, 4, '.', ''), $rates);
    }

    private function typedRates(): array
    {
        $rates = $this->input('rates');

        return is_array($rates) ? $rates : [];
    }
}
