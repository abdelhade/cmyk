<?php

namespace App\View\Pages\Admin\Vouchers;

use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Create extends Page
{
    public bool $isReceipt;

    public string $voucherType;

    /** @var Collection<int, \App\Models\Account> */
    public Collection $counterAccounts;

    /**
     * @param  Collection<int, \App\Models\Account>  $cashAccounts
     * @param  Collection<int, \App\Models\Account>  $expenseAccounts
     * @param  Collection<int, \App\Models\Account>  $revenueAccounts
     * @param  'payment'|'receipt'  $mode
     */
    public function __construct(
        public Collection $cashAccounts,
        Collection $expenseAccounts,
        Collection $revenueAccounts,
        public string $mode,
    ) {
        $this->isReceipt = $mode === 'receipt';
        $this->voucherType = $this->isReceipt ? 'revenue' : 'expense';
        $this->counterAccounts = $this->isReceipt ? $revenueAccounts : $expenseAccounts;
    }

    public function render(): View
    {
        return view('pages.admin.vouchers.create');
    }
}
