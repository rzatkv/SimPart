<?php

use App\Support\FrontendRoute;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// SimPart web routes — one Laravel app serves the Vue frontend
// (Inertia) and the API under /api/v1 (routes/api.php).
//
// Breeze's session-auth routes (routes/auth.php, /dashboard, /profile)
// were removed in the Step 5 cutover: SimPart auth is its own UI
// (AuthView) + Sanctum API tokens, not Breeze session auth.
//
// The /install web-installer routes live below: they are registered
// FIRST so the SPA fallback never swallows them.
require __DIR__.'/install.php';

// SPA fallback: every frontend path resolves server-side to the same
// route the old hash router produced, and Inertia renders the single
// App page with { routeName, params, path } props. Unknown paths fall
// back to home (same as the old router's default). A fallback — not a
// catch-all GET route — so real routes (incl. routes registered later,
// e.g. in tests) always win. Non-GET requests to unknown paths 404.
// Real files in public/ (build assets, slides, manifest, sw.js) are
// served by the web server / index.php fallback before this route is
// reached, and /api/* never reaches web.php.
Route::fallback(function (Request $request) {
    if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
        abort(404);
    }
    $resolved = FrontendRoute::resolve('/'.ltrim($request->path(), '/'));

    return Inertia::render('App', [
        'routeName' => $resolved['name'],
        'params' => $resolved['params'],
        'path' => $resolved['path'],
    ]);
});
