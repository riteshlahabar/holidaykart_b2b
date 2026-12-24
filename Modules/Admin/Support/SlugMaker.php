<?php

namespace Modules\Admin\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class SlugMaker
{
    /**
     * Uses the slug typed by the admin, otherwise makes a free one from the name.
     *
     * @param  class-string<Model>  $model
     */
    public function make(string $model, ?string $typed, string $name, ?int $ignoreId = null): string
    {
        if ($typed !== null && $typed !== '') {
            return $typed;
        }

        $base = Str::slug($name) ?: Str::lower(Str::random(8));
        $slug = $base;

        for ($n = 2; $model::query()->where('slug', $slug)->whereKeyNot($ignoreId ?? 0)->exists(); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }
}
