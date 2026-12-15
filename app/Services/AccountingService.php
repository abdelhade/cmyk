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

        $resolvedDate = $entryDate ?: now()->toDateString();

        return DB::transaction(function () use ($description, $lines, $reference, $orderId, $resolvedDate) {
            $nextNum = app(SequenceService::class)->nextJournalEntryNumber(substr($resolvedDate, 0, 4));

            $entry = JournalEntry::create([
                'entry_number' => $nextNum,
                'entry_date' => $resolvedDate,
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
        return DB::transaction(function () use ($parent, $name, $category, $isGroup): Account {
            Account::whereKey($parent->id)->lockForUpdate()->first();

            $existingCodes = Account::where('parent_id', $parent->id)->pluck('code');
            $prefixLen = strlen($parent->code);
            $maxSeq = 0;

            foreach ($existingCodes as $existingCode) {
                if (str_starts_with($existingCode, $parent->code)) {
                    $suffix = substr($existingCode, $prefixLen);
                    if ($suffix !== '' && ctype_digit($suffix)) {
                        $maxSeq = max($maxSeq, (int) $suffix);
                    }
                }
            }

            $seq = $maxSeq + 1;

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
        });
    }

    /**
     * Parent group account for an admin accounts `type` (customer, cashbox, …).
     */
    public function parentAccountForType(string $type): Account
    {
        $code = match ($type) {
            'customer' => '1103',
            'supplier' => '2101',
            'cashbox' => '1101',
            'bank' => '1102',
            'warehouse' => '1104',
            'employee' => '2102',
            'expense' => '5',
            'revenue' => '4',
            default => null,
        };

        if ($code) {
            $parent = Account::where('code', $code)->where('is_group', true)->first()
                ?? Account::where('code', $code)->first();

            if ($parent) {
                return $parent;
            }
        }

        if ($type === 'warehouse') {
            $currAssets = Account::where('code', '11')->first();
            if ($currAssets) {
                return Account::create([
                    'parent_id' => $currAssets->id,
                    'code' => '1104',
                    'name' => 'المخازن',
                    'type' => 'asset',
                    'category' => 'warehouse',
                    'is_group' => true,
                    'is_system' => true,
                    'is_active' => true,
                ]);
            }
        }

        if ($type === 'employee') {
            $currLiab = Account::where('code', '21')->first();
            if ($currLiab) {
                return Account::create([
                    'parent_id' => $currLiab->id,
                    'code' => '2102',
                    'name' => 'الموظفين',
                    'type' => 'liability',
                    'category' => 'employee',
                    'is_group' => true,
                    'is_system' => true,
                    'is_active' => true,
                ]);
            }
        }

        throw new InvalidArgumentException("لا يوجد حساب رئيسي لنوع «{$type}».");
    }

    public function ensureCustomerAccount(Customer $customer): ?Account
    {
        if ($customer->account_id && $customer->account) {
            return $customer->account;
        }

        $customersParent = $this->parentAccountForType('customer');
        $account = $this->createChildAccount($customersParent, $customer->name, 'customer');
        $customer->update(['account_id' => $account->id]);

        return $account;
    }

    public function ensureSupplierAccount(Supplier $supplier): ?Account
    {
        if ($supplier->account_id && $supplier->account) {
            return $supplier->account;
        }

        $suppliersParent = $this->parentAccountForType('supplier');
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
