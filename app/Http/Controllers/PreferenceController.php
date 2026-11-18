<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ReadsIdentity;
use App\Models\NotificationPreference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PreferenceController extends Controller
{
    use ReadsIdentity;

    public function show(Request $request): JsonResponse
    {
        $enabled = NotificationPreference::where('customer_id', $this->customerId($request))
            ->where('channel', 'email')->where('category', 'transactional')->value('enabled');

        return response()->json(['data' => ['email' => $enabled ?? true]]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'boolean']]);

        NotificationPreference::updateOrCreate(
            ['customer_id' => $this->customerId($request), 'channel' => 'email', 'category' => 'transactional'],
            ['enabled' => (bool) $data['email']],
        );

        return response()->json(['data' => ['email' => (bool) $data['email']]]);
    }
}
