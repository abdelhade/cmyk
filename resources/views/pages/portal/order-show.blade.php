@extends('layouts.app')

@section('title', 'متابعة الطلب ' . $order->order_number)

@section('content')
    <nav class="pa-breadcrumb" aria-label="مسار التنقل">
        <a href="{{ route('portal.lookup') }}" class="pa-breadcrumb-item">
            <i class="fa-solid fa-house" aria-hidden="true"></i>
            <span>الرئيسية</span>
        </a>
        <span class="pa-breadcrumb-sep" aria-hidden="true">/</span>
        <a href="{{ route('portal.account') }}" class="pa-breadcrumb-item">لوحة التحكم</a>
        <span class="pa-breadcrumb-sep" aria-hidden="true">/</span>
        <span class="pa-breadcrumb-item is-current" aria-current="page">{{ $order->order_number }}</span>
    </nav>

    <div class="page-head">
        <div>
            <h1>{{ $order->order_number }} — {{ $order->title }}</h1>
            <p>
                {{ $customer->name }}
                · {{ $order->activityLabel() }}
                · كمية {{ number_format($order->quantity) }}
                @if ($order->area_sqm) · {{ $order->area_sqm }} م² @endif
                · المرحلة {{ $order->stage }}. {{ $order->stageName() }}
            </p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('portal.lookup', ['tab' => 'new']) }}" class="btn-main">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                <span>طلب جديد</span>
            </a>
            <a href="{{ route('portal.lookup') }}" class="btn">متابعة طلب آخر</a>
        </div>
    </div>

    @if ($notifications->isNotEmpty())
        <div class="card">
            <h3>آخر التحديثات</h3>
            <ul style="margin:0; padding-right:18px;">
                @foreach ($notifications->take(5) as $note)
                    <li style="margin-bottom:8px;">
                        <strong>{{ $note->title }}</strong>
                        <div style="color:var(--muted);">{{ $note->message }}</div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <h3>شريط متابعة مراحل التشغيل</h3>
        <div class="stages-bar">
            @foreach ($stages as $num => $meta)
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
            <p><strong>الدفعة المقدمة:</strong> {{ number_format($order->required_down_payment, 2) }} ج.م (المدفوع: {{ number_format($order->down_payment_paid, 2) }} ج.م)</p>
            @if ($order->item)
                <p><strong>الصنف:</strong> {{ $order->item->name }}</p>
            @endif
            @if ($order->attributes_json)
                <ul style="padding-right:18px; margin:8px 0;">
                    @foreach ($order->attributes_json as $k => $v)
                        <li><strong>{{ $k }}:</strong> {{ $v }}</li>
                    @endforeach
                </ul>
            @endif
            @if ($order->design_file_path)
                <p><strong>ملف التصميم:</strong> <a href="{{ asset('storage/' . $order->design_file_path) }}" target="_blank">{{ $order->design_file_name }}</a></p>
            @endif
            @if ($order->invoice_number)
                <div class="alert alert-success" style="margin-top:10px;">
                    تم إصدار فاتورة المبيعات رقم <strong>{{ $order->invoice_number }}</strong>.
                </div>
            @endif
        </div>

        <div class="card">
            <h3>البروفة والاعتماد</h3>
            @if ($order->proof_file_path)
                <div style="border:1px solid var(--border); border-radius:10px; padding:12px; background:var(--subtle); margin-bottom:12px; text-align:center;">
                    @if ($proofIsPdf)
                        <p>ملف البروفة PDF: <a href="{{ asset('storage/' . $order->proof_file_path) }}" target="_blank" class="btn">فتح البروفة للمعاينة</a></p>
                    @else
                        <img src="{{ asset('storage/' . $order->proof_file_path) }}" alt="معاينة البروفة" style="max-height:240px; margin:0 auto; border-radius:8px;">
                        <div style="margin-top:6px;"><a href="{{ asset('storage/' . $order->proof_file_path) }}" target="_blank">عرض بالحجم الكامل</a></div>
                    @endif
                </div>
            @else
                <div class="alert alert-warn">لم يتم رفع بروفة رقمية بعد. ستظهر هنا فور جاهزيتها من قسم التصميم.</div>
            @endif

            @if ($order->proof_notes)
                <p><strong>ملاحظات البروفة:</strong> {{ $order->proof_notes }}</p>
            @endif

            @if ($canDecideProof)
                <form method="POST" action="{{ route('portal.orders.proof.approve', $order) }}" style="margin-bottom:10px;">
                    @csrf
                    <button type="submit" class="btn-main" style="width:100%; justify-content:center;">اعتماد للتنفيذ</button>
                </form>
                <form method="POST" action="{{ route('portal.orders.proof.revision', $order) }}">
                    @csrf
                    <div class="field">
                        <label for="proof_notes">ملاحظات طلب التعديل</label>
                        <textarea id="proof_notes" name="proof_notes" rows="2" class="input" placeholder="اكتب التعديلات المطلوبة لإعادتها لقسم التصميم" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-amber" style="width:100%; justify-content:center;">طلب تعديل</button>
                </form>
            @elseif ($order->stage === 4 && $order->proof_status === 'approved')
                <div class="alert alert-warn">تم اعتماد البروفة، والطلب قيد المراجعة المالية قبل دخول التشغيل.</div>
            @endif
        </div>
    </div>

    @if ($order->specs_locked)
        <div class="card" style="border-right:4px solid var(--amber);">
            <h3>أوامر التغيير</h3>
            <p style="color:var(--muted); margin-top:0;">تم اعتماد البروفة وقفل تعديل المواصفات الأساسية؛ أي تعديل إضافي يُسجل كأمر تغيير بتكلفة إضافية.</p>
            <form method="POST" action="{{ route('portal.orders.change-requests.store', $order) }}" style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:14px;">
                @csrf
                <input type="text" name="description" class="input" style="flex:1; min-width:240px;" placeholder="صف التعديل الطارئ المطلوب..." required>
                <button type="submit" class="btn btn-amber">إرسال أمر تغيير</button>
            </form>
                @if ($order->changeRequests->count())
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>الوصف</th><th>التكلفة الإضافية</th><th>الحالة</th></tr></thead>
                        <tbody>
                            @foreach ($order->changeRequests as $cr)
                                <tr>
                                    <td data-label="الوصف">{{ $cr->description }}</td>
                                    <td data-label="التكلفة الإضافية">{{ number_format($cr->extra_cost, 2) }} ج.م</td>
                                    <td data-label="الحالة"><span class="badge {{ $changeRequestBadge($cr) }}">{{ $changeRequestLabel($cr) }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    @if (session('success'))
        <script>
            try {
                if ('BroadcastChannel' in window) {
                    const ch = new BroadcastChannel('cmyk_portal_orders');
                    ch.postMessage({ type: 'new_order', at: Date.now() });
                    ch.close();
                }
                localStorage.setItem('cmyk_portal_order_ping', String(Date.now()));
            } catch {}
        </script>
    @endif
@endsection
