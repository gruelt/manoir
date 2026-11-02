<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'adminMenu' => fn () => $this->adminMenu($request),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * Entrées du menu admin visibles par l'utilisateur (policy viewAny de chaque modèle).
     *
     * @return list<array{title: string, href: string, icon: string}>
     */
    protected function adminMenu(Request $request): array
    {
        $user = $request->user();

        if ($user === null) {
            return [];
        }

        return collect(config('admin_menu', []))
            ->filter(fn (array $entry) => $user->can('viewAny', $entry['model']))
            ->map(fn (array $entry) => [
                'title' => $entry['title'],
                'href' => route($entry['route'], absolute: false),
                'icon' => $entry['icon'],
            ])
            ->values()
            ->all();
    }
}
