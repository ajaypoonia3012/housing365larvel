<?php

namespace App\Portal\Http\Controllers;

use App\Core\Http\Controllers\Controller;
use App\Crm\Accounting\Models\CrmInvoice;
use App\Crm\Accounting\Services\StripePaymentGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PortalOnlinePaymentController extends Controller
{
    public function checkout(CrmInvoice $invoice, StripePaymentGatewayService $gateway)
    {
        $this->authorizeInvoicePayer($invoice);

        $session = $gateway->createCheckoutSession(
            $invoice,
            url('/portal/portal-invoices?payment=success'),
            url('/portal/portal-invoices?payment=cancelled')
        );

        return redirect()->away($session['url']);
    }

    public function sandboxShow(CrmInvoice $invoice)
    {
        $this->authorizeInvoicePayer($invoice);

        return view('portal.sandbox-checkout', compact('invoice'));
    }

    public function sandboxConfirm(Request $request, CrmInvoice $invoice, StripePaymentGatewayService $gateway)
    {
        $this->authorizeInvoicePayer($invoice);

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01|max:' . max(0.01, $invoice->balance_due),
        ]);

        $gateway->reconcilePaidInvoice(
            $invoice,
            (float) $validated['amount'],
            'sandbox_stripe',
            'sbx_' . Str::random(16),
            auth()->user()
        );

        return redirect('/portal/portal-invoices');
    }

    protected function authorizeInvoicePayer(CrmInvoice $invoice): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403, 'Authentication required.');
        }

        if ($user->isBrokerOrAdmin()) {
            return;
        }

        $contact = $user->contact;
        if (! $contact || $invoice->contact_id !== $contact->id) {
            abort(403, 'You are not authorized to pay this invoice.');
        }
    }
}
