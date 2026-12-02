<?php

namespace Tests\Fixtures;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Test-only endpoint whose errors Scramble must document in the API error shape.
 */
class ErrorDocsController
{
    public function store(Request $request): JsonResponse
    {
        $request->validate(['phone' => 'required|string']);

        Gate::authorize('fixture-ability');

        abort_if($request->input('phone') === 'none', 404);

        return response()->json(['ok' => true]);
    }
}
