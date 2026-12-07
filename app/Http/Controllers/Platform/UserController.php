<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Platform\PlatformOperatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * MS3: platform operator directory and access control.
 *
 * Only accounts with the is_super_admin membership flag are listed. Tenant
 * users never appear here even if they share an institute with an operator.
 */
class UserController extends Controller
{
    public function __construct(private readonly PlatformOperatorService $operators) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $role = (string) $request->query('role');
        $status = (string) $request->query('status');
        $roleOptions = (array) config('platform_permissions.roles', []);

        $operators = User::withoutGlobalScope('institute')
            ->with(['institute', 'platformInviter'])
            ->where('is_super_admin', true)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%');
                });
            })
            ->when($role !== '', fn ($query) => $query->where('platform_role', $role))
            ->when($status === 'suspended', fn ($query) => $query->where('platform_status', PlatformOperatorService::STATUS_SUSPENDED))
            ->when($status === 'active', function ($query) {
                $query->where(function ($query) {
                    $query->whereNull('platform_status')
                        ->orWhere('platform_status', PlatformOperatorService::STATUS_ACTIVE);
                });
            })
            ->orderByRaw("case when platform_role = 'owner' or platform_role is null then 0 else 1 end")
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'all' => User::withoutGlobalScope('institute')->where('is_super_admin', true)->count(),
            'active' => User::withoutGlobalScope('institute')->where('is_super_admin', true)
                ->where(function ($query) {
                    $query->whereNull('platform_status')
                        ->orWhere('platform_status', PlatformOperatorService::STATUS_ACTIVE);
                })->count(),
            'suspended' => User::withoutGlobalScope('institute')->where('is_super_admin', true)
                ->where('platform_status', PlatformOperatorService::STATUS_SUSPENDED)->count(),
        ];

        $activeOwnerCount = User::withoutGlobalScope('institute')
            ->where('is_super_admin', true)
            ->where(function ($query) {
                $query->whereNull('platform_status')
                    ->orWhere('platform_status', PlatformOperatorService::STATUS_ACTIVE);
            })
            ->where(function ($query) {
                $query->whereNull('platform_role')
                    ->orWhere('platform_role', 'owner');
            })
            ->count();

        return view('platform.users.index', [
            'operators' => $operators,
            'roleOptions' => $roleOptions,
            'search' => $search,
            'role' => $role,
            'status' => $status,
            'counts' => $counts,
            'actor' => $request->user(),
            'activeOwnerCount' => $activeOwnerCount,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(array_keys((array) config('platform_permissions.roles', [])))],
        ]);

        $operator = $this->operators->invite($data, $request->user());

        return redirect()->route('platform.users.index')
            ->with('success', __(':email has been invited as :role.', [
                'email' => $operator->email,
                'role' => $operator->platformRole(),
            ]));
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(array_keys((array) config('platform_permissions.roles', [])))],
        ]);

        $this->operators->updateRole($user, $data['role'], $request->user());

        return back()->with('success', __('Platform role updated for :name.', ['name' => $user->name]));
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,suspended'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $this->operators->updateStatus(
            $user,
            $data['status'],
            $request->user(),
            $data['reason'] ?? null,
        );

        $message = $data['status'] === PlatformOperatorService::STATUS_SUSPENDED
            ? __('Console access suspended for :name.', ['name' => $user->name])
            : __('Console access restored for :name.', ['name' => $user->name]);

        return back()->with('success', $message);
    }

    public function resendInvitation(Request $request, User $user): RedirectResponse
    {
        $this->operators->resendInvitation($user, $request->user());

        return back()->with('success', __('Invitation re-sent to :email.', ['email' => $user->email]));
    }
}
