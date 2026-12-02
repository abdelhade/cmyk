@extends('layouts.app')

@section('title', 'بوابة العميل — كشف الحساب والطلبات')

@section('content')
    <div class="page-head">
        <div>
            <h1>مرحباً، {{ $customer->name }}</h1>
            <p>البيانات الضريبية: {{ $customer->tax_number ?? 'غير مسجل' }} · شروط الدفع: {{ $customer->payment_terms }} · قائمة الأسعار: {{ $customer->price_list_name }}</p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="{{ route('portal.statement.print') }}" target="_blank" class="btn">تصدير / طباعة كشف الحساب PDF</a>
            <a href="{{ route('portal.orders.create') }}" class="btn btn-cyan">+ إنشاء أوردر جديد</a>
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi">
            <small>الرصيد المستحق الحالي</small>
            <strong style="color: var(--cyan);">{{ number_format($balance, 2) }} ج.م</strong>
        </div>
        <div class="kpi">
            <small>الحد الائتماني</small>
            <strong>{{ number_format($customer->credit_limit, 2) }} ج.م</strong>
        </div>
        <div class="kpi">
            <small>الرصيد الائتماني المتاح</small>
            <strong style="color: {{ $availableCredit >= 0 ? 'var(--emerald)' : 'var(--rose)' }};">{{ number_format($availableCredit, 2) }} ج.م</strong>
        </div>
        <div class="kpi">
            <small>بروفات بانتظار اعتمادك</small>
            <strong style="color: var(--amber);">{{ $orders->where('stage', 4)->where('proof_status', 'pending')->count() }}</strong>
        </div>
    </div>

    @if ($notifications->where('is_read', false)->count() > 0)
        <div class="card" style="border-right:4px solid var(--cyan);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                <h3 style="margin:0;">إشعارات وتنبيهات حديثة</h3>
                <form method="POST" action="{{ route('portal.notifications.read') }}">
                    @csrf
                    <button type="submit" class="btn">تحديد الكل كمقروء</button>
                </form>
            </div>
            @foreach ($notifications->where('is_read', false)->take(5) as $note)
                <div style="padding:6px 0; border-bottom:1px solid var(--border); font-size:13px;">
                    <span class="badge b-c">{{ $note->channel }}</span>
                    <strong>{{ $note->title }}</strong> — {{ $note->message }}
                </div>
            @endforeach
        </div>
    @endif

    <div class="card">
        <h3>طلباتي وحالة التنفيذ</h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>رقم الأوردر</th>
                        <th>العنوان / الصنف</th>
                        <th>النشاط</th>
                        <th>الكمية</th>
                        <th>السعر</th>
                        <th>المرحلة الحالية</th>
                        <th>البروفة</th>
                        <th>عرض</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td><strong>{{ $order->order_number }}</strong></td>
                            <td>{{ $order->title }}</td>
                            <td>{{ $order->activityLabel() }}</td>
                            <td>{{ number_format($order->quantity) }} @if($order->area_sqm) ({{ $order->area_sqm }} م²) @endif</td>
                            <td>{{ number_format($order->effectiveTotal(), 2) }} ج.م</td>
                            <td><span class="badge b-c">{{ $order->stage }}. {{ $order->stageName() }}</span></td>
                            <td>
                                @if ($order->stage === 4 && $order->proof_status === 'pending')
                                    <span class="badge b-y">بانتظار اعتمادك</span>
                                @elseif ($order->proof_status === 'approved')
                                    <span class="badge b-g">معتمدة</span>
                                @elseif ($order->proof_status === 'revision_requested')
                                    <span class="badge b-m">قيد التعديل</span>
                                @else
                                    <span class="badge b-k">—</span>
                                @endif
                            </td>
                            <td><a href="{{ route('portal.orders.show', $order) }}" class="btn">متابعة / بروفة</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" style="text-align:center;">لا توجد طلبات حتى الآن.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h3>كشف الحساب التفصيلي</h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>التاريخ</th>
                        <th>النوع</th>
                        <th>المرجع</th>
                        <th>البيان</th>
                        <th>مدين</th>
                        <th>دائن</th>
                        <th>الرصيد</th>
                    </tr>
                </thead>
                <tbody>
                    @php $running = 0; @endphp
                    @forelse ($ledgerEntries as $entry)
                        @php $running += (float) $entry->debit - (float) $entry->credit; @endphp
                        <tr>
                            <td>{{ $entry->entry_date->format('Y-m-d') }}</td>
                            <td>{{ $entry->typeLabel() }}</td>
                            <td>{{ $entry->reference }}</td>
                            <td>{{ $entry->description }}</td>
                            <td>{{ $entry->debit > 0 ? number_format($entry->debit, 2) : '—' }}</td>
                            <td>{{ $entry->credit > 0 ? number_format($entry->credit, 2) : '—' }}</td>
                            <td><strong>{{ number_format($running, 2) }} ج.م</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="text-align:center;">لا توجد قيود مالية.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
