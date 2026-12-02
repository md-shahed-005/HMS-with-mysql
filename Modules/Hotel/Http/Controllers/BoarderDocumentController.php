<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Modules\Hotel\Models\Boarder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves a boarder's ID scans from the private disk. The {attachment} binding
 * is scoped to the boarder, and the boarder to the current client, so a file
 * of anyone else answers 404.
 */
class BoarderDocumentController extends Controller
{
    public function show(Boarder $boarder, Attachment $attachment): StreamedResponse
    {
        Gate::authorize('boarders.view');

        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        return Storage::disk($attachment->disk)->response($attachment->path, $attachment->original_name, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
