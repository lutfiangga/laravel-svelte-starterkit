<?php

namespace App\Http\Controllers;

use App\Models\BaseModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

abstract class Controller
{
    /**
     * Return to the form with a message, available in the page as page.flash.success.
     */
    protected function success(string $message): RedirectResponse
    {
        Inertia::flash('success', $message);

        return back();
    }

    /**
     * Send an uploaded file. Refused unless the model's policy allows "view".
     *
     * The browser may keep a copy but must ask again every time, so a lost permission or a sign-out takes effect at once.
     */
    protected function downloadFile(BaseModel $record, string $field): StreamedResponse
    {
        Gate::authorize('view', $record);

        $disk = $record->fileDisks()[$field] ?? abort(404);
        $path = $record->getAttribute($field);

        abort_unless($path && Storage::disk($disk)->exists($path), 404);

        $response = Storage::disk($disk)->download($path, headers: ['Cross-Origin-Resource-Policy' => 'same-origin']);
        $response->setCache(['private' => true, 'no_cache' => true, 'etag' => hash('xxh128', $path)]);
        $response->isNotModified(request());

        return $response;
    }
}
