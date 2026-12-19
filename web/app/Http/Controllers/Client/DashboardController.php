<?php

namespace App\Http\Controllers\Client;

use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController
{
    public function __invoke(Request $request): View
    {
        $clientId = $request->user()->client_id;

        return view('client.dashboard', [
            'sites' => $clientId === null ? collect() : Site::where('client_id', $clientId)->orderBy('domain')->get(),
        ]);
    }
}
