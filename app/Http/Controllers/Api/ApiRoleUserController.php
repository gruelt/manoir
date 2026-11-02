<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RoleUserResource;
use App\Models\RoleUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ApiRoleUserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', RoleUser::class);

        $assignments = RoleUser::query()
            ->with(['user', 'role'])
            ->when($request->integer('user_id'), fn ($q, int $id) => $q->where('user_id', $id))
            ->when($request->integer('game_id'), fn ($q, int $id) => $q->where('game_id', $id))
            ->latest('id')
            ->paginate(50);

        return RoleUserResource::collection($assignments);
    }

    public function store(Request $request): RoleUserResource
    {
        $this->authorize('create', RoleUser::class);

        $assignment = RoleUser::query()->firstOrCreate($this->validated($request));

        return RoleUserResource::make($assignment->load(['user', 'role']));
    }

    public function show(RoleUser $roleUser): RoleUserResource
    {
        $this->authorize('view', $roleUser);

        return RoleUserResource::make($roleUser->load(['user', 'role']));
    }

    public function update(Request $request, RoleUser $roleUser): RoleUserResource
    {
        $this->authorize('update', $roleUser);

        $roleUser->update($this->validated($request));

        return RoleUserResource::make($roleUser->load(['user', 'role']));
    }

    public function destroy(RoleUser $roleUser): Response
    {
        $this->authorize('delete', $roleUser);

        $roleUser->delete();

        return response()->noContent();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'game_id' => ['nullable', 'integer', 'min:1'],
        ]);
    }
}
