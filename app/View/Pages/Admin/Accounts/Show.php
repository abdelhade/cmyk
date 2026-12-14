<?php

namespace App\View\Pages\Admin\Accounts;

use App\Models\Account;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Show extends Page
{
    /**
     * @param  array<string, string>  $accountTypes
     * @param  Collection<int, array{line: mixed, entry: mixed, running: float}>  $ledgerRows
     */
    public function __construct(
        public Account $account,
        public string $type,
        public array $accountTypes,
        public float $balance,
        public Collection $ledgerRows,
    ) {}

    public function render(): View
    {
        return view('pages.admin.accounts.show');
    }

    public function typeLabel(): string
    {
        return $this->accountTypes[$this->type] ?? $this->type;
    }

    public function isPartyAccount(): bool
    {
        return in_array($this->type, ['customer', 'supplier'], true);
    }

    public function partyRoute(): ?string
    {
        return match ($this->type) {
            'customer' => 'admin.customers.index',
            'supplier' => 'admin.suppliers.index',
            default    => null,
        };
    }
}
