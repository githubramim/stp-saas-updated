<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Platform\PlatformAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function __construct(private readonly PlatformAuditService $audit) {}

    public function index(): View
    {
        $plans = Plan::query()
            ->withCount([
                'subscriptions as active_subscriptions_count' => fn ($query) => $query->whereIn('status', [
                    Subscription::STATUS_ACTIVE,
                    Subscription::STATUS_TRIALING,
                ]),
                'subscriptions as total_subscriptions_count',
            ])
            ->orderBy('sort_order')
            ->get();

        return view('platform.plans.index', [
            'plans' => $plans,
            'featureOptions' => config('billing.features', []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $plan = Plan::create($this->validated($request));

        $this->audit->record(
            'platform.plan.created',
            null,
            'Subscription plan created.',
            newValues: $plan->only(['name', 'code', 'price', 'billing_interval']),
            targetType: 'plan',
            targetId: $plan->id,
        );

        return redirect()->route('platform.plans.index')
            ->with('success', $plan->name.' plan created.');
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $old = $plan->only(['name', 'code', 'price', 'billing_interval', 'max_students', 'max_users', 'is_active']);
        $plan->update($this->validated($request, $plan));

        $this->audit->record(
            'platform.plan.updated',
            null,
            'Subscription plan updated.',
            $old,
            $plan->only(['name', 'code', 'price', 'billing_interval', 'max_students', 'max_users', 'is_active']),
            'plan',
            $plan->id,
        );

        return redirect()->route('platform.plans.index')
            ->with('success', $plan->name.' plan updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Plan $plan = null): array
    {
        $featureKeys = array_keys(config('billing.features', []));

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => [
                'required', 'string', 'max:50', 'alpha_dash',
                Rule::unique('plans', 'code')->ignore($plan?->id),
            ],
            'description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'billing_interval' => 'required|in:month,year',
            'trial_days' => 'required|integer|min:0|max:365',
            'max_students' => 'nullable|integer|min:0',
            'max_branches' => 'nullable|integer|min:0',
            'max_users' => 'nullable|integer|min:0',
            'max_storage_mb' => 'nullable|integer|min:0',
            'sms_credits' => 'nullable|integer|min:0',
            'sort_order' => 'nullable|integer|min:0',
            'features' => 'nullable|array',
            'features.*' => 'string|in:'.implode(',', $featureKeys),
        ]);

        $data['currency'] = strtoupper($data['currency'] ?? 'BDT');
        $data['features'] = array_values(array_unique($data['features'] ?? []));
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
