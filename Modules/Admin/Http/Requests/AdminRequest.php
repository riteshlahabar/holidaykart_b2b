<?php

namespace Modules\Admin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** The route middleware checks the role and permission; this only makes sure an admin user is logged in. */
abstract class AdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web') !== null;
    }

    /** The record being edited, or null on a create form. */
    protected function recordId(string $parameter): ?int
    {
        $record = $this->route($parameter);

        if ($record === null) {
            return null;
        }

        return (int) (is_object($record) ? $record->getKey() : $record);
    }
}
