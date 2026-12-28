<?php

namespace App\Http\Controllers;

use App\Http\Requests\RoleRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Written out instead of extending BaseController because the role model belongs to spatie/laravel-permission.
 */
class RoleController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:role.view', only: ['index']),
            new Middleware('can:role.create', only: ['create', 'store']),
            new Middleware('can:role.update', only: ['edit', 'update']),
            new Middleware('can:role.delete', only: ['destroy', 'bulk']),
        ];
    }

    public function index(Request $request): Response
    {
        $options = $request->only(['search', 'sort', 'direction', 'per_page']);
        $perPage = is_numeric($options['per_page'] ?? null) ? (int) $options['per_page'] : 15;

        return Inertia::render('Role/Index', [
            'items' => JsonResource::collection(Role::query()
                ->withCount('users')
                ->listing($options)
                ->paginate(max(1, min($perPage, 100)))
                ->withQueryString()
                ->through(fn (Role $role): array => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'users' => $role->users_count,
                    'signup' => $role->is_default ? 'Otomatis' : null,
                    'permissions' => $role->name === User::ADMIN_ROLE ? 'Semua' : (string) $role->permissions->count(),
                    'editable' => $this->mayManage($request, $role),
                ])),
            'options' => (object) $options,
            'can' => [
                'create' => $request->user()->can('role.create'),
                'update' => $request->user()->can('role.update'),
                'delete' => $request->user()->can('role.delete'),
                'restore' => false,
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Role/Form', ['item' => null, 'modules' => $this->modules($request)]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $role = new Role(['name' => $request->validated('name'), 'is_default' => $request->filled('is_default')]);
            $role->save();
            $role->syncPermissions($request->validated('permissions', []));
            ActivityService::record('created', $role);
        });

        $this->success('Peran ditambahkan.');

        return to_route('admin.roles.index');
    }

    public function edit(Request $request, Role $role): Response
    {
        abort_unless($this->mayManage($request, $role), 403);

        return Inertia::render('Role/Form', [
            'item' => ['id' => $role->id, 'name' => $role->name, 'isDefault' => $role->is_default, 'permissions' => $role->permissions->pluck('name')],
            'modules' => $this->modules($request),
        ]);
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        abort_unless($this->mayManage($request, $role), 403);

        DB::transaction(function () use ($request, $role): void {
            $role->update(['name' => $request->validated('name'), 'is_default' => $request->filled('is_default')]);
            $role->syncPermissions($request->validated('permissions', []));
            ActivityService::record('updated', $role, $role->wasChanged('is_default') ? ['permissions', 'is_default'] : ['permissions']);
        });

        $this->success('Peran diperbarui.');

        return to_route('admin.roles.index');
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        $this->remove($request, $role);

        return $this->success('Peran dihapus.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'action' => ['required', 'in:delete'],
            'ids' => ['required', 'array', 'max:100'],
            'ids.*' => ['ulid', 'distinct'],
        ]);

        DB::transaction(fn () => Role::with('permissions')->findOrFail($input['ids'])
            ->each(fn (Role $role) => $this->remove($request, $role)));

        return $this->success(count($input['ids']).' peran dihapus.');
    }

    private function remove(Request $request, Role $role): void
    {
        abort_unless($this->mayManage($request, $role), 403);

        if ($role->users()->exists()) {
            throw ValidationException::withMessages(['form' => "Peran {$role->name} masih dipakai. Ganti dulu peran penggunanya."]);
        }

        $role->delete();
        ActivityService::record('deleted', $role);
    }

    /**
     * The admin role is fixed, and a role stronger than your own is off limits.
     */
    private function mayManage(Request $request, Role $role): bool
    {
        return $role->name !== User::ADMIN_ROLE && $request->user()->holdsAll($role->permissions->pluck('name'));
    }

    /**
     * The permissions this user may hand out, grouped per module.
     *
     * @return list<array{label: string, options: list<array{value: string, label: string}>}>
     */
    private function modules(Request $request): array
    {
        $assignable = $request->user()->getAssignablePermissions();
        $modules = [];

        foreach (config('admin.modules') as $name => $module) {
            $options = [];

            foreach ($module['abilities'] as $ability) {
                if (in_array("{$name}.{$ability}", $assignable, true)) {
                    $options[] = ['value' => "{$name}.{$ability}", 'label' => config("admin.abilities.{$ability}")];
                }
            }

            if ($options !== []) {
                $modules[] = ['label' => $module['label'], 'options' => $options];
            }
        }

        return $modules;
    }
}
