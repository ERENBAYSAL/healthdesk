<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $subjects = collect(config('audit.models'))->pluck('key')->values()->all();

        $filters = $request->validate([
            'action' => ['nullable', Rule::in(['created', 'updated', 'deleted', 'restored'])],
            'subject' => ['nullable', Rule::in($subjects)],
        ]);

        $logs = AuditLog::with('user')
            ->when($filters['action'] ?? null, fn ($query, $value) => $query->where('action', $value))
            ->when($filters['subject'] ?? null, fn ($query, $value) => $query->where('subject_type', $value))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.audit-log', ['logs' => $logs, 'subjects' => $subjects]);
    }
}
