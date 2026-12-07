<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Institute;
use App\Models\PlatformInvoice;
use App\Services\Billing\InvoiceService;
use App\Services\Billing\SubscriptionService;
use App\Services\Platform\PlatformAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly SubscriptionService $subscriptions,
        private readonly PlatformAuditService $audit,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = (string) $request->query('status');

        $invoices = PlatformInvoice::withoutGlobalScope('institute')
            ->with(['institute', 'plan'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('number', 'like', '%'.$search.'%')
                        ->orWhereHas('institute', fn ($institute) => $institute
                            ->where('name', 'like', '%'.$search.'%')
                            ->orWhere('code', 'like', '%'.$search.'%'));
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('platform.invoices.index', [
            'invoices' => $invoices,
            'institutes' => Institute::orderBy('name')->get(['id', 'name', 'code']),
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'institute_id' => 'required|exists:institutes,id',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
        ]);

        $institute = Institute::findOrFail($data['institute_id']);
        $subscription = $this->subscriptions->current($institute);

        $invoice = $this->invoices->createManual(
            $institute,
            $data['description'],
            (float) $data['amount'],
            $subscription
        );

        $this->audit->record(
            'tenant.invoice.created',
            $institute,
            'Manual invoice created.',
            newValues: ['number' => $invoice->number, 'total' => $invoice->total, 'currency' => $invoice->currency],
            targetType: 'platform_invoice',
            targetId: $invoice->id,
        );

        return redirect()->route('platform.tenants.show', $institute)
            ->with('success', 'Manual invoice '.$invoice->number.' created.');
    }

    public function markPaid(PlatformInvoice $invoice): RedirectResponse
    {
        $oldStatus = $invoice->status;

        $paid = $this->invoices->markPaid($invoice, [
            'gateway' => 'manual',
            'reference' => 'platform:'.auth()->id(),
        ]);

        if ($paid) {
            $this->audit->record(
                'tenant.invoice.paid',
                $invoice->institute,
                'Invoice marked as paid.',
                ['status' => $oldStatus],
                ['status' => 'paid'],
                'platform_invoice',
                $invoice->id,
            );
        }

        return back()->with(
            $paid ? 'success' : 'error',
            $paid ? 'Invoice marked as paid.' : 'This invoice could not be marked paid.'
        );
    }

    public function void(PlatformInvoice $invoice): RedirectResponse
    {
        $oldStatus = $invoice->status;

        $voided = $this->invoices->markVoid($invoice);

        if ($voided) {
            $this->audit->record(
                'tenant.invoice.voided',
                $invoice->institute,
                'Invoice voided.',
                ['status' => $oldStatus],
                ['status' => 'void'],
                'platform_invoice',
                $invoice->id,
            );
        }

        return back()->with(
            $voided ? 'success' : 'error',
            $voided ? 'Invoice voided.' : 'This invoice could not be voided.'
        );
    }
}
