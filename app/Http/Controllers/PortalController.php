<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderChangeRequest;
use App\Services\OrderWorkflowService;
use App\View\Pages\Portal\Dashboard;
use App\View\Pages\Portal\OrderCreate;
use App\View\Pages\Portal\OrderShow;
use App\View\Pages\Shared\StatementPrint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class PortalController extends Controller
{
    protected function currentCustomer(): Customer
    {
        $customer = Auth::user()->customer;
        abort_unless($customer !== null, 403, 'لا يوجد ملف عميل مرتبط بهذا الحساب.');

        return $customer;
    }

    public function dashboard(): Dashboard
    {
        $customer = $this->currentCustomer();
        $balance = $customer->currentBalance();
        $availableCredit = $customer->availableCredit();
        $orders = $customer->orders()->with('item')->get();
        $ledgerEntries = $customer->ledgerEntries()->get();
        $notifications = Auth::user()->portalNotifications()->limit(10)->get();

        return new Dashboard(
            customer: $customer,
            balance: $balance,
            availableCredit: $availableCredit,
            orders: $orders,
            ledgerEntries: $ledgerEntries,
            notifications: $notifications,
        );
    }

    public function statementPrint(): StatementPrint
    {
        $customer = $this->currentCustomer();
        $balance = $customer->currentBalance();
        $ledgerEntries = $customer->ledgerEntries()->get();

        return new StatementPrint(
            customer: $customer,
            balance: $balance,
            ledgerEntries: $ledgerEntries,
        );
    }

    public function createOrder(): OrderCreate
    {
        $customer = $this->currentCustomer();
        $items = Item::with('group')->where('is_active', true)->orderBy('activity_type')->get();

        return new OrderCreate(customer: $customer, items: $items);
    }

    public function storeOrder(Request $request, OrderWorkflowService $workflow): RedirectResponse
    {
        $customer = $this->currentCustomer();

        $validated = $request->validate([
            'item_id' => ['nullable', 'exists:items,id'],
            'title' => ['required', 'string', 'max:255'],
            'activity_type' => ['required', 'in:offset,screen,signage,digital'],
            'quantity' => ['required', 'integer', 'min:1'],
            'width_m' => ['nullable', 'numeric', 'min:0.01'],
            'height_m' => ['nullable', 'numeric', 'min:0.01'],
            'material' => ['nullable', 'string', 'max:255'],
            'weight' => ['nullable', 'string', 'max:100'],
            'colors_or_lighting' => ['nullable', 'string', 'max:255'],
            'finishing' => ['nullable', 'string', 'max:255'],
            'delivery_address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'design_file' => ['nullable', 'file', 'max:524288'],
        ]);

        $order = $workflow->createOrder(
            $customer,
            Auth::user(),
            $validated,
            $request->file('design_file'),
            1
        );

        return redirect()
            ->route('portal.orders.show', $order)
            ->with('success', "تم تسجيل طلبك رقم {$order->order_number} بنجاح.");
    }

    public function showOrder(Order $order): OrderShow
    {
        $customer = $this->currentCustomer();
        abort_unless($order->customer_id === $customer->id, 403);

        $order->load(['item', 'stageLogs.user', 'changeRequests', 'outsourceJobs.supplier']);

        return new OrderShow(customer: $customer, order: $order);
    }

    public function approveProof(Request $request, Order $order, OrderWorkflowService $workflow): RedirectResponse
    {
        $customer = $this->currentCustomer();
        abort_unless($order->customer_id === $customer->id, 403);

        try {
            $updated = $workflow->approveProof($order, Auth::user(), $request->input('proof_notes'));
            $msg = $updated->stage === 5
                ? 'تم اعتماد البروفة وانتقل الطلب مباشرة إلى مرحلة التشغيل مع قفل المواصفات.'
                : 'تم تسجيل اعتمادك للبروفة، والطلب بانتظار المراجعة المالية من الإدارة قبل بدء التشغيل.';

            return back()->with('success', $msg);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function requestRevision(Request $request, Order $order, OrderWorkflowService $workflow): RedirectResponse
    {
        $customer = $this->currentCustomer();
        abort_unless($order->customer_id === $customer->id, 403);

        $data = $request->validate([
            'proof_notes' => ['required', 'string', 'min:3'],
        ], [
            'proof_notes.required' => 'يرجى كتابة ملاحظات التعديل المطلوبة.',
        ]);

        try {
            $workflow->requestProofRevision($order, Auth::user(), $data['proof_notes']);

            return back()->with('success', 'تم إرسال طلب التعديل وإرجاع الطلب لقسم التصميم.');
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function storeChangeRequest(Request $request, Order $order): RedirectResponse
    {
        $customer = $this->currentCustomer();
        abort_unless($order->customer_id === $customer->id, 403);

        if (! $order->specs_locked) {
            return back()->with('error', 'المواصفات لم تُقفل بعد، يمكنك طلب التعديل عبر البروفة.');
        }

        $data = $request->validate([
            'description' => ['required', 'string', 'min:5'],
        ], [
            'description.required' => 'يرجى وصف التعديل المطلوب في أمر التغيير.',
        ]);

        OrderChangeRequest::create([
            'order_id' => $order->id,
            'requested_by' => Auth::id(),
            'description' => $data['description'],
            'status' => 'pending',
        ]);

        return back()->with('success', 'تم تسجيل أمر التغيير (Change Request) وسيتم تسعيره ومراجعته من الإدارة.');
    }

    public function markNotificationsRead(): RedirectResponse
    {
        Auth::user()->portalNotifications()->where('is_read', false)->update(['is_read' => true]);

        return back();
    }
}
