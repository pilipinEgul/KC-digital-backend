<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\User\Http\Requests\StoreUserRequest;
use App\Modules\User\Http\Requests\UpdateUserRequest;
use App\Modules\User\Http\Resources\AdminUserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

final class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $users = User::query()
            ->with('roles')
            ->when(
                $request->filled('search'),
                fn ($q) => $q->where(function ($w) use ($request) {
                    $term = '%'.$request->string('search').'%';
                    $w->where('name', 'ilike', $term)->orWhere('email', 'ilike', $term);
                }),
            )
            ->when(
                $request->filled('role'),
                fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('name', $request->string('role'))),
            )
            ->orderByDesc('created_at')
            ->paginate((int) $request->integer('per_page', 25));

        return AdminUserResource::collection($users);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->string('name'),
            'email' => $request->string('email'),
            'password' => (string) $request->input('password'),
            'is_active' => $request->boolean('is_active', true),
        ]);
        $user->syncRoles([$request->string('role')->toString()]);

        return AdminUserResource::make($user->load('roles'))->response()->setStatusCode(201);
    }

    public function update(UpdateUserRequest $request, User $user): AdminUserResource
    {
        $user->fill($request->only(['name', 'email']));
        if ($request->has('is_active')) {
            $user->is_active = $request->boolean('is_active');
        }
        $user->save();

        if ($request->filled('role')) {
            $user->syncRoles([$request->string('role')->toString()]);
        }

        return AdminUserResource::make($user->load('roles'));
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($request->user()?->id === $user->id) {
            throw ValidationException::withMessages([
                'user' => 'You cannot delete your own account.',
            ]);
        }

        $user->delete();

        return response()->json(status: 204);
    }
}
