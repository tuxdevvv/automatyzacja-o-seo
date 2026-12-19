<?php

namespace App\Http\Controllers\Client;

use App\Models\Site;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiteController
{
    public function __invoke(Request $request, Site $site): View
    {
        // Another client's site looks exactly like a missing one.
        if ($request->user()->client_id === null || $site->client_id !== $request->user()->client_id) {
            Audit::record('access.denied', $site);
            abort(404);
        }

        return view('client.site', [
            'site' => $site,
            'checks' => $site->tasks()->where('type', 'site.check')->latest()->limit(10)->get(),
        ]);
    }
}
