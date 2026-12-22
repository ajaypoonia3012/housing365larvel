<?php

namespace App\Crm\Accounting\Services;

use App\Crm\Accounting\Models\CrmLedgerEntry;
use App\Crm\Accounting\Models\OwnerStatement;

class StatementPdfService
{
    /**
     * Render a valid, self-contained PDF-1.4 binary string for an OwnerStatement.
     */
    public function render(OwnerStatement $statement): string
    {
        $statement->loadMissing(['property', 'owner']);

        $entries = CrmLedgerEntry::where('property_id', $statement->property_id)
            ->where('account_bucket', 'operating')
            ->whereBetween('entry_date', [
                $statement->period_start->toDateString(),
                $statement->period_end->toDateString(),
            ])
            ->orderBy('entry_date')
            ->limit(18)
            ->get();

        $lines = [
            ['text' => 'HOUSING365 PROPERTY MANAGEMENT - OWNER STATEMENT', 'size' => 14, 'y' => 755, 'bold' => true],
            ['text' => "Statement #: {$statement->statement_number}   |   Status: " . strtoupper((string) $statement->status), 'size' => 10, 'y' => 732, 'bold' => false],
            ['text' => 'Owner: ' . ($statement->owner?->full_name ?? 'Owner') . ' (' . ($statement->owner?->email ?? 'N/A') . ')', 'size' => 10, 'y' => 714, 'bold' => false],
            ['text' => 'Property: ' . ($statement->property?->title ?? 'Property #' . $statement->property_id), 'size' => 10, 'y' => 698, 'bold' => false],
            ['text' => 'Period: ' . $statement->period_start->format('M d, Y') . ' to ' . $statement->period_end->format('M d, Y'), 'size' => 10, 'y' => 682, 'bold' => false],
            ['text' => str_repeat('-', 84), 'size' => 9, 'y' => 664, 'bold' => false],
            ['text' => 'FINANCIAL SUMMARY', 'size' => 11, 'y' => 646, 'bold' => true],
            ['text' => 'Gross Collected Income:      $' . number_format((float) $statement->gross_income, 2), 'size' => 10, 'y' => 628, 'bold' => false],
            ['text' => 'Total Operating Expenses:    $' . number_format((float) $statement->total_expenses, 2), 'size' => 10, 'y' => 612, 'bold' => false],
            ['text' => 'Property Management Fee:     $' . number_format((float) $statement->management_fee, 2), 'size' => 10, 'y' => 596, 'bold' => false],
            ['text' => 'NET OWNER PAYOUT:            $' . number_format((float) $statement->net_payout, 2), 'size' => 12, 'y' => 574, 'bold' => true],
            ['text' => str_repeat('-', 84), 'size' => 9, 'y' => 556, 'bold' => false],
            ['text' => 'LEDGER TRANSACTIONS IN PERIOD', 'size' => 11, 'y' => 538, 'bold' => true],
        ];

        $y = 520;
        if ($entries->isEmpty()) {
            $lines[] = ['text' => 'No operating ledger entries recorded during this period.', 'size' => 9, 'y' => $y, 'bold' => false];
        } else {
            foreach ($entries as $entry) {
                $amount = (float) $entry->credit > 0
                    ? '+$' . number_format((float) $entry->credit, 2)
                    : '-$' . number_format((float) $entry->debit, 2);
                $memo = mb_strimwidth((string) $entry->memo, 0, 52, '...');
                $lines[] = [
                    'text' => sprintf('%s  |  %-14s  |  %-12s  |  %s', $entry->entry_date->format('Y-m-d'), $entry->entry_type, $amount, $memo),
                    'size' => 8,
                    'y' => $y,
                    'bold' => false,
                ];
                $y -= 16;
                if ($y < 60) {
                    break;
                }
            }
        }

        $streamLines = ["BT"];
        foreach ($lines as $line) {
            $font = $line['bold'] ? '/F2' : '/F1';
            $escaped = $this->escapePdfText($line['text']);
            $streamLines[] = "{$font} {$line['size']} Tf 1 0 0 1 45 {$line['y']} Tm ({$escaped}) Tj";
        }
        $streamLines[] = "ET";
        $stream = implode("\n", $streamLines);

        return $this->assemblePdf($stream);
    }

    protected function escapePdfText(string $text): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
    }

    protected function assemblePdf(string $stream): string
    {
        $objects = [];
        $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objects[] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        $objects[] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>\nendobj\n";
        $objects[] = "4 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n{$stream}\nendstream\nendobj\n";
        $objects[] = "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";
        $objects[] = "6 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>\nendobj\n";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}
