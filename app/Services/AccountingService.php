<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Customer;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\Supplier;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AccountingService
{
    /**
     * Create a balanced double-entry journal entry.
     *
     * @param  array<int, array{account_id: int, debit?: float, credit?: float, memo?: string|null}>  $lines
     */
    public function createJournalEntry(
        string $description,
        array $lines,
        ?string $reference = null,
        ?int $orderId = null,
        ?string $entryDate = null
    ): JournalEntry {
        $totalDebit = round(collect($lines)->sum(fn ($l) => (float) ($l['debit'] ?? 0)), 2);
        $totalCredit = round(collect($lines)->sum(fn ($l) => (float) ($l['credit'] ?? 0)), 2);

        if ($totalDebit <= 0 || abs($totalDebit - $totalCredit) > 0.01) {
            throw new InvalidArgumentException('يجب أن يكون القيد المحاسبي متوازناً (إجمالي المدين يساوي إجمالي الدائن).');
        }

        return DB::transaction(function () use ($description, $lines, $reference, $orderId, $entryDate) {
            $nextNum = 'JE-'.date('Y').'-'.str_pad((string) ((int) JournalEntry::max('id') + 1), 4, '0', STR_PAD_LEFT);

            $entry = JournalEntry::create([
                'entry_number' => $nextNum,
                'entry_date' => $entryDate ?: now()->toDateString(),
                'reference' => $reference,
                'description' => $description,
                'order_id' => $orderId,
                'created_by' => Auth::id(),
            ]);

            foreach ($lines as $line) {
                $debit = round((float) ($line['debit'] ?? 0), 2);
                $credit = round((float) ($line['credit'] ?? 0), 2);
                if ($debit <= 0 && $credit <= 0) {
                    continue;
                }

                JournalEntryLine::create([
                    'journal_entry_id' => $entry->id,
                    'account_id' => $line['account_id'],
                    'debit' => $debit,
                    'credit' => $credit,
                    'memo' => $line['memo'] ?? null,
                ]);
            }

            return $entry->load('lines.account');
        });
    }

    public function createChildAccount(Account $parent, string $name, string $category, bool $isGroup = false): Account
    {
        $existingChildrenCount = Account::where('parent_id', $parent->id)->count();
        $seq = $existingChildrenCount + 1;

        do {
            $code = $parent->code.str_pad((string) $seq, 2, '0', STR_PAD_LEFT);
            $seq++;
        } while (Account::where('code', $code)->exists());

        return Account::create([
            'parent_id' => $parent->id,
            'code' => $code,
            'name' => $name,
            'type' => $parent->type,
            'category' => $category,
            'is_group' => $isGroup,
            'is_system' => false,
            'is_active' => true,
        ]);
    }

    public function ensureCustomerAccount(Customer $customer): ?Account
    {
        if ($customer->account_id && $customer->account) {
            return $customer->account;
        }

        $customersParent = Account::where('code', '1103')->first();
        if (! $customersParent) {
            return null;
        }

        $account = $this->createChildAccount($customersParent, $customer->name, 'customer');
        $customer->update(['account_id' => $account->id]);

        return $account;
    }

    public function ensureSupplierAccount(Supplier $supplier): ?Account
    {
        if ($supplier->account_id && $supplier->account) {
            return $supplier->account;
        }

        $suppliersParent = Account::where('code', '2101')->first();
        if (! $suppliersParent) {
            return null;
        }

        $account = $this->createChildAccount($suppliersParent, $supplier->name, 'supplier');
        $supplier->update(['account_id' => $account->id]);

        return $account;
    }

    public function defaultCashAccount(): ?Account
    {
        return Account::whereIn('category', ['cashbox', 'bank'])
            ->where('is_group', false)
            ->orderBy('code')
            ->first();
    }

    public function revenueAccountForActivity(string $activityType): ?Account
    {
        $code = match ($activityType) {
            'offset' => '4101',
            'screen' => '4102',
            'signage' => '4103',
            'digital' => '4104',
            default => '4105',
        };

        return Account::where('code', $code)->first()
            ?? Account::where('category', 'revenue')->where('is_group', false)->first();
    }

    public function expenseAccountByCode(string $code): ?Account
    {
        return Account::where('code', $code)->first()
            ?? Account::where('category', 'expense')->where('is_group', false)->first();
    }

    public function equityOpeningAccount(): ?Account
    {
        return Account::where('code', '3101')->first();
    }
}
