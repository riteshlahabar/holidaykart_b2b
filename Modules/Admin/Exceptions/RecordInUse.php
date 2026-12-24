<?php

namespace Modules\Admin\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/** Thrown when an admin tries to delete a record that other records still need. */
class RecordInUse extends RuntimeException implements ShouldntReport
{
    public function render(Request $request): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $this->getMessage()], 422)
            : back()->with('error', $this->getMessage());
    }
}
