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

    /** Latest bookings (consumed by the admin cockpit later). */
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => DiscoveryCall::query()
                ->orderByDesc('scheduled_for')
                ->limit(100)
                ->get(),
        ]);
    }
}
