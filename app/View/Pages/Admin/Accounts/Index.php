<?php

namespace App\View\Pages\Admin\Accounts;

use App\Models\Account;
use App\View\Concerns\BuildsSortUrls;
use App\View\Page;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;

class Index extends Page
{
    use BuildsSortUrls;

    /**
     * @param  LengthAwarePaginator<int, Account>  $accounts
     * @param  array<string, string>  $accountTypes
     * @param  array{q: string, type: string, sort: string, dir: string}  $filters
     * @param  array<int, float>  $balances
     */
    public function __construct(
        public LengthAwarePaginator $accounts,
        public array $accountTypes,
        public string $type,
        public array $filters,
        public array $balances = [],
    ) {
        if ($this->balances === []) {
            $this->balances = Account::balancesFor($accounts->items());
        }
    }

    public function accountBalance(Account $account): float
    {
        return $this->balances[$account->id] ?? 0.0;
    }

    public function render(): View
    {
        return view('pages.admin.accounts.index');
    }

    protected function indexRoute(): string
    {
        return 'admin.accounts.index';
    }
}
