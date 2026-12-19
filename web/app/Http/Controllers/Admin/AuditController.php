<?php

namespace App\Http\Controllers\Admin;

use App\Models\AuditEntry;
use App\Support\Audit;
use Illuminate\View\View;

class AuditController
{
    public function __invoke(): View
    {
        return view('admin.audit', [
            'entries' => AuditEntry::with('user')->latest('id')->paginate(50),
            'labels' => Audit::LABELS,
        ]);
    }
}
