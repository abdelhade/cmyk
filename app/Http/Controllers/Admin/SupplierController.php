<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\OutsourceJob;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierLedgerEntry;
use App\Services\AccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(): View
    {
        $suppliers = Supplier::with('account')->orderBy('name')->get();
        $purchaseOrders = PurchaseOrder::with('supplier')->latest()->get();
        $outsourceJobs = OutsourceJob::with(['supplier', 'order'])->latest()->get();
        $cashAccounts = Account::whereIn('category', ['cashbox', 'bank'])->where('is_group', false)->orderBy('code')->get();

        return view('admin.suppliers', compact('suppliers', 'purchaseOrders', 'outsourceJobs', 'cashAccounts'));
    }

    public function storeSupplier(Request $request, AccountingService $accounting): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:material,outsource'],
            'phone' => ['nullable', 'string', 'max:50'],
            'specialty' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($data, $accounting) {
            $supplier = Supplier::create($data);
            $accounting->ensureSupplierAccount($supplier);
        });

        return back()->with('success', 'تمت إضافة المورد وفتح حسابه في شجرة الحسابات بنجاح.');
    }

    public function storePurchaseOrder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'total_amount' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string'],
        ]);

        PurchaseOrder::create([
            'supplier_id' => $data['supplier_id'],
            'po_number' => 'PO-'.date('Y').'-'.str_pad((string) ((int) PurchaseOrder::max('id') + 1), 4, '0', STR_PAD_LEFT),
            'status' => 'ordered',
            'total_amount' => $data['total_amount'],
            'notes' => $data['notes'] ?? null,
            'ordered_at' => now(),
        ]);

        return back()->with('success', 'تم إنشاء طلب الشراء (PO) بنجاح.');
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
                $updates['paid_at'] = now();
                $desc = "سداد فاتورة مورد {$purchaseOrder->po_number}";

                SupplierLedgerEntry::create([
                    'supplier_id' => $purchaseOrder->supplier_id,
                    'purchase_order_id' => $purchaseOrder->id,
                    'entry_type' => 'payment',
                    'reference' => 'PAY-'.$purchaseOrder->po_number,
                    'description' => $desc,
                    'debit' => $purchaseOrder->total_amount,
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
                            ['account_id' => $supplierAcc->id, 'debit' => (float) $purchaseOrder->total_amount, 'credit' => 0],
                            ['account_id' => $cashAcc->id, 'debit' => 0, 'credit' => (float) $purchaseOrder->total_amount],
                        ],
                        'PAY-'.$purchaseOrder->po_number
                    );
                }
            }

            $purchaseOrder->update($updates);
        });

        return back()->with('success', 'تم تحديث حالة طلب الشراء إلى: '.$purchaseOrder->fresh()->statusLabel());
    }
}
