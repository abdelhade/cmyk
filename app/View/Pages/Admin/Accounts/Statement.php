<?php

namespace App\View\Pages\Admin\Accounts;

use App\Models\Account;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Statement extends Page
{
    /**
     * @param  Collection<int, array{line: mixed, entry: mixed, running: float}>  $ledgerRows
     * @param  Collection<int, \App\Models\Order>  $orders
     */
    public function __construct(
        public Account $account,
        public float $balance,
        public Collection $ledgerRows,
        public string $generatedAt,
        public Collection $orders = new Collection,
    ) {}

    public function render(): View
    {
        return view('pages.accounts.statement');
    }
}
