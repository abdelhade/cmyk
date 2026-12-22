<?php

namespace App\Http\Controllers;

use App\Models\ActivityType;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderChangeRequest;
use App\Models\OrderClientFile;
use App\Services\AccountingService;
use App\Services\AdminNotificationService;
use App\Services\OrderWorkflowService;
use App\Support\PortalAccess;
use App\View\Pages\Portal\Account;
use App\View\Pages\Portal\Lookup;
use App\View\Pages\Portal\OrderShow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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
                ->withInput($request->only('order_number', 'phone', 'form_mode'))
                ->withErrors(['order_number' => 'لا يوجد طلب مطابق لرقم الأمر ورقم الهاتف.']);
        }

        PortalAccess::remember($request, $order);

        return redirect()->route('portal.orders.show', $order);
    }

    public function storeOrder(
        Request $request,
        OrderWorkflowService $workflow,
        AccountingService $accounting,
        AdminNotificationService $adminNotifications
    ): RedirectResponse {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'min:2', 'max:255'],
            'phone' => [
                'required',
                'string',
                'max:50',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (strlen(PortalAccess::normalizePhone((string) $value)) < 8) {
                        $fail('يرجى إدخال رقم هاتف صحيح (8 أرقام على الأقل).');
                    }
                },
            ],
            'delivery_address' => ['nullable', 'string', 'max:255'],
            'item_id' => [
                'nullable',
                Rule::exists('items', 'id')->where(
                    fn ($query) => $query->where('is_active', true)->where('activity_type', '!=', 'raw_material')
                ),
            ],
            'title' => ['required', 'string', 'max:255'],
            'activity_type' => ['required', Rule::in(ActivityType::allowedOrderSlugs())],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'width_m' => ['nullable', 'numeric', 'min:0.01', 'max:1000'],
            'height_m' => ['nullable', 'numeric', 'min:0.01', 'max:1000'],
            'material' => ['nullable', 'string', 'max:255'],
            'weight' => ['nullable', 'string', 'max:100'],
            'colors_or_lighting' => ['nullable', 'string', 'max:255'],
            'finishing' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'design_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf,ai,eps,svg,psd,zip', 'max:102400'],
        ], [
            'customer_name.required' => 'يرجى إدخال الاسم أو اسم الشركة.',
            'customer_name.min' => 'يجب أن يكون الاسم حرفين على الأقل.',
            'phone.required' => 'يرجى إدخال رقم الهاتف.',
            'title.required' => 'يرجى إدخال عنوان أو وصف الطلب.',
            'activity_type.required' => 'يرجى اختيار نوع النشاط.',
            'quantity.required' => 'يرجى تحديد الكمية.',
            'quantity.min' => 'الكمية يجب أن تكون 1 على الأقل.',
            'design_file.mimes' => 'صيغة الملف غير مدعومة (المدعوم: PDF, AI, PSD, EPS, SVG, JPG, PNG, WEBP, ZIP).',
            'design_file.max' => 'حجم ملف التصميم يتجاوز الحد المسموح (100 ميجابايت).',
        ]);

        $senderName = trim($validated['customer_name']);
        $phone = trim($validated['phone']);

        $order = DB::transaction(function () use ($request, $workflow, $accounting, $validated, $senderName, $phone): Order {
            $customer = PortalAccess::findCustomerByPhone($phone);

            if (! $customer) {
                $customer = Customer::create([
                    'name' => $senderName,
                    'phone' => $phone,
                    'address' => $validated['delivery_address'] ?? null,
                    'payment_terms' => 'نقدي / مقدم',
                    'price_list_name' => 'الافتراضية',
                    'credit_limit' => 0,
                    'opening_balance' => 0,
                ]);
                $accounting->ensureCustomerAccount($customer);
            } elseif ($senderName !== '' && $senderName !== $customer->name) {
                $existingNotes = trim((string) ($validated['notes'] ?? ''));
                $validated['notes'] = $existingNotes !== ''
                    ? "اسم المرسل: {$senderName}\n{$existingNotes}"
                    : "اسم المرسل: {$senderName}";
            }

            return $workflow->createOrder($customer, null, $validated, $request->file('design_file'), 1);
        });

        PortalAccess::remember($request, $order);
        $adminNotifications->notifyNewPortalOrder($order);

        return redirect()
            ->route('portal.orders.show', $order)
            ->with('success', "تم استلام طلبك بنجاح! رقم الطلب: {$order->order_number} — احتفظ برقم الطلب ورقم الهاتف لمتابعة التنفيذ.");
    }

    public function leave(Request $request): RedirectResponse
    {
        PortalAccess::clear($request);

        return redirect()->route('portal.lookup');
    }

    public function showOrder(Request $request, Order $order): OrderShow|RedirectResponse
    {
        // دعم رابط التتبع المباشر: ?t=<token>
        if (! PortalAccess::canAccess($request, $order)) {
            $token = (string) $request->query('t', '');
            if (strlen($token) === 64 && ctype_xdigit($token) && $order->customer) {
                $expected = self::trackToken($order->order_number, (string) $order->customer->phone);
                if (hash_equals($expected, strtolower($token))) {
                    PortalAccess::remember($request, $order);
                }
            }
        }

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
            'clientFiles',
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

    public function autoTrack(Request $request): RedirectResponse
    {
        $orderNumber = strtoupper(trim((string) $request->query('o', '')));
        $token       = (string) $request->query('t', '');

        if ($orderNumber === '' || strlen($token) !== 64 || ! ctype_xdigit($token)) {
            return redirect()->route('portal.lookup')
                ->with('error', 'رابط التتبع غير صالح.');
        }

        $order = Order::query()
            ->with('customer')
            ->where('order_number', $orderNumber)
            ->first();

        if (! $order || ! $order->customer) {
            return redirect()->route('portal.lookup')
                ->with('error', 'لا يوجد طلب مطابق لهذا الرابط.');
        }

        $expected = self::trackToken($orderNumber, (string) $order->customer->phone);

        if (! hash_equals($expected, strtolower($token))) {
            return redirect()->route('portal.lookup')
                ->with('error', 'رابط التتبع غير صالح أو منتهي الصلاحية.');
        }

        PortalAccess::remember($request, $order);

        return redirect()->route('portal.orders.show', $order);
    }

    public static function trackToken(string $orderNumber, string $phone): string
    {
        $normalized = PortalAccess::normalizePhone($phone);

        return hash_hmac('sha256', strtoupper($orderNumber).':'.$normalized, (string) config('app.key', ''));
    }

    public function account(Request $request): Account|RedirectResponse
    {
        $ids = PortalAccess::verifiedIds($request);

        if (empty($ids)) {
            return redirect()->route('portal.lookup')
                ->with('error', 'أدخل رقم طلبك ورقم هاتفك للوصول إلى حسابك.');
        }

        // استخرج العميل من أول أوردر موثوق
        $firstOrder = Order::with('customer')->find($ids[0]);

        if (! $firstOrder?->customer) {
            return redirect()->route('portal.lookup');
        }

        $customer = $firstOrder->customer;

        $orders = Order::with(['item', 'changeRequests', 'portalNotifications'])
            ->where('customer_id', $customer->id)
            ->latest()
            ->get();

        // سجّل كل أوردرات العميل في السيشن تلقائياً
        // بحيث يفتح أي أوردر مباشرة بدون إعادة التحقق
        $allIds = array_values(array_unique(array_merge(
            PortalAccess::verifiedIds($request),
            $orders->pluck('id')->map(fn ($id) => (int) $id)->all(),
        )));
        $request->session()->put(PortalAccess::SESSION_KEY, $allIds);

        $ledgerEntries = $customer->ledgerEntries()->with('order')->get();
        $balance = $customer->currentBalance();
        $availableCredit = $customer->availableCredit();

        $notifications = \App\Models\PortalNotification::query()
            ->whereIn('order_id', $orders->pluck('id'))
            ->latest()
            ->take(20)
            ->get();

        return new Account(
            customer: $customer,
            balance: $balance,
            availableCredit: $availableCredit,
            orders: $orders,
            ledgerEntries: $ledgerEntries,
            notifications: $notifications,
        );
    }

    // -------------------------------------------------------------------------
    // إعادة طلب سابق (Reorder)
    // -------------------------------------------------------------------------

    public function reorder(Request $request, Order $order): RedirectResponse
    {
        $this->assertVerified($request, $order);

        // نسخ بيانات الطلب القديم ونعيد توجيه العميل لصفحة الإنشاء مع pre-fill
        $request->session()->put('portal_reorder', [
            'item_id'           => $order->item_id,
            'title'             => $order->title,
            'activity_type'     => $order->activity_type,
            'quantity'          => $order->quantity,
            'width_m'           => $order->width_m,
            'height_m'          => $order->height_m,
            'delivery_address'  => $order->delivery_address,
            'notes'             => $order->notes,
            'attributes'        => $order->attributes_json ?? [],
        ]);

        return redirect()
            ->route('portal.lookup', ['tab' => 'new'])
            ->with('info', 'تم تعبئة بيانات الطلب السابق — راجع التفاصيل وأرسل الطلب الجديد.');
    }

    // -------------------------------------------------------------------------
    // رفع ملفات العميل (محتوى / مراجع)
    // -------------------------------------------------------------------------

    public function storeClientFile(Request $request, Order $order): RedirectResponse
    {
        $this->assertVerified($request, $order);

        if ((int) $order->stage > 4) {
            return back()->with('error', 'لا يمكن رفع ملفات جديدة بعد انتقال الطلب لمرحلة التشغيل.');
        }

        $data = $request->validate([
            'client_file'       => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf,ai,eps,svg,psd,zip,rar,doc,docx,txt', 'max:102400'],
            'client_file_label' => ['nullable', 'string', 'max:255'],
        ], [
            'client_file.required' => 'يرجى اختيار ملف للرفع.',
            'client_file.mimes'    => 'صيغة الملف غير مدعومة.',
            'client_file.max'      => 'حجم الملف يتجاوز 100 MB.',
        ]);

        $file     = $request->file('client_file');
        $filePath = $file->store("client-files/order-{$order->id}", 'public');

        OrderClientFile::create([
            'order_id'  => $order->id,
            'file_path' => $filePath,
            'file_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'label'     => $data['client_file_label'] ?? null,
        ]);

        return back()->with('success', 'تم رفع الملف بنجاح وسيُراجعه فريق التصميم.');
    }

    public function markNotificationsRead(Request $request): RedirectResponse
    {
        $ids = PortalAccess::verifiedIds($request);

        if (empty($ids)) {
            return redirect()->route('portal.lookup');
        }

        $firstOrder = Order::with('customer')->find($ids[0]);
        if (! $firstOrder?->customer) {
            return redirect()->route('portal.lookup');
        }

        $customer = $firstOrder->customer;
        $orderIds = Order::where('customer_id', $customer->id)->pluck('id');

        \App\Models\PortalNotification::whereIn('order_id', $orderIds)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return back()->with('success', 'تم تحديد كل الإشعارات كمقروءة.');
    }

    private function assertVerified(Request $request, Order $order): void
    {
        abort_unless(PortalAccess::canAccess($request, $order), 403, 'يلزم التحقق من رقم الطلب والهاتف أولاً.');
    }
}
