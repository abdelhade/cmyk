<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(): View
    {
        $customers = Customer::with(['user', 'account'])->orderBy('name')->get();

        return view('admin.customers', compact('customers'));
    }

    public function store(Request $request, AccountingService $accounting): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'tax_number' => ['nullable', 'string', 'max:100'],
            'payment_terms' => ['required', 'string', 'max:100'],
            'price_list_name' => ['required', 'string', 'max:100'],
            'credit_limit' => ['required', 'numeric', 'min:0'],
            'opening_balance' => ['required', 'numeric', 'min:0'],
            'portal_username' => ['nullable', 'string', 'max:100', 'unique:users,username'],
            'portal_password' => ['nullable', 'string', 'min:4'],
        ]);

        DB::transaction(function () use ($data, $accounting) {
            $userId = null;
            if (! empty($data['portal_username']) && ! empty($data['portal_password'])) {
                $user = User::create([
                    'name' => $data['name'],
                    'username' => $data['portal_username'],
                    'email' => $data['portal_username'].'@client.local',
                    'role' => 'customer',
                    'password' => Hash::make($data['portal_password']),
                ]);
                $userId = $user->id;
            }

            $customer = Customer::create([
                'user_id' => $userId,
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'tax_number' => $data['tax_number'] ?? null,
                'payment_terms' => $data['payment_terms'],
                'price_list_name' => $data['price_list_name'],
                'credit_limit' => $data['credit_limit'],
                'opening_balance' => $data['opening_balance'],
            ]);

            $customerAcc = $accounting->ensureCustomerAccount($customer);

            if ((float) $data['opening_balance'] > 0) {
                CustomerLedgerEntry::create([
                    'customer_id' => $customer->id,
                    'entry_type' => 'opening',
                    'reference' => 'OB-'.$customer->id,
                    'description' => 'رصيد افتتاحي',
                    'debit' => $data['opening_balance'],
                    'credit' => 0,
                    'entry_date' => now()->toDateString(),
                ]);

                $equityAcc = $accounting->equityOpeningAccount();
                if ($customerAcc && $equityAcc) {
                    $accounting->createJournalEntry(
                        "قيد رصيد افتتاحي للعميل {$customer->name}",
                        [
                            ['account_id' => $customerAcc->id, 'debit' => (float) $data['opening_balance'], 'credit' => 0],
                            ['account_id' => $equityAcc->id, 'debit' => 0, 'credit' => (float) $data['opening_balance']],
                        ],
                        'OB-'.$customer->id
                    );
                }
            }
        });

        return back()->with('success', 'تمت إضافة العميل وفتح حسابه في شجرة الحسابات بنجاح.');
    }

    public function show(Customer $customer): View
    {
        $customer->load(['user', 'account', 'orders']);
        $balance = $customer->currentBalance();
        $ledgerEntries = $customer->ledgerEntries()->get();
        $cashAccounts = Account::whereIn('category', ['cashbox', 'bank'])->where('is_group', false)->orderBy('code')->get();
        $revenueAccounts = Account::where('category', 'revenue')->where('is_group', false)->orderBy('code')->get();

        return view('admin.customer-show', compact('customer', 'balance', 'ledgerEntries', 'cashAccounts', 'revenueAccounts'));
    }

    public function storeLedgerEntry(Request $request, Customer $customer, AccountingService $accounting): RedirectResponse
    {
        $data = $request->validate([
            'entry_type' => ['required', 'in:receipt,credit_note,return,invoice'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'cash_account_id' => ['nullable', 'exists:accounts,id'],
            'reference' => ['nullable', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        $isDebit = $data['entry_type'] === 'invoice';
        $reference = ! empty($data['reference']) ? $data['reference'] : strtoupper($data['entry_type']).'-'.time();

        DB::transaction(function () use ($customer, $data, $isDebit, $reference, $accounting) {
            CustomerLedgerEntry::create([
                'customer_id' => $customer->id,
                'entry_type' => $data['entry_type'],
                'reference' => $reference,
                'description' => $data['description'],
                'debit' => $isDebit ? $data['amount'] : 0,
                'credit' => $isDebit ? 0 : $data['amount'],
                'entry_date' => now()->toDateString(),
            ]);

            $customerAcc = $accounting->ensureCustomerAccount($customer);
            if ($customerAcc) {
                $counterAccount = $data['entry_type'] === 'receipt'
                    ? (! empty($data['cash_account_id']) ? Account::find($data['cash_account_id']) : $accounting->defaultCashAccount())
                    : $accounting->revenueAccountForActivity('other');

                if ($counterAccount) {
                    $lines = $isDebit
                        ? [
                            ['account_id' => $customerAcc->id, 'debit' => (float) $data['amount'], 'credit' => 0],
                            ['account_id' => $counterAccount->id, 'debit' => 0, 'credit' => (float) $data['amount']],
                        ]
                        : [
                            ['account_id' => $counterAccount->id, 'debit' => (float) $data['amount'], 'credit' => 0],
                            ['account_id' => $customerAcc->id, 'debit' => 0, 'credit' => (float) $data['amount']],
                        ];

                    $accounting->createJournalEntry($data['description'], $lines, $reference);
                }
            }
        });

        return back()->with('success', 'تم قيد الحركة المالية في كشف حساب العميل وشجرة الحسابات.');
    }

    public function statementPrint(Customer $customer): View
    {
        $balance = $customer->currentBalance();
        $ledgerEntries = $customer->ledgerEntries()->get();

        return view('shared.statement-print', compact('customer', 'balance', 'ledgerEntries'));
    }
}
