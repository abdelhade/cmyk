<?php

namespace App\View\Pages\Admin\Accounts;

use App\Models\Account;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Create extends Page
{
    /**
     * @param  array<string, string>  $accountTypes
     * @param  Collection<int, \App\Models\CustomerCategory>  $customerCategories
     */
    public function __construct(
        public Account $parentAccount,
        public array $accountTypes,
        public string $type,
        public string $typeLabel,
        public string $categoryLabel,
        public Collection $customerCategories,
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

    public function showsCustomerCategory(): bool
    {
        return $this->type === 'customer';
    }

    public function canCreateCustomerCategory(): bool
    {
        return auth()->user()?->hasPermission('customer_categories.create') ?? false;
    }
}
