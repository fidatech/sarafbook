<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/** The company's logo, from the client's own storage. Cached a year: the URL changes when the logo does. */
class BrandController extends Controller
{
    public const PATH = 'branding/logo.png';

    public function logo(): Response
    {
        abort_unless(Storage::disk('local')->exists(self::PATH), 404);

        return response(Storage::disk('local')->get(self::PATH), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
