<?php

namespace Modules\Shared\MasterData;

use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Route;
use Illuminate\Support\Str;

/** Checks an imported row with the rules of the admin form, so both accept exactly the same values. */
final class RowValidator
{
    public function __construct(
        private readonly Container $container,
        private readonly Factory $validation,
    ) {}

    /**
     * The row as the form would send it, after the form's own clean-up such as an upper-case coupon code.
     *
     * @param  list<Column>  $columns
     * @param  array<string, mixed>  $row  column key => value
     */
    public function request(Master $master, array $columns, array $row, ?Model $record): FormRequest
    {
        $input = [];
        foreach ($columns as $column) {
            $input[$column->input] = $row[$column->key];
        }

        $request = $master->formRequest($record !== null)::create('/', 'POST', $input);
        $route = new Route('POST', '/', []);
        $route->parameters = $record ? [$master->routeParameter() => $record] : [];
        $request->setContainer($this->container)->setRouteResolver(fn () => $route);
        (fn () => $this->prepareForValidation())->call($request);

        return $request;
    }

    /**
     * @param  list<Column>  $columns  the columns to check
     * @return list<string>
     */
    public function errors(FormRequest $request, array $columns): array
    {
        $labels = [];
        foreach ($columns as $column) {
            $labels[$column->input] = $labels[$column->input.'.*'] = $column->label;
        }

        $rules = array_filter(
            $request->rules(),
            fn (string $field) => isset($labels[Str::before($field, '.')]),
            ARRAY_FILTER_USE_KEY,
        );

        return $this->validation->make($request->all(), $rules, $request->messages(), $labels)->errors()->all();
    }
}
