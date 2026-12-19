<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\ActivityType;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderChangeRequest;
use App\Models\OrderMaterialIssue;
use App\Models\OrderStageLog;
use App\Models\OutsourceJob;
use App\Models\Supplier;
use App\Models\SupplierLedgerEntry;
use App\Services\AccountingService;
use App\Services\AdminNotificationService;
use App\Services\OrderWorkflowService;
use App\Services\SequenceService;
use App\View\Pages\Admin\Kanban;
use App\View\Pages\Admin\Orders\Create;
use App\View\Pages\Admin\Orders\Index;
use App\View\Pages\Admin\Orders\InvoicePrint;
use App\View\Pages\Admin\Orders\JobTicket;
use App\View\Pages\Admin\Orders\PortalIndex;
use App\View\Pages\Admin\Orders\Show;
use App\View\Pages\Admin\SalesInvoices\Index as SalesInvoicesIndex;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class OrderController extends Controller
{
    public function index(Request $request): Index
    {
        $sortable = ['order_number', 'title', 'stage', 'created_at', 'activity_type'];
        $sort = in_array($request->query('sort'), $sortable, true) ? $request->query('sort') : 'created_at';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        $orders = Order::query()
            ->with(['customer', 'item'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.$request->string('q')->trim().'%';
                $query->where(function ($inner) use ($q) {
                    $inner->where('order_number', 'like', $q)
                        ->orWhere('title', 'like', $q)
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $q));
                });
            })
            ->when($request->filled('stage'), fn ($q) => $q->where('stage', $request->integer('stage')))
            ->when($request->filled('activity_type'), fn ($q) => $q->where('activity_type', $request->string('activity_type')))
            ->orderBy($sort, $dir)
            ->orderBy('id')
            ->paginate(30)
            ->withQueryString();

        return new Index(
            orders: $orders,
            stages: Order::STAGES,
            filters: [
                'q' => $request->string('q')->toString(),
                'stage' => $request->string('stage')->toString(),
                'activity_type' => $request->string('activity_type')->toString(),
                'sort' => $sort,
                'dir' => $dir,
            ],
        );
    }

    public function portalOrders(Request $request, AdminNotificationService $notifications): PortalIndex
    {
        $sortable = ['order_number', 'title', 'stage', 'created_at', 'activity_type'];
        $sort = in_array($request->query('sort'), $sortable, true) ? $request->query('sort') : 'created_at';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        $orders = Order::query()
            ->with(['customer', 'item'])
            ->whereNull('created_by')
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.$request->string('q')->trim().'%';
                $query->where(function ($inner) use ($q) {
                    $inner->where('order_number', 'like', $q)
                        ->orWhere('title', 'like', $q)
                        ->orWhereHas('customer', function ($c) use ($q) {
                            $c->where('name', 'like', $q)->orWhere('phone', 'like', $q);
                        });
                });
            })
            ->when($request->filled('stage'), fn ($q) => $q->where('stage', $request->integer('stage')))
            ->when($request->filled('activity_type'), fn ($q) => $q->where('activity_type', $request->string('activity_type')))
            ->orderBy($sort, $dir)
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        $newOrdersCount = Order::query()
            ->whereNull('created_by')
            ->where('stage', 1)
            ->count();

        $unreadNotificationsCount = $notifications->unreadCountForUser(Auth::user());

        return new PortalIndex(
            orders: $orders,
            stages: Order::STAGES,
            filters: [
                'q' => $request->string('q')->toString(),
                'stage' => $request->string('stage')->toString(),
                'activity_type' => $request->string('activity_type')->toString(),
                'sort' => $sort,
                'dir' => $dir,
            ],
            newOrdersCount: $newOrdersCount,
            unreadNotificationsCount: $unreadNotificationsCount,
        );
    }

    public function salesInvoices(Request $request): SalesInvoicesIndex
    {
        $orders = Order::query()
            ->with('customer')
            ->where('stage', 9)
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.$request->string('q')->trim().'%';
                $query->where(function ($inner) use ($q) {
                    $inner->where('order_number', 'like', $q)
                        ->orWhere('title', 'like', $q)
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $q));
                });
            })
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return new SalesInvoicesIndex(
            orders: $orders,
            filters: ['q' => $request->string('q')->toString()],
        );
    }

    public function kanban(OrderWorkflowService $workflow): Kanban
    {
        $relations = ['customer', 'item', 'outsourceJobs.supplier', 'changeRequests'];

        $activeOrders = Order::with($relations)
            ->where('stage', '<', 9)
            ->latest()
            ->get();

        $recentCompleted = Order::with($relations)
            ->where('stage', 9)
            ->latest()
            ->limit(25)
            ->get();

        $orders = $activeOrders->concat($recentCompleted);

        $gateCandidates = $orders->filter(
            fn (Order $o) => (int) $o->stage === 4 && $o->proof_status === 'approved' && ! $o->credit_exception
        );
        $customerBalances = Customer::balancesForIds($gateCandidates->pluck('customer_id')->all());

        $blockedReasons = [];
        foreach ($gateCandidates as $order) {
            $gate = $workflow->canEnterProduction($order, $customerBalances[$order->customer_id] ?? 0.0);
            if (! $gate['allowed']) {
                $blockedReasons[$order->id] = $gate['reason'];
            }
        }

        $ordersByStage = $orders->groupBy('stage');

        return new Kanban(
            stages: Order::STAGES,
            ordersByStage: $ordersByStage,
            blockedReasons: $blockedReasons,
        );
    }

    public function create(): Create
    {
        $customers = Customer::orderBy('name')->get();
        $items = Item::where('is_active', true)->orderBy('activity_type')->get();

        return new Create(
            customers: $customers,
            items: $items,
            activities: ActivityType::orderSlugMap(),
        );
    }

    public function store(Request $request, OrderWorkflowService $workflow): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'item_id' => ['nullable', 'exists:items,id'],
            'title' => ['required', 'string', 'max:255'],
            'activity_type' => ['required', Rule::in(ActivityType::allowedOrderSlugs())],
            'quantity' => ['required', 'integer', 'min:1'],
            'width_m' => ['nullable', 'numeric', 'min:0.01'],
            'height_m' => ['nullable', 'numeric', 'min:0.01'],
            'estimated_price' => ['nullable', 'numeric', 'min:0'],
            'required_down_payment' => ['nullable', 'numeric', 'min:0'],
            'material' => ['nullable', 'string', 'max:255'],
            'weight' => ['nullable', 'string', 'max:100'],
            'colors_or_lighting' => ['nullable', 'string', 'max:255'],
            'finishing' => ['nullable', 'string', 'max:255'],
            'specs_summary' => ['nullable', 'string', 'max:500'],
            'delivery_address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'design_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf,ai,eps,svg,psd,zip', 'max:102400'],
        ]);

        $customer = Customer::findOrFail($validated['customer_id']);
        $order = $workflow->createOrder($customer, Auth::user(), $validated, $request->file('design_file'), 2);

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', "تم إنشاء الأوردر {$order->order_number} بنجاح.");
    }

    public function show(Order $order, OrderWorkflowService $workflow, AdminNotificationService $notifications): Show
    {
        if (Auth::user()) {
            $notifications->markOrderReadForUser(Auth::user(), $order->id);
        }

        $order->load([
            'customer',
            'item',
            'stageLogs.user',
            'changeRequests.requester',
            'outsourceJobs.supplier',
            'materialIssues.item',
            'materialIssues.user',
        ]);
        $gate = $workflow->canEnterProduction($order);
        $outsourceSuppliers = Supplier::where('type', 'outsource')->orderBy('name')->get();
        $cashAccounts = Account::whereIn('category', ['cashbox', 'bank'])->where('is_group', false)->orderBy('code')->get();
        $stockItems = Item::query()->where('is_active', true)->orderBy('name')->get();
        $customerBalance = $order->customer->currentBalance();

        return new Show(
            order: $order,
            gate: $gate,
            outsourceSuppliers: $outsourceSuppliers,
            cashAccounts: $cashAccounts,
            customerBalance: $customerBalance,
            stockItems: $stockItems,
        );
    }

    public function jobTicket(Order $order): JobTicket
    {
        $order->load(['customer', 'item', 'outsourceJobs.supplier', 'materialIssues.item']);

        return new JobTicket(order: $order);
    }

    public function invoicePrint(Order $order): InvoicePrint
    {
        abort_if($order->invoiced_at === null, 404, 'لم يتم إصدار فاتورة مبيعات لهذا الطلب بعد.');

        $order->load(['customer', 'item', 'changeRequests']);

        return new InvoicePrint(order: $order);
    }

    public function updatePricing(Request $request, Order $order): RedirectResponse
    {
        if ($order->invoiced_at !== null) {
            return back()->with('error', 'لا يمكن تعديل التسعير بعد إصدار الفاتورة.');
        }

        $data = $request->validate([
            'final_price' => ['required', 'numeric', 'min:0'],
            'required_down_payment' => ['required', 'numeric', 'min:0'],
            'wastage_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'delivery_address' => ['nullable', 'string', 'max:255'],
        ]);

        if ($order->specs_locked && round((float) $data['final_price'], 2) !== round((float) $order->final_price, 2)) {
            return back()->with('error', 'السعر الأساسي مقفول بعد دخول التشغيل؛ استخدم أوامر التغيير لأي تكلفة إضافية.');
        }

        $order->update([
            'final_price' => $data['final_price'],
            'required_down_payment' => $data['required_down_payment'],
            'wastage_percent' => $data['wastage_percent'] ?? $order->wastage_percent,
            'delivery_address' => $data['delivery_address'] ?? $order->delivery_address,
        ]);

        return back()->with('success', 'تم تحديث التسعير وشروط الدفعة المقدمة.');
    }

    public function uploadProof(Request $request, Order $order, OrderWorkflowService $workflow): RedirectResponse
    {
        $request->validate([
            'proof_file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:51200'],
            'proof_notes' => ['nullable', 'string'],
        ], [
            'proof_file.required' => 'يرجى اختيار ملف البروفة (صورة أو PDF).',
        ]);

        $file = $request->file('proof_file');
        $path = $file->store('proofs', 'public');

        $order->update([
            'proof_file_path' => $path,
            'proof_file_name' => $file->getClientOriginalName(),
            'proof_notes' => $request->input('proof_notes'),
            'proof_status' => 'pending',
        ]);

        if ((int) $order->stage === 3) {
            $workflow->transition($order->fresh(), 4, Auth::user(), 'تم رفع البروفة الرقمية وإرسالها للعميل للاعتماد');
        }

        return back()->with('success', 'تم رفع البروفة وإرسال إشعار للعميل للاعتماد.');
    }

    public function transitionStage(Request $request, Order $order, OrderWorkflowService $workflow): RedirectResponse
    {
        $data = $request->validate([
            'target_stage' => ['required', 'integer', 'min:1', 'max:9'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            $workflow->transition($order, (int) $data['target_stage'], Auth::user(), $data['notes'] ?? null);

            return back()->with('success', 'تم نقل الأوردر إلى المرحلة '.Order::STAGES[(int) $data['target_stage']]['name'].'.');
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function grantCreditException(Order $order): RedirectResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403, 'منح الاستثناء الائتماني مقتصر على مدير الإدارة.');

        $order->update([
            'credit_exception' => true,
            'credit_exception_by' => Auth::id(),
        ]);

        OrderStageLog::create([
            'order_id' => $order->id,
            'user_id' => Auth::id(),
            'from_stage' => $order->stage,
            'to_stage' => $order->stage,
            'action' => 'credit_exception_granted',
            'notes' => 'تم منح استثناء إداري لتجاوز البوابة المالية',
        ]);

        $message = $order->proof_status === 'approved'
            ? 'تم منح الاستثناء الإداري؛ يمكنك الآن نقل الأوردر لمرحلة التشغيل (5).'
            : 'تم منح الاستثناء المالي؛ يرجى اعتماد البروفة أولاً لنقل الأوردر لمرحلة التشغيل (5).';

        return back()->with('success', $message);
    }

    public function recordPayment(Request $request, Order $order, AccountingService $accounting, SequenceService $sequences): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'cash_account_id' => ['nullable', 'exists:accounts,id'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $reference = ! empty($data['reference']) ? $data['reference'] : $sequences->nextReference('RCV');
        $description = ! empty($data['notes']) ? $data['notes'] : "دفعة مقدمة / تحصيل لأمر شغل {$order->order_number}";

        try {
            DB::transaction(function () use ($order, $data, $accounting, $reference, $description) {
                $cashAccount = ! empty($data['cash_account_id'])
                    ? Account::find($data['cash_account_id'])
                    : $accounting->defaultCashAccount();
                $customerAcc = $accounting->ensureCustomerAccount($order->customer);

                if (! $cashAccount || ! $customerAcc) {
                    throw new InvalidArgumentException('تعذر إتمام القيد المحاسبي: تأكد من وجود حساب الصندوق/البنك وحساب العميل.');
                }

                $order->increment('down_payment_paid', (float) $data['amount']);

                CustomerLedgerEntry::create([
                    'customer_id' => $order->customer_id,
                    'order_id' => $order->id,
                    'entry_type' => 'receipt',
                    'reference' => $reference,
                    'description' => $description,
                    'debit' => 0,
                    'credit' => (float) $data['amount'],
                    'entry_date' => now()->toDateString(),
                ]);

                $accounting->createJournalEntry(
                    $description,
                    [
                        ['account_id' => $cashAccount->id, 'debit' => (float) $data['amount'], 'credit' => 0],
                        ['account_id' => $customerAcc->id, 'debit' => 0, 'credit' => (float) $data['amount']],
                    ],
                    $reference,
                    $order->id
                );
            });
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'تم تسجيل الدفعة المالية وترحيلها لكشف حساب العميل وشجرة الحسابات.');
    }

    public function storeOutsource(Request $request, Order $order, AccountingService $accounting): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'task_name' => ['required', 'string', 'max:255'],
            'cost' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($order, $data, $accounting) {
            OutsourceJob::create([
                'order_id' => $order->id,
                'supplier_id' => $data['supplier_id'],
                'task_name' => $data['task_name'],
                'cost' => $data['cost'],
                'status' => 'in_progress',
                'notes' => $data['notes'] ?? null,
            ]);

            $desc = "تشغيل خارجي ({$data['task_name']}) لأمر شغل {$order->order_number}";

            SupplierLedgerEntry::create([
                'supplier_id' => $data['supplier_id'],
                'order_id' => $order->id,
                'entry_type' => 'outsource',
                'reference' => $order->order_number,
                'description' => $desc,
                'debit' => 0,
                'credit' => $data['cost'],
                'entry_date' => now()->toDateString(),
            ]);

            $supplier = Supplier::find($data['supplier_id']);
            $supplierAcc = $supplier ? $accounting->ensureSupplierAccount($supplier) : null;
            $outsourceExpenseAcc = $accounting->expenseAccountByCode('5102');

            if ($supplierAcc && $outsourceExpenseAcc && (float) $data['cost'] > 0) {
                $accounting->createJournalEntry(
                    $desc,
                    [
                        ['account_id' => $outsourceExpenseAcc->id, 'debit' => (float) $data['cost'], 'credit' => 0],
                        ['account_id' => $supplierAcc->id, 'debit' => 0, 'credit' => (float) $data['cost']],
                    ],
                    $order->order_number,
                    $order->id
                );
            }
        });

        return back()->with('success', 'تم إسناد التشغيل الخارجي وربط التكلفة بأمر الشغل وحساب المورد وشجرة الحسابات.');
    }

    public function storeMaterialIssue(Request $request, Order $order): RedirectResponse
    {
        if ($order->invoiced_at !== null) {
            return back()->with('error', 'لا يمكن صرف خامات لأمر شغل بعد إصدار الفاتورة.');
        }

        $data = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $qty = round((float) $data['quantity'], 3);

        try {
            DB::transaction(function () use ($order, $data, $qty) {
                $item = Item::query()->whereKey($data['item_id'])->lockForUpdate()->firstOrFail();

                $affected = Item::query()
                    ->whereKey($item->id)
                    ->where('stock_qty', '>=', $qty)
                    ->decrement('stock_qty', $qty);

                if ($affected === 0) {
                    $available = number_format((float) $item->stock_qty, 3);
                    throw new InvalidArgumentException("الرصيد المتاح من «{$item->name}» ({$available}) غير كافٍ لصرف {$qty}.");
                }

                $unitCost = isset($data['unit_cost']) && $data['unit_cost'] !== ''
                    ? round((float) $data['unit_cost'], 2)
                    : round((float) $item->base_price, 2);
                $totalCost = round($qty * $unitCost, 2);

                OrderMaterialIssue::create([
                    'order_id' => $order->id,
                    'item_id' => $item->id,
                    'user_id' => Auth::id(),
                    'quantity' => $qty,
                    'unit_cost' => $unitCost,
                    'total_cost' => $totalCost,
                    'notes' => $data['notes'] ?? null,
                ]);

                OrderStageLog::create([
                    'order_id' => $order->id,
                    'user_id' => Auth::id(),
                    'from_stage' => $order->stage,
                    'to_stage' => $order->stage,
                    'action' => 'material_issued',
                    'notes' => "صرف {$qty} من {$item->name} (تكلفة ".number_format($totalCost, 2).' ج.م)',
                ]);
            });
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'تم صرف الخامة وخصمها من المخزون وربط تكلفتها بأمر الشغل.');
    }

    public function handleChangeRequest(Request $request, Order $order, OrderChangeRequest $changeRequest): RedirectResponse
    {
        abort_unless($changeRequest->order_id === $order->id, 404);

        if ($order->invoiced_at !== null) {
            return back()->with('error', 'لا يمكن تعديل أوامر التغيير بعد إصدار الفاتورة.');
        }

        if ($changeRequest->status !== 'pending') {
            return back()->with('error', 'تمت معالجة أمر التغيير مسبقاً.');
        }

        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'extra_cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        $changeRequest->update([
            'status' => $data['status'],
            'extra_cost' => $data['status'] === 'approved' ? (float) ($data['extra_cost'] ?? 0) : 0,
        ]);

        return back()->with('success', 'تم تحديث حالة أمر التغيير (Change Request).');
    }
}
