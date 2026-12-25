<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Search, filter and sort for list pages. Only columns named here can be reached from the URL.
 */
trait HasListing
{
    /** @var list<string> */
    protected array $searchable = [];

    /** @var list<string> */
    protected array $filterable = [];

    /** @var list<string> */
    protected array $sortable = [];

    /**
     * Relations the list shows, loaded up front to avoid one query per row.
     *
     * @var list<string>
     */
    protected array $listWith = [];

    /**
     * @param  Builder<static>  $query
     * @param  array<string, mixed>  $options  Raw query string values; anything unknown or malformed is ignored.
     */
    #[Scope]
    protected function listing(Builder $query, array $options): void
    {
        $query->with($this->listWith);

        if (filter_var($options['trashed'] ?? false, FILTER_VALIDATE_BOOL)) {
            $query->withoutGlobalScope(SoftDeletingScope::class)->whereNotNull($query->qualifyColumn('deleted_at'));
        }

        $search = $options['search'] ?? null;

        // shortcut: LIKE '%...%' cannot use an index, switch to whereFullText when a table reaches ~100k rows
        if (is_string($search) && trim($search) !== '' && $this->searchable !== []) {
            $query->whereAny($this->searchable, 'like', '%'.mb_substr(trim($search), 0, 100).'%');
        }

        foreach ((array) ($options['filter'] ?? []) as $column => $value) {
            if (in_array($column, $this->filterable, true) && is_scalar($value) && $value !== '') {
                $query->where($column, $value);
            }
        }

        $sort = $options['sort'] ?? null;
        $direction = ($options['direction'] ?? null) === 'asc' ? 'asc' : 'desc';

        if (in_array($sort, [...$this->sortable, 'created_at', 'updated_at'], true)) {
            $query->orderBy($sort, $direction);
        }

        $query->orderByDesc($this->getKeyName());
    }
}
