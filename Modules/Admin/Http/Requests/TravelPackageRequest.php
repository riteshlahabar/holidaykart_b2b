<?php

namespace Modules\Admin\Http\Requests;

use App\Models\TravelPackage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Admin\Support\JsonField;

/** Fields shared by the package form and the activity form. */
abstract class TravelPackageRequest extends AdminRequest
{
    abstract protected function typeRules(): array;

    /** "package" or "activity"; also the name of the route parameter. */
    abstract public function packageType(): string;

    public function rules(): array
    {
        $rules = [
            'title' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('travel_packages', 'slug')->ignore($this->recordId($this->packageType()))],
            'overview' => 'nullable|string',
            'package_details' => 'nullable|string',
            'policies' => 'nullable|string',
            'package_options' => 'nullable|string',
            'package_rates' => 'nullable|string',
            'duration' => 'required|string|max:255',
            'location' => 'required|string|max:255',
            'trading_country_id' => 'required|exists:trading_countries,id',
            'featured_image' => 'nullable|string',
            'itinerary' => 'nullable|string',
            'inclusions' => 'nullable|string',
            'exclusions' => 'nullable|string',
            'gallery' => 'nullable|string',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string',
            'seo_keywords' => 'nullable|string',
            'card_boxes' => 'nullable|string',
            'inquiry_only' => 'nullable|boolean',
            'status' => 'required|in:published,draft',
            'featured' => 'nullable|boolean',
            'person_pricing' => 'nullable',
            'tax_ids' => 'nullable|array',
            'tax_ids.*' => 'exists:taxes,id',
            'admin_commission' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'package_info_sections' => 'nullable|array',
        ];

        foreach (array_keys(TravelPackage::packageInfoSectionDefinitions()) as $section) {
            $rules['package_info_sections.'.$section] = 'nullable|string';
        }

        return $rules + $this->typeRules();
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->filled('itinerary') && JsonField::decode($this->input('itinerary')) === null) {
                $validator->errors()->add('itinerary', 'Itinerary data is invalid.');
            }
        }];
    }
}
