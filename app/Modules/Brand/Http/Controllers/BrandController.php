<?php

declare(strict_types=1);

namespace App\Modules\Brand\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Brand\Http\Requests\StoreBrandRequest;
use App\Modules\Brand\Http\Resources\BrandResource;
use App\Modules\Brand\Models\Brand;
use App\Modules\Brand\Services\BrandService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class BrandController extends Controller
{
    public function __construct(private readonly BrandService $brands) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Brand::class);

        $filters = $request->only(['search', 'status', 'owner_id']);
        $perPage = (int) $request->integer('per_page', 15);

        return BrandResource::collection($this->brands->list($filters, $perPage));
    }

    public function store(StoreBrandRequest $request): JsonResponse
    {
        $this->authorize('create', Brand::class);

        $brand = $this->brands->create([
            ...$request->validated(),
            'owner_id' => $request->user()->id,
        ]);

        return BrandResource::make($brand)
            ->response()
            ->setStatusCode(201);
    }

    public function show(Brand $brand): BrandResource
    {
        $this->authorize('view', $brand);

        return BrandResource::make($brand->load('owner'));
    }

    public function update(StoreBrandRequest $request, Brand $brand): BrandResource
    {
        $this->authorize('update', $brand);

        return BrandResource::make($this->brands->update($brand, $request->validated()));
    }

    public function destroy(Brand $brand): JsonResponse
    {
        $this->authorize('delete', $brand);

        $this->brands->delete($brand);

        return response()->json(status: 204);
    }
}
