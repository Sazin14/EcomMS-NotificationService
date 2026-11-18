<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

trait ReadsIdentity
{
    protected function customerId(Request $request): int
    {
        return (int) $request->attributes->get('user_id');
    }

    protected function staffId(Request $request): int
    {
        return (int) $request->attributes->get('user_id');
    }

    /** @return string[] */
    protected function permissions(Request $request): array
    {
        return (array) ($request->attributes->get('authorization')['permissions'] ?? []);
    }
}
