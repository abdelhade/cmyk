<?php

namespace App\View\Pages\Admin\Customers;

use App\Models\Customer;
use App\View\Concerns\BuildsLedgerRows;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Show extends Page
{
    use BuildsLedgerRows;

    /**
     * @param  Collection<int, \App\Models\CustomerLedgerEntry>  $ledgerEntries
     * @param  Collection<int, \App\Models\Account>  $cashAccounts
     * @param  Collection<int, \App\Models\Account>  $revenueAccounts
     */
    public function __construct(
        public Customer $customer,
        public float $balance,
        public Collection $ledgerEntries,
        public Collection $cashAccounts,
        public Collection $revenueAccounts,
    ) {}

    public function render(): View
    {
        return view('pages.admin.customers.show');
    }
}
