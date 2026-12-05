<?php

namespace App\View\Pages\Admin;

use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Kanban extends Page
{
    /**
     * @param  array<int, array{name: string, dept: string}>  $stages
     * @param  Collection<int, Collection<int, \App\Models\Order>>  $ordersByStage
     * @param  array<int, string>  $blockedReasons
     */
    public function __construct(
        public array $stages,
        public Collection $ordersByStage,
        public array $blockedReasons,
    ) {}

    /**
     * @return Collection<int, \App\Models\Order>
     */
    public function ordersForStage(int $stage): Collection
    {
        return $this->ordersByStage->get($stage, collect());
    }

    public function render(): View
    {
        return view('pages.admin.kanban');
    }
}
