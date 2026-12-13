<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderChangeRequest;
use App\Services\OrderWorkflowService;
use App\Support\PortalAccess;
use App\View\Pages\Portal\Lookup;
use App\View\Pages\Portal\OrderShow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class PortalController extends Controller
{
    public function lookup(Request $request): Lookup
    {
        return new Lookup($request);
    }

    public function track(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'order_number' => ['required', 'string', 'max:50'],
            'phone' => ['required', 'string', 'max:50'],
        ], [
            'order_number.required' => 'يرجى إدخال رقم الطلب.',
            'phone.required' => 'يرجى إدخال رقم الهاتف المسجل لدى المطبعة.',
        ]);

        $orderNumber = strtoupper(trim($data['order_number']));
        $order = Order::query()
            ->with('customer')
            ->where('order_number', $orderNumber)
            ->first();

        if (! $order || ! PortalAccess::phonesMatch($order->customer?->phone, $data['phone'])) {
            return back()
                ->withInput($request->only('order_number', 'phone'))
                ->withErrors(['order_number' => 'لا يوجد طلب مطابق لرقم الأمر ورقم الهاتف.']);
        }

        PortalAccess::remember($request, $order);

        return redirect()->route('portal.orders.show', $order);
    }

    public function leave(Request $request): RedirectResponse
    {
        PortalAccess::clear($request);

        return redirect()->route('portal.lookup');
    }

    public function showOrder(Request $request, Order $order): OrderShow|RedirectResponse
    {
        if (! PortalAccess::canAccess($request, $order)) {
            return redirect()
                ->route('portal.lookup')
                ->with('error', 'أدخل رقم الطلب ورقم الهاتف لمتابعة هذا الأمر.');
        }

        $order->load([
            'customer',
            'item',
            'stageLogs.user',
            'changeRequests',
            'outsourceJobs.supplier',
            'portalNotifications' => fn ($query) => $query->latest(),
        ]);

        return new OrderShow(order: $order);
    }

    public function approveProof(Request $request, Order $order, OrderWorkflowService $workflow): RedirectResponse
    {
        $this->assertVerified($request, $order);

        try {
            $updated = $workflow->approveProof($order, null, $request->input('proof_notes'));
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
        $this->assertVerified($request, $order);

        $data = $request->validate([
            'proof_notes' => ['required', 'string', 'min:3'],
        ], [
            'proof_notes.required' => 'يرجى كتابة ملاحظات التعديل المطلوبة.',
        ]);

        try {
            $workflow->requestProofRevision($order, null, $data['proof_notes']);

            return back()->with('success', 'تم إرسال طلب التعديل وإرجاع الطلب لقسم التصميم.');
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function storeChangeRequest(Request $request, Order $order): RedirectResponse
    {
        $this->assertVerified($request, $order);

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
            'requested_by' => null,
            'description' => $data['description'],
            'status' => 'pending',
        ]);

        return back()->with('success', 'تم تسجيل أمر التغيير وسيتم تسعيره ومراجعته من الإدارة.');
    }

    private function assertVerified(Request $request, Order $order): void
    {
        abort_unless(PortalAccess::canAccess($request, $order), 403, 'يلزم التحقق من رقم الطلب والهاتف أولاً.');
    }
}
