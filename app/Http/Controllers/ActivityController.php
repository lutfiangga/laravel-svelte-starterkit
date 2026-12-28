<?php

namespace App\Http\Controllers;

use App\Services\ActivityService;
use App\Services\CsvService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Written out instead of extending BaseController because the entries come from a file, not a table.
 */
class ActivityController extends Controller
{
    public function __construct(private readonly ActivityService $activities) {}

    public function index(Request $request): Response
    {
        $perPage = max(1, min($request->integer('per_page', 15), 100));
        $page = max(1, min($request->integer('page', 1), 100_000));
        $entries = $this->entries($request);

        return Inertia::render('Activity/Index', [
            'items' => JsonResource::collection(new LengthAwarePaginator($entries->forPage($page, $perPage)->values(), $entries->count(), $perPage, $page)),
            'options' => (object) $request->only(['search', 'filter', 'sort', 'direction', 'per_page']),
            'can' => ['create' => false, 'update' => false, 'delete' => false, 'restore' => false, 'export' => Gate::allows('activity.export')],
            'actions' => ActivityService::ACTIONS,
            'subjects' => array_map(fn (array $module): string => $module['label'], config('admin.modules')),
        ]);
    }

    public function export(Request $request, CsvService $csv): StreamedResponse
    {
        $ids = array_filter((array) $request->query('ids', []), Str::isUlid(...));
        $entries = $this->entries($request)->when($ids !== [], fn (Collection $all) => $all->whereIn('id', $ids));
        ActivityService::record('exported', 'activity');

        return $csv->download('activity-'.now()->format('Y-m-d').'.csv', [
            'created_at' => 'Waktu', 'user' => 'Pengguna', 'action_label' => 'Aksi', 'subject_label' => 'Menu', 'title' => 'Data', 'fields' => 'Kolom yang berubah',
        ], $entries);
    }

    /**
     * With the search, filters and order of the list.
     *
     * @return Collection<int, covariant array<string, mixed>>
     */
    private function entries(Request $request): Collection
    {
        $search = is_string($request->input('search')) ? trim($request->input('search')) : '';
        $sort = $request->input('sort');
        $entries = $this->activities->entries()
            ->when($search !== '', fn (Collection $all) => $all->filter(fn (array $entry): bool => Str::contains($entry['title'], $search, true)));

        foreach (['action', 'subject'] as $field) {
            $value = $request->input("filter.{$field}");
            $entries = $entries->when(is_string($value) && $value !== '', fn (Collection $all) => $all->where($field, $value));
        }

        return $entries->when(in_array($sort, ['action', 'subject', 'created_at'], true), fn (Collection $all) => $all->sortBy($sort, descending: $request->input('direction') !== 'asc'));
    }
}
