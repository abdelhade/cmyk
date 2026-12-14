<?php

namespace App\View\Pages\Admin\Accounts;

use App\Models\Account;
use App\View\Page;
use Illuminate\Contracts\View\View;

class Edit extends Page
{
    /**
     * @param  array<string, string>  $accountTypes
     */
    public function __construct(
        public Account $account,
        public array $accountTypes,
        public string $type,
        public string $typeLabel,
        public string $categoryLabel,
    ) {}

    public function render(): View
    {
        return view('pages.admin.accounts.edit');
    }

    public function isSystemAccount(): bool
    {
        return (bool) $this->account->is_system;
    }
}
