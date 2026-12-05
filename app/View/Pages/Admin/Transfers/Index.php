<?php

namespace App\View\Pages\Admin\Transfers;

use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;

class Index extends Page
{
    /**
     * @param  LengthAwarePaginator<int, \App\Models\JournalEntry>  $entries
     * @param  array{q: string}  $filters
     */
    public function __construct(
        public LengthAwarePaginator $entries,
        public array $filters,
    ) {}

    public function render(): View
    {
        return view('pages.admin.transfers.index');
    }
}
