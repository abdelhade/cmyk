<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Services\AccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountingController extends Controller
{
    public function index(): View
    {
        $accounts = Account::with(['parent', 'children'])->orderBy('code')->get();
        $groupAccounts = $accounts->where('is_group', true);
        $cashAccounts = $accounts->whereIn('category', ['cashbox', 'bank'])->where('is_group', false);
        $expenseAccounts = $accounts->where('category', 'expense')->where('is_group', false);
        $revenueAccounts = $accounts->where('category', 'revenue')->where('is_group', false);
        $journalEntries = JournalEntry::with(['lines.account', 'creator'])->latest()->limit(30)->get();

        return view('admin.accounts', compact(
            'accounts',
            'groupAccounts',
            'cashAccounts',
            'expenseAccounts',
            'revenueAccounts',
            'journalEntries'
        ));
    }

    public function storeAccount(Request $request, AccountingService $accounting): RedirectResponse
    {
        $data = $request->validate([
            'parent_id' => ['required', 'exists:accounts,id'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:cashbox,bank,expense,revenue,other'],
        ]);

        $parent = Account::findOrFail($data['parent_id']);
        $category = $data['category'] === 'other' ? ($parent->category ?? 'other') : $data['category'];

        $accounting->createChildAccount($parent, $data['name'], $category, false);

        return back()->with('success', 'تمت إضافة الحساب في شجرة الحسابات بنجاح.');
    }

    public function storeVoucher(Request $request, AccountingService $accounting): RedirectResponse
    {
        $data = $request->validate([
            'voucher_type' => ['required', 'in:expense,revenue,transfer'],
            'cash_account_id' => ['required', 'exists:accounts,id'],
            'counter_account_id' => ['required', 'exists:accounts,id', 'different:cash_account_id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reference' => ['nullable', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:255'],
        ], [
            'counter_account_id.different' => 'يجب اختيار حساب مقابل مختلف عن الصندوق/البنك.',
        ]);

        $amount = (float) $data['amount'];
        $ref = ! empty($data['reference']) ? $data['reference'] : strtoupper($data['voucher_type']).'-'.time();

        // Expense: Debit Expense, Credit Cashbox/Bank
        // Revenue / Transfer-in: Debit Cashbox/Bank (or destination), Credit Revenue (or source)
        $lines = match ($data['voucher_type']) {
            'expense' => [
                ['account_id' => (int) $data['counter_account_id'], 'debit' => $amount, 'credit' => 0],
                ['account_id' => (int) $data['cash_account_id'], 'debit' => 0, 'credit' => $amount],
            ],
            default => [
                ['account_id' => (int) $data['cash_account_id'], 'debit' => $amount, 'credit' => 0],
                ['account_id' => (int) $data['counter_account_id'], 'debit' => 0, 'credit' => $amount],
            ],
        };

        $accounting->createJournalEntry($data['description'], $lines, $ref);

        return back()->with('success', 'تم ترحيل السند والقيد المحاسبي في شجرة الحسابات.');
    }
}
