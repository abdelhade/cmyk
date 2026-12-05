<?php

namespace App\View\Pages\Portal;

use App\Models\Customer;
use App\View\Concerns\BuildsLedgerRows;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Dashboard extends Page
{
    use BuildsLedgerRows;

    /**
     * @param  Collection<int, \App\Models\Order>  $orders
     * @param  Collection<int, \App\Models\CustomerLedgerEntry>  $ledgerEntries
     * @param  Collection<int, \App\Models\PortalNotification>  $notifications
     */
    public function __construct(
        public Customer $customer,
        public float $balance,
        public float $availableCredit,
        public Collection $orders,
        public Collection $ledgerEntries,
        public Collection $notifications,
    ) {}

    public function render(): View
    {
        return view('pages.portal.dashboard');
    }
}
