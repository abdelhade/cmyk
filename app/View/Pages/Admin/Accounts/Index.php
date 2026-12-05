<?php

namespace App\View\Pages\Admin\Accounts;

use App\View\Concerns\BuildsSortUrls;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Index extends Page
{
    use BuildsSortUrls;

    /**
     * @param  Collection<int, \App\Models\Account>  $accounts
     * @param  array<string, string>  $accountTypes
     * @param  array{q: string, type: string, sort: string, dir: string}  $filters
     */
    public function __construct(
        public Collection $accounts,
        public array $accountTypes,
        public string $type,
        public array $filters,
    ) {}

    public function render(): View
    {
        return view('pages.admin.accounts.index');
    }

    protected function indexRoute(): string
    {
        return 'admin.accounts.index';
    }
}
