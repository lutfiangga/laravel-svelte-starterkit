<?php

namespace App\Services;

use App\Models\BaseModel;
use App\Models\User;

class SearchService
{
    private const int PER_MODULE = 5;

    /**
     * Search every module in config/admin.php "search" that this user may open.
     *
     * @return list<array{label: string, icon: string, more: string|null, items: list<array{label: string, detail: string, href: string}>}>
     */
    public function find(User $user, string $term): array
    {
        $groups = [];

        foreach (config('admin.search') as $module) {
            /** @var class-string<BaseModel> $model */
            $model = $module['model'];

            if (! $user->can('viewAny', $model)) {
                continue;
            }

            // One extra row tells whether there is more to see. Lists show relations, results do not.
            $records = $model::query()->listing(['search' => $term])->setEagerLoads([])->limit(self::PER_MODULE + 1)->get();
            $items = $records->take(self::PER_MODULE)
                ->filter(fn (BaseModel $record): bool => $user->can('view', $record))
                ->map(fn (BaseModel $record): array => [
                    'label' => $record->title(),
                    'detail' => (string) $record->getAttribute($module['detail']),
                    'href' => route("{$module['route']}.show", $record, false),
                ]);

            if ($items->isNotEmpty()) {
                $groups[] = [
                    'label' => $module['label'],
                    'icon' => $module['icon'],
                    'more' => $records->count() > self::PER_MODULE ? route("{$module['route']}.index", ['search' => $term], false) : null,
                    'items' => array_values($items->all()),
                ];
            }
        }

        return $groups;
    }
}
