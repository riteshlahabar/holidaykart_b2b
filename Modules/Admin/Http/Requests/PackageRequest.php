<?php

namespace Modules\Admin\Http\Requests;

class PackageRequest extends TravelPackageRequest
{
    public function packageType(): string
    {
        return 'package';
    }

    protected function typeRules(): array
    {
        return ['base_price' => 'required|numeric|min:0'];
    }
}
