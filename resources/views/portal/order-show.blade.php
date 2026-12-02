@extends('layouts.app')

@section('title', 'تفاصيل الطلب ' . $order->order_number)

@section('content')
    <div class="page-head">
        <div>
            <h1>الطلب {{ $order->order_number }} — {{ $order->title }}</h1>
            <p>النشاط: {{ $order->activityLabel() }} · الكمية: {{ number_format($order->quantity) }} @if($order->area_sqm) · المساحة: {{ $order->area_sqm }} م² @endif</p>
        </div>
        <a href="{{ route('portal.dashboard') }}" class="btn">رجوع لطلباتي</a>
    </div>

    <div class="card">
        <h3>شريط متابعة مراحل التشغيل (9 مراحل)</h3>
        <div class="stages-bar">
            @foreach (\App\Models\Order::STAGES as $num => $meta)
                <div class="st-pill {{ $order->stage > $num ? 'done' : ($order->stage === $num ? 'now' : '') }}">
                    {{ $num }}. {{ $meta['name'] }}
                </div>
            @endforeach
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <h3>المواصفات والتسعير</h3>
            <p><strong>السعر المعتمد:</strong> {{ number_format($order->effectiveTotal(), 2) }} ج.م</p>
            <p><strong>الدفعة المقدمة المطلوبة:</strong> {{ number_format($order->required_down_payment, 2) }} ج.م (المدفوع: {{ number_format($order->down_payment_paid, 2) }} ج.م)</p>
            @if ($order->attributes_json)
                <ul style="padding-right:18px; margin:8px 0;">
                    @foreach ($order->attributes_json as $k => $v)
                        <li><strong>{{ $k }}:</strong> {{ $v }}</li>
                    @endforeach
                </ul>
            @endif
            @if ($order->design_file_path)
                <p><strong>ملف التصميم المرفوع:</strong> <a href="{{ asset('storage/' . $order->design_file_path) }}" target="_blank">{{ $order->design_file_name }}</a></p>
            @endif
            @if ($order->invoice_number)
                <div class="alert alert-success" style="margin-top:10px;">
                    تم إصدار فاتورة المبيعات رقم <strong>{{ $order->invoice_number }}</strong> وترحيلها لكشف الحساب.
                </div>
            @endif
        </div>

        <div class="card">
            <h3>مركز البروفات والاعتماد</h3>
            @if ($order->proof_file_path)
                @php $isPdf = str_ends_with(strtolower($order->proof_file_path), '.pdf'); @endphp
                <div style="border:1px solid var(--border); border-radius:10px; padding:12px; background:var(--subtle); margin-bottom:12px; text-align:center;">
                    @if ($isPdf)
                        <p>ملف البروفة PDF: <a href="{{ asset('storage/' . $order->proof_file_path) }}" target="_blank" class="btn btn-cyan">فتح البروفة للمعاينة</a></p>
                    @else
                        <img src="{{ asset('storage/' . $order->proof_file_path) }}" alt="معاينة البروفة" style="max-height:240px; margin:0 auto; border-radius:8px;">
                        <div style="margin-top:6px;"><a href="{{ asset('storage/' . $order->proof_file_path) }}" target="_blank">عرض بالحجم الكامل</a></div>
                    @endif
                </div>
            @else
                <div class="alert alert-warn">لم يتم رفع بروفة رقمية بعد — سيصلك إشعار فور رفعها من قسم التصميم.</div>
            @endif

            @if ($order->proof_notes)
                <p><strong>ملاحظات البروفة:</strong> {{ $order->proof_notes }}</p>
            @endif

            @if ($order->stage === 4 && $order->proof_status === 'pending')
                <form method="POST" action="{{ route('portal.orders.proof.approve', $order) }}" style="margin-bottom:10px;">
                    @csrf
                    <button type="submit" class="btn btn-emerald" style="width:100%; justify-content:center;">✓ اعتماد للتنفيذ</button>
                </form>
                <form method="POST" action="{{ route('portal.orders.proof.revision', $order) }}">
                    @csrf
                    <div class="field">
                        <label>ملاحظات طلب التعديل</label>
                        <textarea name="proof_notes" rows="2" class="input" placeholder="اكتب التعديلات المطلوبة لإعادتها لقسم التصميم" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-amber" style="width:100%; justify-content:center;">↺ طلب تعديل</button>
                </form>
            @elseif ($order->stage === 4 && $order->proof_status === 'approved')
                <div class="alert alert-warn">تم اعتماد البروفة من جهتك، والطلب قيد المراجعة المالية قبل دخول التشغيل.</div>
            @endif
        </div>
    </div>

    @if ($order->specs_locked)
        <div class="card" style="border-right:4px solid var(--amber);">
            <h3>قفل التعديلات وأوامر التغيير (Change Requests)</h3>
            <p style="color:var(--muted); margin-top:0;">تم اعتماد البروفة وقفل تعديل المواصفات الأساسية؛ أي تعديل إضافي يُسجل كأمر تغيير بتكلفة إضافية.</p>
            <form method="POST" action="{{ route('portal.orders.change-requests.store', $order) }}" style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:14px;">
                @csrf
                <input type="text" name="description" class="input" style="flex:1; min-width:240px;" placeholder="صف التعديل الطارئ المطلوب..." required>
                <button type="submit" class="btn btn-amber">إرسال أمر تغيير</button>
            </form>
            @if ($order->changeRequests->count())
                <table>
                    <thead><tr><th>الوصف</th><th>التكلفة الإضافية</th><th>الحالة</th></tr></thead>
                    <tbody>
                        @foreach ($order->changeRequests as $cr)
                            <tr>
                                <td>{{ $cr->description }}</td>
                                <td>{{ number_format($cr->extra_cost, 2) }} ج.م</td>
                                <td><span class="badge {{ $cr->status === 'approved' ? 'b-g' : ($cr->status === 'rejected' ? 'b-r' : 'b-y') }}">{{ $cr->status }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endif
@endsection
