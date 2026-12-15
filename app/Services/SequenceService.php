<?php

namespace App\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class SequenceService
{
    public function nextOrderNumber(): string
    {
        $seq = $this->next(
            'order',
            fn (): int => max(2085, $this->maxNumericSuffix('orders', 'order_number', 'ORD-'))
        );

        return 'ORD-'.$seq;
    }

    public function nextJournalEntryNumber(?string $year = null): string
    {
        $year = $year ?: date('Y');
        $prefix = "JE-{$year}-";

        $seq = $this->next(
            "journal_{$year}",
            fn (): int => $this->maxNumericSuffix('journal_entries', 'entry_number', $prefix)
        );

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function nextPurchaseOrderNumber(string $prefix = 'PO', ?string $year = null): string
    {
        $year = $year ?: date('Y');
        $fullPrefix = "{$prefix}-{$year}-";

        $seq = $this->next(
            strtolower($prefix)."_{$year}",
            fn (): int => $this->maxNumericSuffix('purchase_orders', 'po_number', $fullPrefix)
        );

        return $fullPrefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function nextInvoiceNumber(?string $year = null): string
    {
        $year = $year ?: date('Y');
        $prefix = "INV-{$year}-";

        $seq = $this->next(
            "invoice_{$year}",
            fn (): int => $this->maxNumericSuffix('orders', 'invoice_number', $prefix)
        );

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function nextReference(string $prefix, ?string $year = null): string
    {
        $year = $year ?: date('Y');
        $cleanPrefix = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', $prefix) ?: 'REF');
        $fullPrefix = "{$cleanPrefix}-{$year}-";

        $seq = $this->next(
            'ref_'.strtolower($cleanPrefix)."_{$year}",
            fn (): int => max(
                $this->maxNumericSuffix('journal_entries', 'reference', $fullPrefix),
                $this->maxNumericSuffix('customer_ledger_entries', 'reference', $fullPrefix)
            )
        );

        return $fullPrefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Atomically allocate the next integer in a named sequence.
     *
     * @param  callable(): int  $floorResolver
     */
    private function next(string $key, callable $floorResolver): int
    {
        return DB::transaction(function () use ($key, $floorResolver): int {
            $row = DB::table('document_sequences')->where('key', $key)->lockForUpdate()->first();

            if (! $row) {
                $floor = (int) $floorResolver();

                try {
                    DB::table('document_sequences')->insert([
                        'key' => $key,
                        'last_number' => $floor,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } catch (QueryException) {
                    // Another concurrent transaction initialized the same sequence key first.
                }

                $row = DB::table('document_sequences')->where('key', $key)->lockForUpdate()->first();
            }

            $next = (int) $row->last_number + 1;

            DB::table('document_sequences')
                ->where('key', $key)
                ->update([
                    'last_number' => $next,
                    'updated_at' => now(),
                ]);

            return $next;
        });
    }

    private function maxNumericSuffix(string $table, string $column, string $prefix): int
    {
        $values = DB::table($table)
            ->where($column, 'like', $prefix.'%')
            ->pluck($column);

        $max = 0;
        $prefixLen = strlen($prefix);

        foreach ($values as $value) {
            $suffix = substr((string) $value, $prefixLen);
            if ($suffix !== '' && ctype_digit($suffix)) {
                $max = max($max, (int) $suffix);
            }
        }

        return $max;
    }
}
