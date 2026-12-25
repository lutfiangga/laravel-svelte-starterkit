<?php

namespace App\Http\Controllers;

use App\Services\SystemLogService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Written out instead of extending BaseController because the entries come from a file, not a table.
 */
class SystemLogController extends Controller
{
    private const array LEVELS = ['emergency' => 'Darurat', 'alert' => 'Siaga', 'critical' => 'Kritis', 'error' => 'Error', 'warning' => 'Peringatan', 'notice' => 'Catatan', 'success' => 'Sukses', 'info' => 'Info', 'debug' => 'Debug'];

    public function __invoke(Request $request, SystemLogService $logs): Response
    {
        $options = $request->only(['search', 'filter', 'sort', 'direction', 'per_page']);
        $search = is_string($request->input('search')) ? trim($request->input('search')) : '';
        $level = $request->input('filter.level');
        $sort = in_array($request->input('sort'), ['created_at', 'level'], true) ? $request->input('sort') : null;
        $perPage = max(1, min($request->integer('per_page', 15), 100));
        $page = max(1, min($request->integer('page', 1), 100_000));

        $entries = $logs->entries()
            ->when($search !== '', fn ($all) => $all->filter(fn (array $entry): bool => Str::contains($entry['message'], $search, true)))
            ->when(is_string($level) && $level !== '', fn ($all) => $all->where('level', $level))
            ->when($sort !== null, fn ($all) => $all->sortBy($sort, descending: $request->input('direction') !== 'asc'));

        return Inertia::render('SystemLog/Index', [
            'items' => JsonResource::collection(new LengthAwarePaginator($entries->forPage($page, $perPage)->values(), $entries->count(), $perPage, $page)),
            'options' => (object) $options,
            'can' => ['create' => false, 'update' => false, 'delete' => false, 'restore' => false],
            'levels' => self::LEVELS,
        ]);
    }
}
