<?php

namespace App\Services;

use App\Models\BaseModel;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Usable as is through BaseService::for(Produk::class). Write a ProdukService only when a module has rules of its own.
 *
 * @template TModel of BaseModel
 */
class BaseService
{
    /** @var class-string<TModel>|null */
    protected ?string $model = null;

    /**
     * @template TFor of BaseModel
     *
     * @param  class-string<TFor>  $model
     * @return self<TFor>
     */
    public static function for(string $model): self
    {
        /** @var self<TFor> $service */
        $service = new self;
        $service->model = $model;

        return $service;
    }

    /**
     * ProdukService works on App\Models\Produk unless $model says otherwise.
     *
     * @return class-string<TModel>
     */
    protected function model(): string
    {
        /** @var class-string<TModel> */
        return $this->model ?? 'App\\Models\\'.Str::beforeLast(class_basename(static::class), 'Service');
    }

    /**
     * Change the input before it is saved, inside the transaction.
     *
     * @param  TModel  $record
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function beforeSave(BaseModel $record, array $data): array
    {
        return $data;
    }

    /**
     * Save related records, inside the same transaction.
     *
     * @param  TModel  $record
     * @param  array<string, mixed>  $data
     */
    protected function afterSave(BaseModel $record, array $data): void {}

    /**
     * @return Builder<TModel>
     */
    public function query(): Builder
    {
        return $this->model()::query();
    }

    /**
     * @param  array<string, mixed>  $options  search, filter, sort, direction, per_page and trashed, straight from the URL.
     * @return LengthAwarePaginator<int, TModel>
     */
    public function paginate(array $options = []): LengthAwarePaginator
    {
        $perPage = is_numeric($options['per_page'] ?? null) ? (int) $options['per_page'] : 15;

        return $this->query()->listing($options)->paginate(max(1, min($perPage, 100)))->withQueryString();
    }

    /**
     * @return TModel
     */
    public function find(int|string $id): BaseModel
    {
        return $this->query()->findOrFail($id);
    }

    /**
     * @return TModel
     */
    public function findTrashed(int|string $id): BaseModel
    {
        return $this->query()->onlyTrashed()->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $data  Validated input; uploads may be passed as UploadedFile.
     * @return TModel
     */
    public function create(array $data): BaseModel
    {
        return $this->save(new ($this->model()), $data);
    }

    /**
     * @param  TModel  $record
     * @param  array<string, mixed>  $data  Validated input; uploads may be passed as UploadedFile.
     * @return TModel
     */
    public function update(BaseModel $record, array $data): BaseModel
    {
        return $this->save($record, $data);
    }

    /**
     * Soft delete the record. Its files are removed for good.
     *
     * @param  TModel  $record
     */
    public function delete(BaseModel $record): void
    {
        DB::transaction(fn () => $record->delete());
    }

    /**
     * Remove a soft deleted record for good.
     *
     * @param  TModel  $record
     */
    public function purge(BaseModel $record): void
    {
        DB::transaction(fn () => $record->forceDelete());
    }

    /**
     * Bring back a soft deleted record. Its files are already gone.
     *
     * @param  TModel  $record
     */
    public function restore(BaseModel $record): void
    {
        DB::transaction(fn () => $record->restore());
    }

    /**
     * Images are always kept as WebP, other files as they came. The name is random either way.
     */
    private function storeUpload(UploadedFile $file, string $folder, string $disk, string $field): string
    {
        $images = app(ImageService::class);

        if ($images->isImage($file)) {
            $path = $folder.'/'.Str::random(40).'.webp';
            $stored = Storage::disk($disk)->put($path, $images->toWebp($file, $field));
        } else {
            $path = $stored = $file->store($folder, $disk);
        }

        if ($stored === false || $path === false) {
            throw new RuntimeException("Could not store the upload for [{$field}].");
        }

        return $path;
    }

    /**
     * @param  TModel  $record
     * @param  array<string, mixed>  $data
     * @return TModel
     */
    private function save(BaseModel $record, array $data): BaseModel
    {
        $stored = [];

        try {
            foreach ($record->fileDisks() as $field => $disk) {
                // An edit form sends an empty file input when the file is not replaced; that must not delete it.
                if ($record->exists && ($data[$field] ?? null) === null) {
                    unset($data[$field]);
                }

                if (($data[$field] ?? null) instanceof UploadedFile) {
                    $data[$field] = $path = $this->storeUpload($data[$field], $record->getTable(), $disk, $field);
                    $stored[] = [$disk, $path];
                }
            }

            DB::transaction(function () use ($record, $data): void {
                $data = $this->beforeSave($record, $data);
                $record->fill($data)->save();
                $this->afterSave($record, $data);
            });
        } catch (Throwable $exception) {
            foreach ($stored as [$disk, $path]) {
                Storage::disk($disk)->delete($path);
            }

            throw $exception;
        }

        return $record;
    }
}
