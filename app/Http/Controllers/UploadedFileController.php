<?php

namespace App\Http\Controllers;

use App\Support\UploadedFiles;

/** Hands an uploaded file (signature picture, cheque collection scan) to signed-in staff only. */
class UploadedFileController extends Controller
{
    public function show($file)
    {
        $path = UploadedFiles::path($file);
        abort_if($path === null, 404);

        $response = response()->file($path, ['X-Content-Type-Options' => 'nosniff']);
        // Never kept by Cloudflare or another shared cache, or the file would be public again.
        // (response()->file() marks every file "public" unless told otherwise afterwards.)
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');
        if (!UploadedFiles::opensInBrowser($file)) {
            $response->setContentDisposition('attachment', $file);
        }

        return $response;
    }
}
