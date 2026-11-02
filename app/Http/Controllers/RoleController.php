<?php

namespace App\Http\Controllers;

use App\Http\Resources\RoleResource;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Role::class);

        $roles = Role::query()->withCount('assignments')->orderBy('name')->paginate(25);

        return Inertia::render('admin/roles/Index', [
            'roles' => RoleResource::collection($roles)->response()->getData(true),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Role::class);

        return Inertia::render('admin/roles/Form', [
            'role' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Role::class);

        $role = Role::query()->create($this->validated($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rôle créé.']);

        return to_route('roles.show', $role);
    }

    public function show(Role $role): Response
    {
        $this->authorize('view', $role);

        $role->load(['assignments.user']);

        return Inertia::render('admin/roles/Show', [
            'role' => RoleResource::make($role)->resolve(),
            'assignments' => $role->assignments->map(fn ($a) => [
                'id' => $a->id,
                'user' => ['id' => $a->user->id, 'name' => $a->user->name, 'email' => $a->user->email],
                'game_id' => $a->game_id,
            ])->values(),
        ]);
    }

    public function edit(Role $role): Response
    {
        $this->authorize('update', $role);

        return Inertia::render('admin/roles/Form', [
            'role' => RoleResource::make($role)->resolve(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $this->authorize('update', $role);

        $role->update($this->validated($request, $role));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rôle mis à jour.']);

        return to_route('roles.show', $role);
    }

    public function destroy(Role $role): RedirectResponse
    {
        $this->authorize('delete', $role);

        $role->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rôle supprimé.']);

        return to_route('roles.index');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Role $role = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9._-]+$/', Rule::unique('roles', 'name')->ignore($role)],
            'description' => ['nullable', 'string', 'max:1000'],
            'active' => ['boolean'],
        ]);
    }
}
