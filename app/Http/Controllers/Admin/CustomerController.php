<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Customer;
use App\Models\CustomerCategory;
use App\Models\CustomerLedgerEntry;
use App\Services\AccountingService;
use App\Services\SequenceService;
use App\View\Pages\Admin\Customers\Create;
use App\View\Pages\Admin\Customers\Edit;
use App\View\Pages\Admin\Customers\Index;
use App\View\Pages\Admin\Customers\Show;
use App\View\Pages\Shared\StatementPrint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    private const SORTABLE = ['name', 'phone', 'payment_terms', 'price_list_name', 'credit_limit', 'created_at'];

    public function index(Request $request): Index
    {
        $sort = in_array($request->query('sort'), self::SORTABLE, true) ? $request->query('sort') : 'name';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        $customers = Customer::query()
            ->with(['account', 'category'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.$request->string('q')->trim().'%';
                $query->where(function ($inner) use ($q) {
                    $inner->where('name', 'like', $q)
                        ->orWhere('phone', 'like', $q)
                        ->orWhere('tax_number', 'like', $q);
                });
            })
            ->when($request->filled('price_list'), fn ($q) => $q->where('price_list_name', $request->string('price_list')))
            ->when($request->filled('customer_category_id'), fn ($q) => $q->where('customer_category_id', $request->integer('customer_category_id')))
            ->orderBy($sort, $dir)
            ->orderBy('id')
            ->paginate(30)
            ->withQueryString();

        $priceLists = Customer::query()->select('price_list_name')->distinct()->orderBy('price_list_name')->pluck('price_list_name');

        return new Index(
            customers: $customers,
            priceLists: $priceLists,
            categories: CustomerCategory::query()->orderBy('name')->get(),
            filters: [
                'q' => $request->string('q')->toString(),
                'price_list' => $request->string('price_list')->toString(),
                'customer_category_id' => $request->string('customer_category_id')->toString(),
                'sort' => $sort,
                'dir' => $dir,
            ],
        );
    }

    public function create(): Create
    {
        return new Create(categories: CustomerCategory::query()->orderBy('name')->get());
    }

    public function store(Request $request, AccountingService $accounting): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data, $accounting) {
            $category = CustomerCategory::customerPayload(
                isset($data['customer_category_id']) ? (int) $data['customer_category_id'] : null
            );
            $customer = Customer::create([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'tax_number' => $data['tax_number'] ?? null,
                'payment_terms' => $data['payment_terms'],
                'price_list_name' => $data['price_list_name'],
                'customer_category_id' => $category['customer_category_id'],
                'classification' => $category['classification'],
                'credit_limit' => $data['credit_limit'],
                'opening_balance' => $data['opening_balance'] ?? 0,
            ]);

            $customerAcc = $accounting->ensureCustomerAccount($customer);

            if ((float) ($data['opening_balance'] ?? 0) > 0) {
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

        return redirect()
            ->route('admin.customers.index')
            ->with('success', 'تمت إضافة العميل وفتح حسابه في شجرة الحسابات بنجاح.');
    }

    public function edit(Customer $customer): Edit
    {
        $customer->load(['account', 'category']);

        return new Edit(
            customer: $customer,
            categories: CustomerCategory::query()->orderBy('name')->get(),
        );
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $data = $this->validated($request, $customer);

        DB::transaction(function () use ($data, $customer) {
            $category = CustomerCategory::customerPayload(
                isset($data['customer_category_id']) ? (int) $data['customer_category_id'] : null
            );
            $customer->fill([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'tax_number' => $data['tax_number'] ?? null,
                'payment_terms' => $data['payment_terms'],
                'price_list_name' => $data['price_list_name'],
                'customer_category_id' => $category['customer_category_id'],
                'classification' => $category['classification'],
                'credit_limit' => $data['credit_limit'],
            ]);

            $customer->save();
        });

        return redirect()
            ->route('admin.customers.index')
            ->with('success', 'تم تحديث بيانات العميل.');
    }

    public function show(Customer $customer): Show
    {
        $customer->load(['account', 'orders', 'category']);
        $balance = $customer->currentBalance();
        $ledgerEntries = $customer->ledgerEntries()->get();
        $cashAccounts = Account::whereIn('category', ['cashbox', 'bank'])->where('is_group', false)->orderBy('code')->get();
        $revenueAccounts = Account::where('category', 'revenue')->where('is_group', false)->orderBy('code')->get();

        return new Show(
            customer: $customer,
            balance: $balance,
            ledgerEntries: $ledgerEntries,
            cashAccounts: $cashAccounts,
            revenueAccounts: $revenueAccounts,
        );
    }

    public function storeLedgerEntry(Request $request, Customer $customer, AccountingService $accounting, SequenceService $sequences): RedirectResponse
    {
        $data = $request->validate([
            'entry_type' => ['required', 'in:receipt,credit_note,return,invoice'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'cash_account_id' => ['nullable', 'exists:accounts,id'],
            'reference' => ['nullable', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        $isDebit = $data['entry_type'] === 'invoice';
        $reference = ! empty($data['reference']) ? $data['reference'] : $sequences->nextReference(strtoupper($data['entry_type']));

        try {
            DB::transaction(function () use ($customer, $data, $isDebit, $reference, $accounting) {
                $customerAcc = $accounting->ensureCustomerAccount($customer);
                $counterAccount = $data['entry_type'] === 'receipt'
                    ? (! empty($data['cash_account_id']) ? Account::find($data['cash_account_id']) : $accounting->defaultCashAccount())
                    : $accounting->revenueAccountForActivity('other');

                if (! $customerAcc || ! $counterAccount) {
                    throw new \InvalidArgumentException('تعذر إتمام القيد المحاسبي: تأكد من توفر الحساب المقابل وحساب العميل.');
                }

                CustomerLedgerEntry::create([
                    'customer_id' => $customer->id,
                    'entry_type' => $data['entry_type'],
                    'reference' => $reference,
                    'description' => $data['description'],
                    'debit' => $isDebit ? $data['amount'] : 0,
                    'credit' => $isDebit ? 0 : $data['amount'],
                    'entry_date' => now()->toDateString(),
                ]);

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
            });
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'تم قيد الحركة المالية في كشف حساب العميل وشجرة الحسابات.');
    }

    public function statementPrint(Customer $customer): StatementPrint
    {
        $balance = $customer->currentBalance();
        $ledgerEntries = $customer->ledgerEntries()->get();

        return new StatementPrint(
            customer: $customer,
            balance: $balance,
            ledgerEntries: $ledgerEntries,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Customer $customer = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'tax_number' => ['nullable', 'string', 'max:100'],
            'payment_terms' => ['required', 'string', 'max:100'],
            'price_list_name' => ['required', 'string', 'max:100'],
            'customer_category_id' => ['nullable', 'exists:customer_categories,id'],
            'credit_limit' => ['required', 'numeric', 'min:0'],
            'opening_balance' => [$customer ? 'nullable' : 'required', 'numeric', 'min:0'],
        ], [
            'phone.required' => 'رقم الهاتف مطلوب لمتابعة الطلب من البوابة.',
        ]);
    }
}
