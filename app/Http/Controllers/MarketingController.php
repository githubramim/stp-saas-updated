<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\View\View;

/**
 * Public marketing and legal pages. These are intentionally server-rendered and
 * tenant-agnostic so they work before login and without a database tenant.
 */
class MarketingController extends Controller
{
    public function pricing(): View
    {
        return view('marketing.pricing', [
            'plans' => Plan::active()->get(),
            'features' => (array) config('billing.features', []),
            'annualMultiplier' => (int) config('billing.annual_multiplier', 10),
        ]);
    }

    public function help(): View
    {
        return view('marketing.help');
    }

    public function terms(): View
    {
        return view('legal.terms');
    }

    public function privacy(): View
    {
        return view('legal.privacy');
    }
}
