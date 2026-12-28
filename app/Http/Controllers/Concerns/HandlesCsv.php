<?php

namespace App\Http\Controllers\Concerns;

use App\Models\BaseModel;
use App\Services\ActivityService;
use App\Services\CsvService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export and import for BaseController. A module lists $csvColumns and opens "export" / "import" in Route::crud().
 */
trait HandlesCsv
{
    /**
     * Resource field => heading in the file, the same for export and import.
     *
     * @var array<string, string>
     */
    protected array $csvColumns = [];

    /**
     * Turn a row of the file into request input, e.g. a category name into its id.
     *
     * @param  array<string, string|null>  $row
     * @return array<string, mixed>
     */
    protected function fromCsv(array $row): array
    {
        return $row;
    }

    /**
     * Everything the list shows with its current search and filters, or only the ticked rows.
     */
    public function export(Request $request, CsvService $csv): StreamedResponse
    {
        $model = $this->model();
        Gate::authorize('export', $model);

        $ids = array_filter((array) $request->query('ids', []), Str::isUlid(...));
        $query = $this->service()->query()->listing($request->only(['search', 'filter', 'sort', 'direction']));

        if ($ids !== []) {
            $query->whereKey($ids);
        }

        ActivityService::record('exported', new $model);

        return $csv->download($this->csvName(), $this->csvColumns, $query->lazy(500)
            ->map(fn (BaseModel $record): array => $this->present($record)));
    }

    public function importTemplate(CsvService $csv): StreamedResponse
    {
        Gate::authorize('import', $this->model());

        return $csv->download("contoh-{$this->csvName()}", $this->csvColumns, []);
    }

    /**
     * Adds every row, or none: one wrong row stops the import and the message says which.
     */
    public function import(Request $request, CsvService $csv): RedirectResponse
    {
        $model = $this->model();
        Gate::authorize('import', $model);

        $request->validate(
            ['file' => ['required', 'file', 'extensions:csv,txt', 'mimes:csv,txt', 'max:2048']],
            ['file.required' => 'Pilih file CSV.', 'file.max' => 'Ukuran file maksimal 2 MB.', 'file.*' => 'File harus berupa CSV.'],
        );

        /** @var UploadedFile $file */
        $file = $request->file('file');
        $rows = $csv->read($file, $this->csvColumns);
        $form = $this->requestClass('Store')::createFrom($request);

        DB::transaction(function () use ($rows, $form): void {
            $errors = [];

            foreach ($rows as $line => $row) {
                $validator = Validator::make($this->fromCsv($row), $form->rules(), $form->messages());

                if ($validator->fails()) {
                    $errors[] = "Baris {$line}: ".Arr::first($validator->errors()->all());
                } else {
                    $this->service()->create($validator->validated());
                }
            }

            if ($errors !== []) {
                $more = count($errors) > 8 ? "\n...dan ".(count($errors) - 8).' baris lain.' : '';

                throw ValidationException::withMessages(['file' => "Belum ada yang disimpan. Perbaiki dulu:\n".implode("\n", array_slice($errors, 0, 8)).$more]);
            }
        });

        return $this->success(count($rows).' data diimpor.');
    }

    private function csvName(): string
    {
        return str($this->model())->classBasename()->kebab()->append('-', now()->format('Y-m-d'), '.csv')->toString();
    }
}
