<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Item;
use App\Models\OutsourceJob;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\Supplier;
use App\Models\SupplierLedgerEntry;
use App\Services\AccountingService;
use App\Services\SequenceService;
use App\View\Pages\Admin\PurchaseInvoices\Create as PurchaseInvoiceCreate;
use App\View\Pages\Admin\PurchaseInvoices\Index as PurchaseInvoicesIndex;
use App\View\Pages\Admin\PurchaseOrders\Create as PurchaseOrderCreate;
use App\View\Pages\Admin\PurchaseOrders\Index as PurchaseOrdersIndex;
use App\View\Pages\Admin\Suppliers\Create;
use App\View\Pages\Admin\Suppliers\Edit;
use App\View\Pages\Admin\Suppliers\Index;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplierController extends Controller
{
    private const SORTABLE = ['name', 'type', 'phone', 'specialty', 'created_at'];

    public function index(Request $request): Index
    {
        $sort = in_array($request->query('sort'), self::SORTABLE, true) ? $request->query('sort') : 'name';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        $suppliers = Supplier::query()
            ->with('account')
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.$request->string('q')->trim().'%';
                $query->where(function ($inner) use ($q) {
                    $inner->where('name', 'like', $q)
                        ->orWhere('phone', 'like', $q)
                        ->orWhere('specialty', 'like', $q);
                });
            })
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->orderBy($sort, $dir)
            ->orderBy('id')
            ->paginate(30)
            ->withQueryString();

        return new Index(
            suppliers: $suppliers,
            filters: [
                'q' => $request->string('q')->toString(),
                'type' => $request->string('type')->toString(),
                'sort' => $sort,
                'dir' => $dir,
            ],
        );
    }

    public function create(): Create
    {
        return new Create;
    }

    public function storeSupplier(Request $request, AccountingService $accounting): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data, $accounting) {
            $supplier = Supplier::create($data);
            $accounting->ensureSupplierAccount($supplier);
        });

        return redirect()
            ->route('admin.suppliers.index')
            ->with('success', 'تمت إضافة المورد وفتح حسابه في شجرة الحسابات بنجاح.');
    }

    public function edit(Supplier $supplier): Edit
    {
        $supplier->load('account');

        return new Edit(supplier: $supplier);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $data = $this->validated($request);
        $supplier->update($data);

        return redirect()
            ->route('admin.suppliers.index')
            ->with('success', 'تم تحديث بيانات المورد.');
    }

    public function purchaseInvoices(Request $request): PurchaseInvoicesIndex
    {
        $purchaseOrders = PurchaseOrder::query()
            ->with('supplier')
            ->whereIn('status', ['invoiced', 'paid'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.$request->string('q')->trim().'%';
                $query->where(function ($inner) use ($q) {
                    $inner->where('po_number', 'like', $q)
                        ->orWhere('notes', 'like', $q)
                        ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', $q));
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest('invoiced_at')
            ->paginate(30)
            ->withQueryString();

        return new PurchaseInvoicesIndex(
            purchaseOrders: $purchaseOrders,
            filters: [
                'q' => $request->string('q')->toString(),
                'status' => $request->string('status')->toString(),
            ],
        );
    }

    public function createPurchaseInvoice(): PurchaseInvoiceCreate
    {
        return new PurchaseInvoiceCreate(
            suppliers: Supplier::orderBy('name')->get(),
            items: Item::query()->where('is_active', true)->orderBy('name')->get(),
            cashAccounts: Account::whereIn('category', ['cashbox', 'bank'])->where('is_group', false)->orderBy('code')->get(),
        );
    }

    public function storePurchaseInvoice(Request $request, AccountingService $accounting): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'invoiced_at' => ['required', 'date'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'cash_account_id' => ['nullable', 'exists:accounts,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => ['required', 'exists:items,id'],
            'lines.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
        ], [
            'lines.required' => 'أضف صنفاً واحداً على الأقل.',
            'lines.*.item_id.required' => 'اختر الصنف.',
        ]);

        $itemIds = collect($data['lines'])->pluck('item_id')->unique()->all();
        $itemsById = Item::whereIn('id', $itemIds)->get()->keyBy('id');

        $lines = [];
        $total = 0.0;
        foreach (array_values($data['lines']) as $i => $line) {
            $item = $itemsById->get((int) $line['item_id']);
            if (! $item) {
                return back()->withInput()->with('error', 'صنف غير موجود في أحد البنود.');
            }

            $qty = round((float) $line['quantity'], 3);
            $price = round((float) $line['unit_price'], 2);
            $lineTotal = round($qty * $price, 2);
            $total += $lineTotal;

            $lines[] = [
                'item_id' => $item->id,
                'item_name' => $item->name,
                'quantity' => $qty,
                'unit_price' => $price,
                'line_total' => $lineTotal,
                'sort_order' => $i,
            ];
        }

        if ($total <= 0) {
            return back()->withInput()->with('error', 'إجمالي الفاتورة يجب أن يكون أكبر من صفر.');
        }

        $paid = round((float) $data['paid_amount'], 2);
        if ($paid > $total) {
            return back()->withInput()->with('error', 'المدفوع لا يمكن أن يتجاوز إجمالي الفاتورة.');
        }

        $status = $paid + 0.009 >= $total ? 'paid' : 'invoiced';
        $invoiceDate = $data['invoiced_at'];

        DB::transaction(function () use ($accounting, $data, $lines, $total, $paid, $status, $invoiceDate) {
            $po = PurchaseOrder::create([
                'supplier_id' => $data['supplier_id'],
                'po_number' => app(SequenceService::class)->nextPurchaseOrderNumber('PI', substr($invoiceDate, 0, 4)),
                'status' => $status,
                'total_amount' => $total,
                'paid_amount' => $paid,
                'notes' => $data['notes'] ?? null,
                'ordered_at' => $invoiceDate,
                'received_at' => $invoiceDate,
                'invoiced_at' => $invoiceDate,
                'paid_at' => $status === 'paid' ? $invoiceDate : null,
            ]);

            foreach ($lines as $line) {
                PurchaseOrderLine::create([
                    'purchase_order_id' => $po->id,
                    ...$line,
                ]);

                Item::whereKey($line['item_id'])->increment('stock_qty', $line['quantity']);
            }

            $supplier = $po->supplier;
            $supplierAcc = $accounting->ensureSupplierAccount($supplier);
            $descInvoice = "فاتورة شراء {$po->po_number}";

            SupplierLedgerEntry::create([
                'supplier_id' => $po->supplier_id,
                'purchase_order_id' => $po->id,
                'entry_type' => 'invoice',
                'reference' => $po->po_number,
                'description' => $descInvoice,
                'debit' => 0,
                'credit' => $total,
                'entry_date' => $invoiceDate,
            ]);

            $materialsExpenseAcc = $accounting->expenseAccountByCode('5101');
            if ($supplierAcc && $materialsExpenseAcc) {
                $accounting->createJournalEntry(
                    $descInvoice,
                    [
                        ['account_id' => $materialsExpenseAcc->id, 'debit' => $total, 'credit' => 0],
                        ['account_id' => $supplierAcc->id, 'debit' => 0, 'credit' => $total],
                    ],
                    $po->po_number,
                    null,
                    $invoiceDate
                );
            }

            if ($paid > 0) {
                $descPay = "سداد فاتورة شراء {$po->po_number}";

                SupplierLedgerEntry::create([
                    'supplier_id' => $po->supplier_id,
                    'purchase_order_id' => $po->id,
                    'entry_type' => 'payment',
                    'reference' => 'PAY-'.$po->po_number,
                    'description' => $descPay,
                    'debit' => $paid,
                    'credit' => 0,
                    'entry_date' => $invoiceDate,
                ]);

                $cashAcc = ! empty($data['cash_account_id'])
                    ? Account::find($data['cash_account_id'])
                    : $accounting->defaultCashAccount();

                if ($supplierAcc && $cashAcc) {
                    $accounting->createJournalEntry(
                        $descPay,
                        [
                            ['account_id' => $supplierAcc->id, 'debit' => $paid, 'credit' => 0],
                            ['account_id' => $cashAcc->id, 'debit' => 0, 'credit' => $paid],
                        ],
                        'PAY-'.$po->po_number,
                        null,
                        $invoiceDate
                    );
                }
            }
        });

        return redirect()
            ->route('admin.purchase-invoices.index')
            ->with('success', 'تم حفظ فاتورة الشراء وتحديث المخزون.');
    }

    public function indexPurchaseOrders(Request $request): PurchaseOrdersIndex
    {
        $sortable = ['po_number', 'total_amount', 'status', 'ordered_at', 'created_at'];
        $sort = in_array($request->query('sort'), $sortable, true) ? $request->query('sort') : 'ordered_at';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        $purchaseOrders = PurchaseOrder::query()
            ->with('supplier')
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.$request->string('q')->trim().'%';
                $query->where(function ($inner) use ($q) {
                    $inner->where('po_number', 'like', $q)
                        ->orWhere('notes', 'like', $q)
                        ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', $q));
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('supplier_id'), fn ($q) => $q->where('supplier_id', $request->integer('supplier_id')))
            ->orderBy($sort, $dir)
            ->orderBy('id')
            ->paginate(30)
            ->withQueryString();

        $suppliers = Supplier::orderBy('name')->get();
        $cashAccounts = Account::whereIn('category', ['cashbox', 'bank'])->where('is_group', false)->orderBy('code')->get();
        $outsourceJobs = OutsourceJob::with(['supplier', 'order'])->latest()->limit(20)->get();

        return new PurchaseOrdersIndex(
            purchaseOrders: $purchaseOrders,
            suppliers: $suppliers,
            cashAccounts: $cashAccounts,
            outsourceJobs: $outsourceJobs,
            filters: [
                'q' => $request->string('q')->toString(),
                'status' => $request->string('status')->toString(),
                'supplier_id' => $request->string('supplier_id')->toString(),
                'sort' => $sort,
                'dir' => $dir,
            ],
        );
    }

    public function createPurchaseOrder(): PurchaseOrderCreate
    {
        $suppliers = Supplier::orderBy('name')->get();

        return new PurchaseOrderCreate(suppliers: $suppliers);
    }

    public function storePurchaseOrder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'ordered_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_name' => ['required', 'string', 'max:255'],
            'lines.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
        ], [
            'lines.required' => 'أضف صنفاً واحداً على الأقل.',
            'lines.*.item_name.required' => 'اسم الصنف مطلوب.',
        ]);

        $lines = [];
        $total = 0.0;
        foreach (array_values($data['lines']) as $i => $line) {
            $qty = round((float) $line['quantity'], 3);
            $price = round((float) $line['unit_price'], 2);
            $lineTotal = round($qty * $price, 2);
            $total += $lineTotal;
            $lines[] = [
                'item_name' => $line['item_name'],
                'quantity' => $qty,
                'unit_price' => $price,
                'line_total' => $lineTotal,
                'sort_order' => $i,
            ];
        }

        if ($total <= 0) {
            return back()
                ->withInput()
                ->with('error', 'إجمالي أمر الشراء يجب أن يكون أكبر من صفر.');
        }

        DB::transaction(function () use ($data, $lines, $total) {
            $po = PurchaseOrder::create([
                'supplier_id' => $data['supplier_id'],
                'po_number' => app(SequenceService::class)->nextPurchaseOrderNumber('PO', substr((string) $data['ordered_at'], 0, 4)),
                'status' => 'ordered',
                'total_amount' => $total,
                'notes' => $data['notes'] ?? null,
                'ordered_at' => $data['ordered_at'],
            ]);

            foreach ($lines as $line) {
                PurchaseOrderLine::create([
                    'purchase_order_id' => $po->id,
                    ...$line,
                ]);
            }
        });

        return redirect()
            ->route('admin.po.index')
            ->with('success', 'تم إنشاء أمر الشراء بنجاح.');
    }

    public function advancePurchaseOrder(Request $request, PurchaseOrder $purchaseOrder, AccountingService $accounting): RedirectResponse
    {
        $next = match ($purchaseOrder->status) {
            'ordered' => 'received',
            'received' => 'invoiced',
            'invoiced' => 'paid',
            default => null,
        };

        if (! $next) {
            return back()->with('error', 'تم سداد طلب الشراء بالكامل مسبقاً.');
        }

        $cashAccountId = $request->input('cash_account_id');

        DB::transaction(function () use ($purchaseOrder, $next, $accounting, $cashAccountId) {
            $updates = ['status' => $next];
            $supplierAcc = $accounting->ensureSupplierAccount($purchaseOrder->supplier);

            if ($next === 'received') {
                $updates['received_at'] = now();
            } elseif ($next === 'invoiced') {
                $updates['invoiced_at'] = now();
                $desc = "فاتورة مورد عن {$purchaseOrder->po_number}";

                SupplierLedgerEntry::create([
                    'supplier_id' => $purchaseOrder->supplier_id,
                    'purchase_order_id' => $purchaseOrder->id,
                    'entry_type' => 'invoice',
                    'reference' => $purchaseOrder->po_number,
                    'description' => $desc,
                    'debit' => 0,
                    'credit' => $purchaseOrder->total_amount,
                    'entry_date' => now()->toDateString(),
                ]);

                $materialsExpenseAcc = $accounting->expenseAccountByCode('5101');
                if ($supplierAcc && $materialsExpenseAcc) {
                    $accounting->createJournalEntry(
                        $desc,
                        [
                            ['account_id' => $materialsExpenseAcc->id, 'debit' => (float) $purchaseOrder->total_amount, 'credit' => 0],
                            ['account_id' => $supplierAcc->id, 'debit' => 0, 'credit' => (float) $purchaseOrder->total_amount],
                        ],
                        $purchaseOrder->po_number
                    );
                }
            } elseif ($next === 'paid') {
                $payAmount = round((float) $purchaseOrder->total_amount - (float) $purchaseOrder->paid_amount, 2);
                if ($payAmount <= 0) {
                    $payAmount = round((float) $purchaseOrder->total_amount, 2);
                }

                $updates['paid_at'] = now();
                $updates['paid_amount'] = $purchaseOrder->total_amount;
                $desc = "سداد فاتورة مورد {$purchaseOrder->po_number}";

                SupplierLedgerEntry::create([
                    'supplier_id' => $purchaseOrder->supplier_id,
                    'purchase_order_id' => $purchaseOrder->id,
                    'entry_type' => 'payment',
                    'reference' => 'PAY-'.$purchaseOrder->po_number,
                    'description' => $desc,
                    'debit' => $payAmount,
                    'credit' => 0,
                    'entry_date' => now()->toDateString(),
                ]);

                $cashAcc = $cashAccountId
                    ? Account::find($cashAccountId)
                    : $accounting->defaultCashAccount();
                if ($supplierAcc && $cashAcc) {
                    $accounting->createJournalEntry(
                        $desc,
                        [
                            ['account_id' => $supplierAcc->id, 'debit' => $payAmount, 'credit' => 0],
                            ['account_id' => $cashAcc->id, 'debit' => 0, 'credit' => $payAmount],
                        ],
                        'PAY-'.$purchaseOrder->po_number
                    );
                }
            }

            $purchaseOrder->update($updates);
        });

        return back()->with('success', 'تم تحديث حالة طلب الشراء إلى: '.$purchaseOrder->fresh()->statusLabel());
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:material,outsource'],
            'phone' => ['nullable', 'string', 'max:50'],
            'specialty' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
