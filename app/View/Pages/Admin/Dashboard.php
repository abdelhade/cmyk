<?php

namespace App\View\Pages\Admin;

use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Dashboard extends Page
{
    /**
     * @param  Collection<int, \App\Models\Order>  $blockedOrders
     * @param  Collection<int, \App\Models\Order>  $urgentOrders
     */
    public function __construct(
        public int $newOrdersCount,
        public int $pendingProofsCount,
        public int $inProductionCount,
        public Collection $blockedOrders,
        public Collection $urgentOrders,
    ) {}

    public function render(): View
    {
        return view('pages.admin.dashboard');
    }
}
