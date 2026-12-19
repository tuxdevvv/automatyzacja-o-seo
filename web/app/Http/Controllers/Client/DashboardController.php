<?php

namespace App\Http\Controllers\Client;

use Illuminate\View\View;

class DashboardController
{
    public function __invoke(): View
    {
        return view('client.dashboard');
    }
}
