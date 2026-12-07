<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\DemoRequest;
use App\Services\Platform\PlatformAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DemoRequestController extends Controller
{
    public function __construct(private readonly PlatformAuditService $audit) {}

    public function index(Request $request): View
    {
        $status = (string) $request->query('status');

        $requests = DemoRequest::query()
            ->when(in_array($status, ['new', 'contacted', 'closed'], true), fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('platform.demo-requests.index', [
            'requests' => $requests,
            'status' => $status,
            'counts' => [
                'new' => DemoRequest::where('status', DemoRequest::STATUS_NEW)->count(),
                'contacted' => DemoRequest::where('status', DemoRequest::STATUS_CONTACTED)->count(),
                'closed' => DemoRequest::where('status', DemoRequest::STATUS_CLOSED)->count(),
            ],
        ]);
    }

    public function markContacted(DemoRequest $demoRequest): RedirectResponse
    {
        $oldStatus = $demoRequest->status;
        $demoRequest->markContacted();

        $this->audit->record(
            'platform.demo_request.contacted',
            null,
            'Demo request marked as contacted.',
            ['status' => $oldStatus],
            ['status' => $demoRequest->status],
            'demo_request',
            $demoRequest->id,
        );

        return back()->with('success', $demoRequest->institute_name.' marked as contacted.');
    }
}
