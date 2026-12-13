<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Customer;
use App\Models\CustomerCategory;
use App\Models\JournalEntry;
use App\Models\Supplier;
use App\Services\AccountingService;
use App\View\Pages\Admin\Accounts\Create as AccountCreate;
use App\View\Pages\Admin\Accounts\Index as AccountIndex;
use App\View\Pages\Admin\Transfers\Create as TransferCreate;
use App\View\Pages\Admin\Transfers\Index as TransferIndex;
use App\View\Pages\Admin\Vouchers\Create as VoucherCreate;
use App\View\Pages\Admin\Vouchers\Index as VoucherIndex;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccountingController extends Controller
{
    public const ACCOUNT_TYPES = [
        'customer' => 'العملاء',
        'supplier' => 'الموردين',
        'cashbox' => 'الصناديق',
        'bank' => 'البنوك',
        'warehouse' => 'المخازن',
        'employee' => 'الموظفين',
        'expense' => 'المصروفات',
        'revenue' => 'الإيرادات',
    ];

    private const SORTABLE = ['code', 'name', 'type', 'category'];

    public function index(Request $request): AccountIndex
    {
        $type = $request->query('type', 'customer');
        if (! array_key_exists($type, self::ACCOUNT_TYPES)) {
            $type = 'customer';
        }

        $sort = in_array($request->query('sort'), self::SORTABLE, true) ? $request->query('sort') : 'code';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        $accounts = Account::query()
            ->with('parent')
            ->where('is_group', false)
            ->tap(fn (Builder $q) => $this->applyAccountType($q, $type))
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.$request->string('q')->trim().'%';
                $query->where(function ($inner) use ($q) {
                    $inner->where('name', 'like', $q)->orWhere('code', 'like', $q);
                });
            })
            ->orderBy($sort, $dir)
            ->orderBy('id')
            ->get();

        return new AccountIndex(
            accounts: $accounts,
            accountTypes: self::ACCOUNT_TYPES,
            type: $type,
            filters: [
                'q' => $request->string('q')->toString(),
                'type' => $type,
                'sort' => $sort,
                'dir' => $dir,
            ],
        );
    }

    public function create(Request $request, AccountingService $accounting): AccountCreate
    {
        $type = $request->query('type', 'customer');
        if (! array_key_exists($type, self::ACCOUNT_TYPES)) {
            $type = 'customer';
        }

        $parent = $accounting->parentAccountForType($type);

        return new AccountCreate(
            parentAccount: $parent,
            accountTypes: self::ACCOUNT_TYPES,
            type: $type,
            typeLabel: self::ACCOUNT_TYPES[$type],
            categoryLabel: $this->categoryLabel($type),
            customerCategories: $type === 'customer'
                ? CustomerCategory::query()->orderBy('name')->get()
                : collect(),
        );
    }

    public function storeAccount(Request $request, AccountingService $accounting): RedirectResponse
    {
        $type = $request->input('type', 'customer');
        if (! array_key_exists($type, self::ACCOUNT_TYPES)) {
            $type = 'customer';
        }

        $rules = [
            'type' => ['required', Rule::in(array_keys(self::ACCOUNT_TYPES))],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'classification' => ['nullable', 'string', 'max:100'],
            'customer_category_id' => ['nullable', 'exists:customer_categories,id'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
        ];

        if ($type === 'customer') {
            $rules['credit_limit'] = ['required', 'numeric', 'min:0'];
        }

        $data = $request->validate($rules);

        $parent = $accounting->parentAccountForType($type);

        DB::transaction(function () use ($accounting, $parent, $type, $data) {
            if ($type === 'customer') {
                $category = CustomerCategory::customerPayload(
                    isset($data['customer_category_id']) ? (int) $data['customer_category_id'] : null
                );
                $customer = Customer::create([
                    'name' => $data['name'],
                    'phone' => $data['phone'] ?? null,
                    'address' => $data['address'] ?? null,
                    'customer_category_id' => $category['customer_category_id'],
                    'classification' => $category['classification'],
                    'credit_limit' => $data['credit_limit'] ?? 0,
                    'payment_terms' => '50% مقدم',
                    'price_list_name' => $category['classification'] ?: 'قياسي',
                    'opening_balance' => 0,
                ]);
                $accounting->ensureCustomerAccount($customer);

                return;
            }

            if ($type === 'supplier') {
                $supplier = Supplier::create([
                    'name' => $data['name'],
                    'phone' => $data['phone'] ?? null,
                    'specialty' => $data['classification'] ?? null,
                    'type' => 'material',
                    'opening_balance' => 0,
                ]);
                $accounting->ensureSupplierAccount($supplier);

                return;
            }

            $accounting->createChildAccount($parent, $data['name'], $type, false);
        });

        return redirect()
            ->route('admin.accounts.index', ['type' => $type])
            ->with('success', 'تمت إضافة الحساب تحت «'.$parent->name.'» بنجاح.');
    }

    public function vouchersIndex(Request $request): VoucherIndex
    {
        $type = $request->query('type', '');
        if (! in_array($type, ['receipt', 'payment', ''], true)) {
            $type = '';
        }

        $entries = JournalEntry::query()
            ->with(['lines.account', 'creator'])
            ->where(function ($q) {
                $q->where('reference', 'like', 'EXPENSE-%')
                    ->orWhere('reference', 'like', 'REVENUE-%')
                    ->orWhere('reference', 'like', 'VCH-%')
                    ->orWhere('description', 'like', '%سند%')
                    ->orWhere('description', 'like', '%قبض%')
                    ->orWhere('description', 'like', '%صرف%')
                    ->orWhere('description', 'like', '%دفع%');
            })
            ->when($type === 'receipt', function ($query) {
                $query->where(function ($q) {
                    $q->where('reference', 'like', 'REVENUE-%')
                        ->orWhere('description', 'like', '%قبض%');
                });
            })
            ->when($type === 'payment', function ($query) {
                $query->where(function ($q) {
                    $q->where('reference', 'like', 'EXPENSE-%')
                        ->orWhere('description', 'like', '%دفع%')
                        ->orWhere('description', 'like', '%صرف%');
                });
            })
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.$request->string('q')->trim().'%';
                $query->where(function ($inner) use ($q) {
                    $inner->where('description', 'like', $q)
                        ->orWhere('reference', 'like', $q)
                        ->orWhere('entry_number', 'like', $q);
                });
            })
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return new VoucherIndex(
            entries: $entries,
            filters: [
                'q' => $request->string('q')->toString(),
                'type' => $type,
            ],
        );
    }

    public function transfersIndex(Request $request): TransferIndex
    {
        $entries = JournalEntry::query()
            ->with(['lines.account', 'creator'])
            ->where(function ($q) {
                $q->where('reference', 'like', 'TRANSFER-%')
                    ->orWhere('description', 'like', '%تحويل%');
            })
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.$request->string('q')->trim().'%';
                $query->where(function ($inner) use ($q) {
                    $inner->where('description', 'like', $q)
                        ->orWhere('reference', 'like', $q)
                        ->orWhere('entry_number', 'like', $q);
                });
            })
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return new TransferIndex(
            entries: $entries,
            filters: ['q' => $request->string('q')->toString()],
        );
    }

    public function createVoucher(Request $request): VoucherCreate
    {
        $mode = $request->query('mode', 'payment'); // payment|receipt
        if (! in_array($mode, ['payment', 'receipt'], true)) {
            $mode = 'payment';
        }

        $cashAccounts = Account::whereIn('category', ['cashbox', 'bank'])->where('is_group', false)->orderBy('code')->get();
        $expenseAccounts = Account::where('category', 'expense')->where('is_group', false)->orderBy('code')->get();
        $revenueAccounts = Account::where('category', 'revenue')->where('is_group', false)->orderBy('code')->get();

        return new VoucherCreate(
            cashAccounts: $cashAccounts,
            expenseAccounts: $expenseAccounts,
            revenueAccounts: $revenueAccounts,
            mode: $mode,
        );
    }

    public function createTransfer(): TransferCreate
    {
        $cashAccounts = Account::whereIn('category', ['cashbox', 'bank'])->where('is_group', false)->orderBy('code')->get();

        return new TransferCreate(cashAccounts: $cashAccounts);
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
        $ref = ! empty($data['reference'])
            ? $data['reference']
            : strtoupper($data['voucher_type']).'-'.time();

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

        if ($data['voucher_type'] === 'transfer') {
            return redirect()
                ->route('admin.transfers.index')
                ->with('success', 'تم ترحيل التحويل بنجاح.');
        }

        $listType = $data['voucher_type'] === 'revenue' ? 'receipt' : 'payment';

        return redirect()
            ->route('admin.vouchers.index', ['type' => $listType])
            ->with('success', 'تم ترحيل السند بنجاح.');
    }

    private function applyAccountType(Builder $query, string $type): void
    {
        match ($type) {
            'customer' => $query->where(function ($q) {
                $q->where('category', 'customer')->orWhere('code', 'like', '1103%');
            }),
            'supplier' => $query->where(function ($q) {
                $q->where('category', 'supplier')->orWhere('code', 'like', '2101%');
            }),
            'cashbox' => $query->where(function ($q) {
                $q->where('category', 'cashbox')->orWhere('code', 'like', '1101%');
            }),
            'bank' => $query->where(function ($q) {
                $q->where('category', 'bank')->orWhere('code', 'like', '1102%');
            }),
            'warehouse' => $query->where(function ($q) {
                $q->where('category', 'warehouse')
                    ->orWhere('code', 'like', '1104%')
                    ->orWhere('name', 'like', '%مخزن%');
            }),
            'employee' => $query->where(function ($q) {
                $q->where('category', 'employee')
                    ->orWhere('code', 'like', '2102%')
                    ->orWhere('name', 'like', '%موظف%')
                    ->orWhere('name', 'like', '%راتب%');
            }),
            'expense' => $query->where(function ($q) {
                $q->where('category', 'expense')->orWhere('type', 'expense');
            }),
            'revenue' => $query->where(function ($q) {
                $q->where('category', 'revenue')->orWhere('type', 'revenue');
            }),
            default => null,
        };
    }

    private function typeFromCategory(string $category): string
    {
        return match ($category) {
            'customer', 'supplier', 'cashbox', 'bank', 'warehouse', 'employee', 'expense', 'revenue' => $category,
            default => 'expense',
        };
    }

    private function categoryLabel(string $type): string
    {
        return match ($type) {
            'customer' => 'عميل',
            'supplier' => 'مورد',
            'cashbox' => 'صندوق',
            'bank' => 'بنك',
            'warehouse' => 'مخزن',
            'employee' => 'موظف',
            'expense' => 'مصروف',
            'revenue' => 'إيراد',
            default => $type,
        };
    }
}
