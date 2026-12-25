<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

abstract class BaseResource extends JsonResource
{
    /**
     * The fields the browser may see. List them one by one: anything left out stays on the server.
     *
     * @return array<string, mixed>
     */
    abstract protected function fields(Request $request): array;

    /**
     * Link to an upload. $name is the Route::crud() name; private files go through its permission check.
     */
    protected function fileUrl(string $field, string $name): ?string
    {
        $path = $this->resource->getAttribute($field);

        return match (true) {
            ! $path => null,
            $this->resource->fileDisks()[$field] === 'public' => Storage::disk('public')->url($path),
            default => route("{$name}.file", ['id' => $this->resource->getKey(), 'field' => $field]),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->getKey(),
            ...$this->fields($request),
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}
