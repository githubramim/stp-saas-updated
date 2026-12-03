<?php

namespace App\Http\Controllers;

use App\Mail\DemoRequestMail;
use App\Models\DemoRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

/**
 * Public demo request form. Leads are always stored first, then the sales team
 * is emailed; a mail outage never loses the enquiry.
 */
class DemoRequestController extends Controller
{
    public function create(): View
    {
        return view('marketing.demo');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'institute_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'role' => ['nullable', 'string', 'max:100'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        $demo = DemoRequest::create($data + [
            'status' => DemoRequest::STATUS_NEW,
            'source' => 'website',
            'ip' => $request->ip(),
        ]);

        try {
            Mail::to(config('marketing.demo_email'))
                ->send(new DemoRequestMail($demo));
        } catch (Throwable $e) {
            Log::warning('Demo request email failed', [
                'demo_request_id' => $demo->id,
                'error' => $e->getMessage(),
            ]);
        }

        return redirect()->route('demo.create')
            ->with('success', 'Thanks! Our team will contact you within one business day.');
    }
}
