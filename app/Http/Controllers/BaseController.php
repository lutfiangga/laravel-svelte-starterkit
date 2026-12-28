<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesCsv;
use App\Http\Requests\BaseRequest;
use App\Http\Resources\BaseResource;
use App\Models\BaseModel;
use App\Services\BaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Full CRUD by naming convention. ProdukController uses:
 *
 * - App\Models\Produk
 * - App\Policies\ProdukPolicy, which asks for permissions such as produk.create; without it every action is refused
 * - App\Http\Requests\ProdukRequest, or StoreProdukRequest / UpdateProdukRequest when they exist
 * - App\Http\Resources\ProdukResource
 * - App\Services\ProdukService when it exists, otherwise the plain BaseService
 * - pages/Produk/Index, Show and Form; Form gets item = null when adding
 */
abstract class BaseController extends Controller
{
    use HandlesCsv;

    /**
     * Override per action, e.g. ['store' => 'Produk ditambahkan.'].
     *
     * @var array<string, string>
     */
    protected array $messages = [];

    /**
     * Fields that may be changed for many rows at once, e.g. ['status']. Checked with the module's own request rules.
     *
     * @var list<string>
     */
    protected array $bulkEditable = [];

    public function index(Request $request): Response
    {
        $model = $this->model();
        Gate::authorize('viewAny', $model);

        $can = collect(['create' => 'create', 'update' => 'edit', 'delete' => 'destroy', 'restore' => 'restore', 'purge' => 'purge', 'export' => 'export', 'import' => 'import'])
            ->map(fn (string $action, string $ability) => $this->hasRoute($action) && Gate::allows($ability, $model));
        $options = $request->only(['search', 'filter', 'sort', 'direction', 'per_page', ...($can['restore'] && $request->boolean('trashed') ? ['trashed'] : [])]);

        return $this->page('Index', [
            'items' => $this->resource()::collection($this->service()->paginate($options)),
            'options' => (object) $options,
            'can' => $can,
            ...$this->listData(),
        ]);
    }

    public function show(string $id): Response
    {
        $record = $this->findFor('view', $id);

        return $this->page('Show', [
            'item' => $this->present($record),
            'can' => ['update' => $this->hasRoute('edit') && Gate::allows('update', $record)],
            ...$this->showData($record),
        ]);
    }

    /**
     * With ?from=5 the form starts as a copy of record 5; nothing is saved until the user submits it.
     */
    public function create(Request $request): Response
    {
        Gate::authorize('create', $this->model());

        $from = $request->query('from');

        return $this->page('Form', [
            'item' => null,
            'copy' => is_string($from) ? $this->present($this->findFor('view', $from)) : null,
            ...$this->formData(),
        ]);
    }

    public function store(): RedirectResponse
    {
        Gate::authorize('create', $this->model());

        $this->service()->create($this->validated('Store'));

        return $this->done('store', 'Data berhasil disimpan.');
    }

    public function edit(string $id): Response
    {
        $record = $this->findFor('update', $id);

        return $this->page('Form', ['item' => $this->present($record), ...$this->formData($record)]);
    }

    public function update(string $id): RedirectResponse
    {
        $record = $this->findFor('update', $id);

        $this->service()->update($record, $this->validated('Update'));

        return $this->done('update', 'Perubahan berhasil disimpan.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $this->service()->delete($this->findFor('delete', $id));

        return $this->done('destroy', 'Data berhasil dihapus.');
    }

    public function restore(string $id): RedirectResponse
    {
        Gate::authorize('restore', $record = $this->service()->findTrashed($id));

        $this->service()->restore($record);

        return $this->done('restore', 'Data berhasil dikembalikan.');
    }

    /**
     * Run one action on the ticked rows: all of them, or none when one is refused.
     */
    public function bulk(Request $request): RedirectResponse
    {
        $actions = [
            'update' => ['edit', 'diubah'],
            'delete' => ['destroy', 'dihapus'],
            'restore' => ['restore', 'dikembalikan'],
            'purge' => ['purge', 'dihapus permanen'],
        ];
        $input = $request->validate([
            'action' => ['required', Rule::in(array_keys($actions))],
            'ids' => ['required', 'array', 'max:100'],
            'ids.*' => ['ulid', 'distinct'],
            'field' => ['required_if:action,update', Rule::in($this->bulkEditable)],
        ]);
        $action = $input['action'];
        [$route, $verb] = $actions[$action];

        abort_unless($this->hasRoute($route), 404);

        $changes = $action === 'update' ? $this->bulkChanges($request, $input['field']) : [];

        DB::transaction(function () use ($input, $action, $changes): void {
            foreach ($input['ids'] as $id) {
                $record = in_array($action, ['restore', 'purge'], true) ? $this->service()->findTrashed($id) : $this->service()->find($id);
                Gate::authorize($action, $record);

                match ($action) {
                    'update' => $this->service()->update($record, $changes),
                    'delete' => $this->service()->delete($record),
                    'restore' => $this->service()->restore($record),
                    default => $this->service()->purge($record),
                };
            }
        });

        return $this->success(count($input['ids'])." data {$verb}.");
    }

    public function purge(string $id): RedirectResponse
    {
        Gate::authorize('purge', $record = $this->service()->findTrashed($id));

        $this->service()->purge($record);

        return $this->done('purge', 'Data dihapus permanen.');
    }

    public function file(string $id, string $field): StreamedResponse
    {
        return $this->downloadFile($this->service()->find($id), $field);
    }

    /**
     * Extra props for the list page, such as filter choices.
     *
     * @return array<string, mixed>
     */
    protected function listData(): array
    {
        return [];
    }

    /**
     * Extra props for the create and edit pages, such as dropdown choices.
     *
     * @return array<string, mixed>
     */
    protected function formData(?BaseModel $record = null): array
    {
        return [];
    }

    /**
     * Extra props for the detail page, such as related records.
     *
     * @return array<string, mixed>
     */
    protected function showData(BaseModel $record): array
    {
        return [];
    }

    /**
     * @return class-string<BaseModel>
     */
    protected function model(): string
    {
        /** @var class-string<BaseModel> */
        return 'App\\Models\\'.$this->name();
    }

    /**
     * @return BaseService<BaseModel>
     */
    protected function service(): BaseService
    {
        $service = "App\\Services\\{$this->name()}Service";

        return class_exists($service) ? app($service) : BaseService::for($this->model());
    }

    /**
     * @return class-string<BaseResource>
     */
    protected function resource(): string
    {
        $resource = "App\\Http\\Resources\\{$this->name()}Resource";

        if (! is_subclass_of($resource, BaseResource::class)) {
            throw new LogicException("{$resource} is missing or does not extend BaseResource.");
        }

        return $resource;
    }

    /**
     * Resolving a form request runs its validation.
     *
     * @return array<string, mixed>
     */
    private function validated(string $action): array
    {
        /** @var BaseRequest $request */
        $request = app($this->requestClass($action));

        return $request->payload();
    }

    /**
     * @return array<string, mixed>
     */
    private function bulkChanges(Request $request, string $field): array
    {
        $rules = $this->requestClass('Update')::createFrom($request)->rules();

        return Validator::make([$field => $request->input('value')], [$field => $rules[$field]])->validate();
    }

    /**
     * @return class-string<BaseRequest>
     */
    private function requestClass(string $action): string
    {
        $specific = "App\\Http\\Requests\\{$action}{$this->name()}Request";

        /** @var class-string<BaseRequest> */
        return class_exists($specific) ? $specific : "App\\Http\\Requests\\{$this->name()}Request";
    }

    private function findFor(string $ability, string $id): BaseModel
    {
        $record = $this->service()->find($id);
        Gate::authorize($ability, $record);

        return $record;
    }

    /**
     * @return array<string, mixed>
     */
    private function present(BaseModel $record): array
    {
        return $this->resource()::make($record)->resolve();
    }

    /**
     * @param  array<string, mixed>  $props
     */
    private function page(string $page, array $props): Response
    {
        return Inertia::render("{$this->name()}/{$page}", $props);
    }

    /**
     * Go to the list when there is one, except after delete and restore, which start from the list and keep its filters.
     */
    private function done(string $action, string $message): RedirectResponse
    {
        $back = $this->success($this->messages[$action] ?? $message);

        return in_array($action, ['store', 'update'], true) && $this->hasRoute('index')
            ? to_route($this->routeName('index'))
            : $back;
    }

    /**
     * Whether this module opened the action in Route::crud().
     */
    private function hasRoute(string $action): bool
    {
        return Route::has($this->routeName($action));
    }

    private function routeName(string $action): string
    {
        return Str::beforeLast((string) Route::currentRouteName(), '.').".{$action}";
    }

    private function name(): string
    {
        return Str::beforeLast(class_basename(static::class), 'Controller');
    }
}
