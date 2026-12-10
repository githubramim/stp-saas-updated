<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\Platform\PlatformHealthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * MS8: platform system health, queue observability and backup operations.
 */
class HealthController extends Controller
{
    public function __construct(private readonly PlatformHealthService $health) {}

    public function index(): View
    {
        return view('platform.health.index', $this->health->report());
    }

    public function backup(Request $request): RedirectResponse
    {
        try {
            $result = $this->health->createBackup($request->user());

            return redirect()->route('platform.health.index')
                ->with('success', __('Manual backup created: :path', ['path' => $result['path']]));
        } catch (Throwable $exception) {
            return redirect()->route('platform.health.index')
                ->withErrors(['backup' => $exception->getMessage()]);
        }
    }

    public function drill(Request $request): RedirectResponse
    {
        try {
            $result = $this->health->runRestoreDrill($request->user());

            return redirect()->route('platform.health.index')
                ->with('success', __('Restore drill passed for :path', ['path' => $result['path']]));
        } catch (Throwable $exception) {
            return redirect()->route('platform.health.index')
                ->withErrors(['backup' => $exception->getMessage()]);
        }
    }
}
