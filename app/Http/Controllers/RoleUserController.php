<?php

namespace App\Http\Controllers;

use App\Http\Resources\RoleResource;
use App\Http\Resources\RoleUserResource;
use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RoleUserController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', RoleUser::class);

        $assignments = RoleUser::query()
            ->with(['user', 'role'])
            ->when($request->string('search')->toString(), function ($q, string $search) {
                $q->whereHas('user', fn ($u) => $u->where('email', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%"));
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('admin/role-users/Index', [
            'assignments' => RoleUserResource::collection($assignments)->response()->getData(true),
            'filters' => ['search' => $request->string('search')->toString()],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', RoleUser::class);

        return Inertia::render('admin/role-users/Form', [
            'assignment' => null,
            ...$this->formOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', RoleUser::class);

        $assignment = RoleUser::query()->firstOrCreate($this->validated($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rôle attribué.']);

        return to_route('role-users.show', $assignment);
    }

    public function show(RoleUser $roleUser): Response
    {
        $this->authorize('view', $roleUser);

        return Inertia::render('admin/role-users/Show', [
            'assignment' => RoleUserResource::make($roleUser->load(['user', 'role']))->resolve(),
        ]);
    }

    public function edit(RoleUser $roleUser): Response
    {
        $this->authorize('update', $roleUser);

        return Inertia::render('admin/role-users/Form', [
            'assignment' => RoleUserResource::make($roleUser->load(['user', 'role']))->resolve(),
            ...$this->formOptions(),
        ]);
    }

    public function update(Request $request, RoleUser $roleUser): RedirectResponse
    {
        $this->authorize('update', $roleUser);

        $roleUser->update($this->validated($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Attribution mise à jour.']);

        return to_route('role-users.show', $roleUser);
    }

    public function destroy(RoleUser $roleUser): RedirectResponse
    {
        $this->authorize('delete', $roleUser);

        $roleUser->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Attribution retirée.']);

        return to_route('role-users.index');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            // La table games n'existe qu'à partir de l'étape 4 : on valide l'existence à ce moment-là.
            'game_id' => ['nullable', 'integer', 'min:1'],
        ]);
    }

    /** @return array<string, mixed> */
    private function formOptions(): array
    {
        return [
            'roles' => RoleResource::collection(Role::query()->where('active', true)->orderBy('name')->get())->resolve(),
            'users' => User::query()->orderBy('name')->limit(500)->get(['id', 'name', 'email']),
        ];
    }
}
