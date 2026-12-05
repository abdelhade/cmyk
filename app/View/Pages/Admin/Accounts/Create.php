<?php

namespace App\View\Pages\Admin\Accounts;

use App\Models\Account;
use App\View\Page;
use Illuminate\Contracts\View\View;

class Create extends Page
{
    /**
     * @param  array<string, string>  $accountTypes
     */
    public function __construct(
        public Account $parentAccount,
        public array $accountTypes,
        public string $type,
        public string $typeLabel,
        public string $categoryLabel,
    ) {}

    public function render(): View
    {
        return view('pages.admin.accounts.create');
    }

    public function showsPartyFields(): bool
    {
        return in_array($this->type, ['customer', 'supplier'], true);
    }

    public function showsCreditLimit(): bool
    {
        return $this->type === 'customer';
    }
}
