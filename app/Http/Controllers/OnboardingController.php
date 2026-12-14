<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Branch;
use App\Models\Course;
use App\Models\Project;
use App\Models\User;
use App\Services\Billing\PlanLimitService;
use App\Support\BranchContext;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * First-run setup for a brand-new tenant.
 *
 * Registration already provisions a working tenant. This wizard lets the owner
 * add the human-facing details (profile, logo, first course/batch) and invite
 * the first staff member without hunting through the full application.
 *
 * The wizard is deliberately non-blocking: existing tenants keep using the app
 * directly and the dashboard simply shows a "finish setup" card until it is
 * dismissed or completed.
 */
class OnboardingController extends Controller
{
    public function __construct(private readonly PlanLimitService $limits) {}

    public function index(): View
    {
        [$institute, $branch] = $this->context();

        return view('onboarding.index', [
            'institute' => $institute,
            'branch' => $branch,
            'courses' => Course::where('institute_id', $institute->id)->orderBy('name')->get(),
            'stats' => [
                'courses' => Course::where('institute_id', $institute->id)->count(),
                'batches' => Batch::where('institute_id', $institute->id)->count(),
                'staff' => User::where('institute_id', $institute->id)->where('role', '!=', 'admin')->count(),
            ],
        ]);
    }

    public function updateInstitute(Request $request): RedirectResponse
    {
        [$institute] = $this->context();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'name_bn' => ['nullable', 'string', 'max:255'],
            'mobile' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:255', Rule::unique('institutes', 'email')->ignore($institute->id)],
            'address' => ['nullable', 'string', 'max:1000'],
            'tagline' => ['nullable', 'string', 'max:255'],
        ]);

        $institute->update($data);

        if ($request->hasFile('logo')) {
            $request->validate(['logo' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:2048']]);
            $path = $request->file('logo')->store(TenantContext::path('logos'), 'public');
            $institute->update(['logo' => $path]);
        }

        $this->touchStep($institute, 'profile');

        return back()->with('success', 'Institute profile saved.');
    }

    public function storeCourse(Request $request): RedirectResponse
    {
        [$institute, $branch] = $this->context();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'duration' => ['nullable', 'string', 'max:100'],
            'fee' => ['required', 'numeric', 'min:0'],
            'seat_capacity' => ['required', 'integer', 'min:0'],
        ]);

        $project = $this->defaultProject($institute->id, $branch?->id);

        Course::create([
            'institute_id' => $institute->id,
            'project_id' => $project->id,
            'name' => $data['name'],
            'duration' => $data['duration'] ?? null,
            'fee' => $data['fee'],
            'seat_capacity' => $data['seat_capacity'],
            'status' => 'active',
        ]);

        $this->touchStep($institute, 'course');

        return back()->with('success', 'First course created.');
    }

    public function storeBatch(Request $request): RedirectResponse
    {
        [$institute] = $this->context();

        $data = $request->validate([
            'course_id' => [
                'required',
                'integer',
                Rule::exists('courses', 'id')->where('institute_id', $institute->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'shift' => ['nullable', 'string', 'max:50'],
            'seat_capacity' => ['required', 'integer', 'min:0'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $course = Course::where('institute_id', $institute->id)->findOrFail($data['course_id']);

        Batch::create([
            'institute_id' => $institute->id,
            'project_id' => $course->project_id,
            'course_id' => $course->id,
            'name' => $data['name'],
            'shift' => $data['shift'] ?? null,
            'seat_capacity' => $data['seat_capacity'],
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'status' => 'active',
        ]);

        $this->touchStep($institute, 'batch');

        return back()->with('success', 'Batch created.');
    }

    public function inviteStaff(Request $request): RedirectResponse
    {
        [$institute, $branch] = $this->context();

        if (! $this->limits->canAdd($institute, 'users')) {
            return back()->with('error', $this->limits->limitMessage($institute, 'users'));
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', 'in:trainer,staff'],
            'designation' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make(str()->random(32)),
            'phone' => null,
        ]);

        $user->forceFill([
            'institute_id' => $institute->id,
            'branch_id' => $branch?->id,
            'role' => $data['role'],
            'designation' => $data['designation'] ?? null,
            'invited_at' => now(),
        ])->save();

        // Email a signed password-reset link instead of sending a plaintext
        // password. The invitee sets their own password on first visit.
        $token = Password::broker()->createToken($user);
        $user->notify(new \Illuminate\Auth\Notifications\ResetPassword($token));

        $this->touchStep($institute, 'staff');

        return back()->with('success', 'Invitation sent to '.$data['email'].'.');
    }

    public function complete(): RedirectResponse
    {
        [$institute] = $this->context();

        $institute->forceFill([
            'onboarding_completed_at' => now(),
            'onboarding_step' => 'complete',
        ])->save();

        return redirect()->route('dashboard')
            ->with('success', 'Setup complete — welcome to '.$institute->name.'!');
    }

    /**
     * @return array{0: \App\Models\Institute, 1: ?\App\Models\Branch}
     */
    private function context(): array
    {
        $user = Auth::user();
        $institute = $user->institute;

        abort_if(! $institute, 404);
        abort_unless($user->role === 'admin' || $user->isSuperAdmin(), 403, 'Only the institute owner can run setup.');

        $branch = BranchContext::current($user)
            ?? Branch::where('institute_id', $institute->id)->orderBy('id')->first();

        return [$institute, $branch];
    }

    private function touchStep(\App\Models\Institute $institute, string $step): void
    {
        if ($institute->onboarding_completed_at === null) {
            $institute->forceFill(['onboarding_step' => $step])->save();
        }
    }

    private function defaultProject(int $instituteId, ?int $branchId): Project
    {
        $project = Project::where('institute_id', $instituteId)->orderBy('id')->first();

        if ($project) {
            return $project;
        }

        return Project::create([
            'institute_id' => $instituteId,
            'branch_id' => $branchId,
            'name' => 'General Training',
            'code' => 'GENERAL',
            'description' => 'Default training project created during setup.',
            'status' => 'active',
        ]);
    }
}
