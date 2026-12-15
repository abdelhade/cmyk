<?php

namespace App\View\Pages\Admin;

use App\Models\Account;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Reports extends Page
{
    /** @var Collection<int, array{account: Account, isDebit: bool, absBal: float}> */
    public Collection $trialRows;

    public float $sumDebit = 0.0;

    public float $sumCredit = 0.0;

    /**
     * @param  Collection<int, Account>  $leafAccounts
     * @param  Collection<int|string, array{stage: int, name: string, count: int, total: float}>  $stageBreakdown
     * @param  array{q: string}  $filters
     * @param  array<int, float>  $accountBalances
     */
    public function __construct(
        public Collection $leafAccounts,
        public float $totalRevenues,
        public float $totalExpenses,
        public float $netIncome,
        public float $cashAndBanks,
        public float $customersReceivable,
        public float $suppliersPayable,
        public Collection $stageBreakdown,
        public float $outsourceTotal,
        public float $avgWastage,
        public array $filters,
        array $accountBalances = [],
    ) {
        $rows = [];

        foreach ($leafAccounts as $account) {
            $bal = $accountBalances[$account->id] ?? $account->balance();
            $isDebit = ($account->isDebitNormal() && $bal >= 0) || (! $account->isDebitNormal() && $bal < 0);
            $absBal = abs($bal);

            if ($isDebit) {
                $this->sumDebit += $absBal;
            } else {
                $this->sumCredit += $absBal;
            }

            if ($absBal > 0) {
                $rows[] = ['account' => $account, 'isDebit' => $isDebit, 'absBal' => $absBal];
            }
        }

        $this->trialRows = collect($rows);
    }

    public function render(): View
    {
        return view('pages.admin.reports');
    }
}
