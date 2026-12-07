<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Institute;
use App\Models\User;
use App\Services\Platform\PlatformAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Secure tenant impersonation for support. The original super-admin id is kept
 * in the session so the tenant view can always hand control back.
 */
class ImpersonationController extends Controller
{
    public function __construct(private readonly PlatformAuditService $audit) {}

    public function start(Request $request, Institute $institute): RedirectResponse
    {
        $owner = User::withoutGlobalScope('institute')
            ->where('institute_id', $institute->id)
            ->where('role', 'admin')
            ->where('is_super_admin', false)
            ->orderBy('id')
            ->first();

        if (! $owner) {
            return back()->with('error', 'This tenant has no administrator account to impersonate.');
        }

        $originalId = Auth::id();

        $this->audit->record(
            'tenant.impersonation.started',
            $institute,
            'Platform operator started impersonating the tenant owner.',
            ['impersonated_user_id' => $owner->id],
        );

        Auth::login($owner);
        $request->session()->regenerate();
        $request->session()->put('impersonator_id', $originalId);

        return redirect()->route('dashboard')
            ->with('status', 'You are now viewing '.$institute->name.' as '.$owner->name.'.');
    }

    public function stop(Request $request): RedirectResponse
    {
        $originalId = $request->session()->get('impersonator_id');

        if (! $originalId) {
            return redirect()->route('dashboard');
        }

        $original = User::withoutGlobalScope('institute')->find($originalId);

        abort_unless($original && $original->isSuperAdmin(), 403);

        $this->audit->record(
            'tenant.impersonation.stopped',
            Auth::user()?->institute,
            'Platform operator stopped impersonating the tenant owner.',
            ['impersonated_user_id' => Auth::id()],
        );

        Auth::login($original);
        $request->session()->forget('impersonator_id');
        $request->session()->regenerate();

        return redirect()->route('platform.dashboard')
            ->with('success', 'Impersonation ended.');
    }
}
