<?php

namespace App\View\Concerns;

use Illuminate\Support\Collection;

/**
 * Expects a public `$ledgerEntries` collection of ledger entries (debit / credit).
 */
trait BuildsLedgerRows
{
    /**
     * Ledger entries with a running balance column.
     *
     * @return Collection<int, array{entry: mixed, running: float}>
     */
    public function ledgerRows(): Collection
    {
        $running = 0.0;

        return $this->ledgerEntries->map(function ($entry) use (&$running) {
            $running += (float) $entry->debit - (float) $entry->credit;

            return ['entry' => $entry, 'running' => $running];
        })->values();
    }
}
