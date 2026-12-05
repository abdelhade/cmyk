<?php

namespace App\View\Pages\Admin\Transfers;

use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Create extends Page
{
    /**
     * @param  Collection<int, \App\Models\Account>  $cashAccounts
     */
    public function __construct(
        public Collection $cashAccounts,
    ) {}

    public function render(): View
    {
        return view('pages.admin.transfers.create');
    }
}
