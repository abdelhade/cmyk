<?php

namespace App\View\Pages\Admin\PurchaseInvoices;

use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Create extends Page
{
    /**
     * @param  Collection<int, \App\Models\Supplier>  $suppliers
     * @param  Collection<int, \App\Models\Item>  $items
     * @param  Collection<int, \App\Models\Account>  $cashAccounts
     * @param  list<array{item_id?: mixed, quantity?: mixed, unit_price?: mixed, line_total?: mixed}>  $lines
     */
    public function __construct(
        public Collection $suppliers,
        public Collection $items,
        public Collection $cashAccounts,
        public array $lines = [],
    ) {
        if ($this->lines === []) {
            $this->lines = [
                ['item_id' => '', 'quantity' => 1, 'unit_price' => '', 'line_total' => ''],
            ];
        }
    }

    public function render(): View
    {
        return view('pages.admin.purchase-invoices.create');
    }
}
