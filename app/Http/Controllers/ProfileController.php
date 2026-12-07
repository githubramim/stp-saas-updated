<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\ActivityLog;
use App\Models\Batch;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeLeave;
use App\Models\SalarySheet;
use App\Models\Schedule;
use App\Support\BranchContext;
use App\Support\Permissions;
use App\Support\TenantContext;
use App\Support\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the signed-in user's complete profile dashboard and edit forms.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        $user->loadMissing(['institute', 'branch', 'employeeProfile']);

        $institute = $user->institute;
        $assignedBranch = $user->branch;
        $activeBranch = BranchContext::current($user);
        $profile = $user->employeeProfile;
        $year = (int) now()->year;

        $roleLabels = [
            'admin' => __('Administrator'),
            'accountant' => __('Accountant'),
            'staff' => __('Staff'),
            'trainer' => __('Trainer'),
        ];

        $roleLabel = $roleLabels[(string) $user->role] ?? Str::headline((string) ($user->role ?: 'staff'));

        $abilities = Permissions::abilitiesFor($user);
        if (in_array('*', $abilities, true)) {
            $abilities = [__('Full administrative access')];
        } else {
            $abilities = array_map(fn (string $ability) => Str::headline($ability), $abilities);
        }

        $batches = Schema::hasTable('batches')
            ? Batch::with(['course', 'project'])
                ->withCount('students')
                ->where('trainer_id', $user->id)
                ->orderByDesc('start_date')
                ->get()
            : collect();

        $schedules = Schema::hasTable('schedules')
            ? Schedule::with('batch')
                ->where('trainer_id', $user->id)
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
            : collect();

        $salarySheets = Schema::hasTable('salary_sheets')
            ? SalarySheet::where('user_id', $user->id)
                ->orderByDesc('month')
                ->limit(6)
                ->get()
            : collect();

        $leaveRequests = Schema::hasTable('employee_leaves')
            ? EmployeeLeave::where('user_id', $user->id)
                ->orderByDesc('start_date')
                ->limit(5)
                ->get()
            : collect();

        $attendance = Schema::hasTable('employee_attendances')
            ? EmployeeAttendance::where('user_id', $user->id)
                ->whereBetween('date', [now()->startOfMonth(), now()->endOfMonth()])
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
            : collect();

        $activities = Schema::hasTable('activity_logs')
            ? ActivityLog::with('student')
                ->where('performed_by', $user->id)
                ->latest()
                ->limit(8)
                ->get()
            : collect();

        $leaveTaken = $profile ? $profile->leaveTaken($year) : 0.0;
        $leaveBalance = $profile ? $profile->leaveBalance($year) : null;
        $grossSalary = $profile ? $profile->grossSalary() : (float) ($user->monthly_salary ?? 0);
        $totalAllowance = $profile ? $profile->totalAllowance() : 0.0;
        $twoFactorRequired = TwoFactor::isRequiredFor($user);

        return view('profile.edit', compact(
            'user',
            'institute',
            'assignedBranch',
            'activeBranch',
            'profile',
            'roleLabel',
            'abilities',
            'batches',
            'schedules',
            'salarySheets',
            'leaveRequests',
            'attendance',
            'activities',
            'leaveTaken',
            'leaveBalance',
            'grossSalary',
            'totalAllowance',
            'twoFactorRequired',
            'year',
        ));
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->safe()->only(['name', 'email', 'phone', 'designation']);

        if ($request->boolean('remove_photo') && $user->photo_path) {
            Storage::disk('public')->delete($user->photo_path);
            $data['photo_path'] = null;
        }

        if ($request->hasFile('photo')) {
            if ($user->photo_path) {
                Storage::disk('public')->delete($user->photo_path);
            }

            $data['photo_path'] = $request->file('photo')
                ->store(TenantContext::path('profile-photos'), 'public');
        }

        $user->fill($data);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if ($user->photo_path) {
            Storage::disk('public')->delete($user->photo_path);
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
