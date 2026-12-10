<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\Ops\DatabaseBackupService;
use App\Services\Ops\HealthCheckService;
use App\Services\Platform\PlatformDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * MS6: the platform command centre.
 *
 * Data assembly lives in PlatformDashboardService so this controller only
 * combines the operational dashboard with live health/backup probes.
 */
class DashboardController extends Controller
{
    public function index(
        Request $request,
        PlatformDashboardService $dashboard,
        HealthCheckService $health,
        DatabaseBackupService $backups,
    ): View {
        $data = $dashboard->build($request->user());
        $data['serverHealth'] = $health->check();
        $data['backupFiles'] = $backups->files();
        $data['openTicketCount'] = $data['supportMetrics']['open'] ?? 0;

        return view('platform.dashboard', $data);
    }
}
