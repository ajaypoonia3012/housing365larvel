<?php

use App\Crm\Transactions\Http\Controllers\CrmDocumentController;
use App\Crm\Mailbox\Http\Controllers\CrmMailboxAttachmentController;
use App\Crm\Esign\Http\Controllers\EsignStudioController;
use App\Crm\Accounting\Http\Controllers\OwnerStatementExportController;
use Illuminate\Support\Facades\Route;

$crmDomain = config('domains.crm');

Route::group(filled($crmDomain) ? ['domain' => $crmDomain] : [], function (): void {
    // Authenticated CRM Private Vault Document Downloads & Owner Statement PDFs
    Route::get('/crm-vault/documents/{document}/download', [CrmDocumentController::class, 'download'])
        ->name('crm.documents.download');
    Route::get('/crm-vault/statements/{statement}/pdf', [OwnerStatementExportController::class, 'downloadPdf'])
        ->name('crm.statements.pdf');
    Route::get('/crm/mailbox/messages/{message}/attachments/{index}', [CrmMailboxAttachmentController::class, 'download'])
        ->name('crm.mailbox.attachment.download');

    // CRM Visual DigiSign Studio
    Route::get('/crm/esign-studio/{envelope}', [EsignStudioController::class, 'show'])->name('crm.esign-studio.show');
    Route::get('/crm/esign-studio/{envelope}/pdf', [EsignStudioController::class, 'sourcePdf'])->name('crm.esign-studio.pdf');
    Route::post('/crm/esign-studio/{envelope}/recipients', [EsignStudioController::class, 'saveRecipients'])->name('crm.esign-studio.recipients.save');
    Route::post('/crm/esign-studio/{envelope}/fields', [EsignStudioController::class, 'saveFields'])->name('crm.esign-studio.fields.save');
    Route::post('/crm/esign-studio/{envelope}/upload-logo', [EsignStudioController::class, 'uploadQuickLogo'])->name('crm.esign-studio.upload-logo');
    Route::post('/crm/esign-studio/{envelope}/save-as-template', [EsignStudioController::class, 'saveAsTemplate'])->name('crm.esign-studio.save-template');
    Route::post('/crm/esign-studio/{envelope}/send', [EsignStudioController::class, 'send'])->name('crm.esign-studio.send');
});
