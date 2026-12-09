<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\DiscoveryCall;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DiscoveryCallController extends Controller
{
    /** Book a discovery call (public — submitted from the site / brand portal). */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'contact_name' => ['required', 'string', 'min:2', 'max:120'],
            'contact_email' => ['required', 'email', 'max:190'],
            'company' => ['nullable', 'string', 'max:190'],
            'scheduled_for' => ['required', 'date', 'after:now'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $call = DiscoveryCall::create([
            ...$data,
            'timezone' => $data['timezone'] ?? 'Asia/Manila',
            'source' => 'brand-portal',
        ]);

        return response()->json(['data' => $call], 201);
    }

    /** Admin: latest bookings for the cockpit. */
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => DiscoveryCall::query()
                ->orderByDesc('scheduled_for')
                ->limit(200)
                ->get(),
        ]);
    }

    /** Admin: confirm / complete / cancel a booking and attach a meeting link. */
    public function update(Request $request, DiscoveryCall $discoveryCall): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', 'in:pending,confirmed,completed,cancelled'],
            'meeting_link' => ['nullable', 'url', 'max:255'],
        ]);

        $discoveryCall->update($data);

        return response()->json(['data' => $discoveryCall->refresh()]);
    }
}
