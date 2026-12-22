@extends('layouts.app')

@section('title', 'Online Rent Checkout | Housing365 Portal')

@section('content')
<section class="pt-28 pb-20 bg-[#F8FAFD] min-h-screen">
    <div class="max-w-lg mx-auto px-4">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-xl p-8">
            <div class="mb-4">
                <x-brand-logo badge="PORTAL" height="46px" />
            </div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-200 mb-3">
                Sandbox Stripe / ACH Mode
            </span>
            <h1 class="font-display text-2xl font-bold text-brand-navy mb-1">Pay Invoice {{ $invoice->invoice_number }}</h1>
            <p class="text-sm text-slate-500 mb-6">{{ $invoice->description }}</p>

            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-2 text-sm mb-6">
                <div class="flex justify-between"><span class="text-slate-500">Property:</span><strong>{{ $invoice->property?->title }}</strong></div>
                <div class="flex justify-between"><span class="text-slate-500">Total Amount:</span><strong>${{ number_format((float) $invoice->total_amount, 2) }}</strong></div>
                <div class="flex justify-between"><span class="text-slate-500">Paid So Far:</span><strong>${{ number_format((float) $invoice->amount_paid, 2) }}</strong></div>
                <div class="flex justify-between text-base pt-2 border-t border-slate-200">
                    <span class="font-bold text-brand-navy">Balance Due:</span>
                    <strong class="text-brand-cyan">${{ number_format($invoice->balance_due, 2) }}</strong>
                </div>
            </div>

            <form method="POST" action="{{ route('portal.invoices.sandbox-confirm', $invoice) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Payment Amount ($)</label>
                    <input type="number" step="0.01" min="0.01" max="{{ $invoice->balance_due }}" name="amount" value="{{ number_format($invoice->balance_due, 2, '.', '') }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm">
                </div>
                <button type="submit" class="w-full py-3.5 rounded-xl bg-brand-cyan hover:bg-brand-cyan-hover text-white font-bold text-xs uppercase tracking-wider shadow transition">
                    Simulate Successful Card / ACH Payment
                </button>
                <a href="{{ url('/portal/portal-invoices') }}" class="block text-center text-xs font-bold text-slate-500 hover:text-slate-800 pt-2">
                    Cancel &amp; Return to Portal
                </a>
            </form>
        </div>
    </div>
</section>
@endsection
