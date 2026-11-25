<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::query()->latest('id');

        if ($search = trim($request->string('q')->toString())) {
            $query->where(static function ($q) use ($search): void {
                $q->where('summary', 'like', '%'.$search.'%')
                    ->orWhere('actor_label', 'like', '%'.$search.'%')
                    ->orWhere('action_label', 'like', '%'.$search.'%')
                    ->orWhere('path', 'like', '%'.$search.'%');
            });
        }

        if ($role = $request->string('role')->toString()) {
            $query->where('actor_role', $role);
        }

        if ($from = $request->string('from')->toString()) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = $request->string('to')->toString()) {
            $query->whereDate('created_at', '<=', $to);
        }

        $logs = $query->paginate(25)->withQueryString();

        return view('admin.audit.index', compact('logs'));
    }
}
