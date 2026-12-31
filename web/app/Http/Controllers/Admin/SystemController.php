<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ErrorReport;
use App\Support\SystemHealth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;

class SystemController extends Controller
{
    public function index(): View
    {
        $checks = SystemHealth::checks();
        $errors = ErrorReport::whereNull('resolved_at')->orderByDesc('last_seen_at')->paginate(20);

        return view('admin.system', [
            'checks' => $checks,
            'errors' => $errors,
            'healthy' => $errors->total() === 0 && collect($checks)->every('ok'),
        ]);
    }

    public function resolve(ErrorReport $error): RedirectResponse
    {
        $error->update(['resolved_at' => now()]);

        return redirect()->route('admin.system')->with('status', __('system.error_resolved'));
    }

    public function backup(): RedirectResponse
    {
        $done = Artisan::call('healthdesk:backup') === 0;

        return redirect()->route('admin.system')->with('status', __($done ? 'system.backup_done' : 'system.backup_failed'));
    }
}
