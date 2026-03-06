<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\OpenAIAdminDiagnosticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OpenAIDiagnosticsController extends Controller
{
    public function index(Request $request, OpenAIAdminDiagnosticsService $diagnostics): View
    {
        $validated = $request->validate([
            'days' => ['nullable', 'integer', 'in:1,7,30'],
            'log_level' => ['nullable', 'string', 'in:all,debug,info,notice,warning,error,critical,alert,emergency'],
            'log_q' => ['nullable', 'string', 'max:200'],
            'log_page' => ['nullable', 'integer', 'min:1'],
        ]);

        $days = (int) ($validated['days'] ?? 7);
        $logLevel = (string) ($validated['log_level'] ?? 'all');
        $logQuery = trim((string) ($validated['log_q'] ?? ''));
        $logPage = (int) ($validated['log_page'] ?? 1);

        return view('admin.openai-diagnostics', [
            'days' => $days,
            'logLevel' => $logLevel,
            'logQuery' => $logQuery,
            'dashboard' => $diagnostics->fetchUsageAndCosts($days),
            'logs' => $diagnostics->readApplicationLogs($logPage, 50, $logLevel, $logQuery),
        ]);
    }
}
