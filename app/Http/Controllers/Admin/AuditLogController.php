<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        return view('admin.audit-logs.index', [
            'logs' => AuditLog::query()->with('actor')->latest('created_at')->paginate(50),
        ]);
    }
}
