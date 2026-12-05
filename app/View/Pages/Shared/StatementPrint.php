<?php

namespace App\View\Pages\Shared;

use App\Models\Customer;
use App\View\Concerns\BuildsLedgerRows;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class StatementPrint extends Page
{
    use BuildsLedgerRows;

    /**
     * @param  Collection<int, \App\Models\CustomerLedgerEntry>  $ledgerEntries
     */
    public function __construct(
        public Customer $customer,
        public float $balance,
        public Collection $ledgerEntries,
    ) {}

    public function render(): View
    {
        return view('pages.shared.statement-print');
    }
}
