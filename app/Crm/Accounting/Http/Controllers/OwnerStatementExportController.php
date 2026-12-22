<?php

namespace App\Crm\Accounting\Http\Controllers;

use App\Core\Http\Controllers\Controller;
use App\Crm\Accounting\Models\OwnerStatement;
use App\Core\Audit\CrmAuditService;
use App\Crm\Accounting\Services\StatementPdfService;
use Illuminate\Support\Facades\Gate;

class OwnerStatementExportController extends Controller
{
    public function downloadPdf(
        OwnerStatement $statement,
        StatementPdfService $pdfService,
        CrmAuditService $audit
    ) {
        if (! auth()->check()) {
            abort(403, 'Authentication required.');
        }

        Gate::authorize('view', $statement);

        $pdfBytes = $pdfService->render($statement);

        $audit->log(auth()->user(), $statement, 'statement_pdf_downloaded', [], [
            'statement_number' => $statement->statement_number,
        ]);

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . basename((string) $statement->statement_number) . '.pdf"',
            'Content-Length' => strlen($pdfBytes),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
