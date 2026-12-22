<?php

use App\Crm\Esign\Http\Controllers\ESignatureController;
use App\Crm\Contacts\Http\Controllers\PortalInviteController;
use App\Portal\Http\Controllers\PortalOnlinePaymentController;
use Illuminate\Support\Facades\Route;

$portalDomain = config('domains.portal');

Route::group(filled($portalDomain) ? ['domain' => $portalDomain] : [], function (): void {
    // Portal Account Activation Invites
    Route::get('/portal/accept-invite/{token}', [PortalInviteController::class, 'show'])->name('portal.invite.show');
    Route::post('/portal/accept-invite/{token}', [PortalInviteController::class, 'accept'])->name('portal.invite.accept');

    // Portal Online Payments (Stripe / Sandbox Checkout)
    Route::get('/portal-pay/invoices/{invoice}/checkout', [PortalOnlinePaymentController::class, 'checkout'])
        ->name('portal.invoices.checkout');
    Route::get('/portal-pay/invoices/{invoice}/sandbox', [PortalOnlinePaymentController::class, 'sandboxShow'])
        ->name('portal.invoices.sandbox-checkout');
    Route::post('/portal-pay/invoices/{invoice}/sandbox', [PortalOnlinePaymentController::class, 'sandboxConfirm'])
        ->name('portal.invoices.sandbox-confirm');

    // Public E-Signature Signing Portal
    Route::get('/esign/sign/{token}', [ESignatureController::class, 'show'])->name('esign.sign.show')->middleware('throttle:30,1');
    Route::post('/esign/sign/{token}', [ESignatureController::class, 'sign'])->name('esign.sign.submit')->middleware('throttle:10,1');
    Route::post('/esign/sign/{token}/decline', [ESignatureController::class, 'decline'])->name('esign.sign.decline')->middleware('throttle:10,1');
    Route::get('/esign/sign/{token}/document', [ESignatureController::class, 'downloadSourceDocument'])->name('esign.sign.document')->middleware('throttle:30,1');
    Route::get('/esign/sign/{token}/certificate', [ESignatureController::class, 'downloadCertificate'])->name('esign.sign.certificate')->middleware('throttle:30,1');
    Route::get('/esign/sign/{token}/signature/{recipient}', [ESignatureController::class, 'signatureImage'])->name('esign.sign.signature-image')->middleware('throttle:60,1');
});
