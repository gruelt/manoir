<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RoleResource;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class ApiRoleController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Role::class);

        return RoleResource::collection(Role::query()->orderBy('name')->paginate(50));
    }

    public function store(Request $request): RoleResource
    {
        $this->authorize('create', Role::class);

        return RoleResource::make(Role::query()->create($this->validated($request)));
    }

    public function show(Role $role): RoleResource
    {
        $this->authorize('view', $role);

        return RoleResource::make($role);
    }

    public function update(Request $request, Role $role): RoleResource
    {
        $this->authorize('update', $role);

        $role->update($this->validated($request, $role));

        return RoleResource::make($role);
    }

    public function destroy(Role $role): Response
    {
        $this->authorize('delete', $role);

        $role->delete();

        return response()->noContent();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Role $role = null): array
    {
        return $request->validate([
            'name' => [$role ? 'sometimes' : 'required', 'string', 'max:100', 'regex:/^[a-z0-9._-]+$/', Rule::unique('roles', 'name')->ignore($role)],
            'description' => ['nullable', 'string', 'max:1000'],
            'active' => ['boolean'],
        ]);
    }
}
