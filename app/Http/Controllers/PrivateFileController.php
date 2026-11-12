<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves private artwork / proof files. Reached only via signed URLs (middleware signed:relative),
 * so the path can't be tampered with. Files are sandboxed: an uploaded SVG opened directly
 * cannot run scripts on our domain.
 */
class PrivateFileController extends Controller
{
    public function show(Request $request): Response
    {
        $path = (string) $request->query('path');
        abort_unless(str_starts_with($path, 'artwork/') && ! str_contains($path, '..'), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        $headers = [
            'Content-Security-Policy' => "default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ];

        if ($request->boolean('download')) {
            return $disk->download($path, $request->query('name') ?: basename($path), $headers);
        }

        return $disk->response($path, null, $headers);
    }
}
