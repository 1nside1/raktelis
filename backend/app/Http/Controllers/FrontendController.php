<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FrontendController extends Controller
{
    /** Sends the built React app. The Dockerfile copies it into public/. */
    public function __invoke(): BinaryFileResponse
    {
        $page = public_path('index.html');

        abort_unless(is_file($page), 404, 'React is not built here. Locally, open http://localhost:5173.');

        // no-cache: the browser must check for a new version after each deploy.
        return new BinaryFileResponse($page, headers: ['Cache-Control' => 'no-cache']);
    }
}
