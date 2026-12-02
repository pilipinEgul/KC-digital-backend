<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Http\Requests\StoreJournalEntryRequest;
use App\Modules\Accounting\Http\Resources\JournalEntryResource;
use App\Modules\Accounting\Models\JournalEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class JournalController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $entries = JournalEntry::query()
            ->with('lines')
            ->when(
                $request->filled('category'),
                fn ($q) => $q->where('category', $request->string('category')),
            )
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->paginate((int) $request->integer('per_page', 50));

        return JournalEntryResource::collection($entries);
    }

    public function store(StoreJournalEntryRequest $request): JsonResponse
    {
        $data = $request->validated();
        $date = Carbon::parse($data['date']);

        $entry = DB::transaction(function () use ($data, $date, $request): JournalEntry {
            // Sequential, human-readable reference per year, e.g. JE-2025-006.
            $seq = JournalEntry::query()->where('ref', 'like', "JE-{$date->year}-%")->count() + 1;
            $ref = sprintf('JE-%d-%03d', $date->year, $seq);

            $entry = JournalEntry::create([
                'ref' => $ref,
                'date' => $date->toDateString(),
                'memo' => $data['memo'],
                'category' => $data['category'],
                'created_by' => $request->user()?->id,
            ]);

            foreach (array_values($data['lines']) as $position => $line) {
                $entry->lines()->create([
                    'account' => $line['account'],
                    'debit' => (float) ($line['debit'] ?? 0),
                    'credit' => (float) ($line['credit'] ?? 0),
                    'position' => $position,
                ]);
            }

            return $entry;
        });

        return JournalEntryResource::make($entry->load('lines'))->response()->setStatusCode(201);
    }
}
