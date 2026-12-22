@extends('layouts.app')

@section('title', 'حسابي — ' . $customer->name)

@push('styles')
<style>
/* =========================================================
   بورتال — صفحة الحساب
   ========================================================= */

/* شريط الترحيب */
.pa-hero {
    background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 100%);
    border-radius: 18px;
    padding: 24px 22px 20px;
    color: #fff;
    margin-bottom: 20px;
    position: relative;
    overflow: hidden;
}
.pa-hero::before {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(to left, #00aeef 0% 25%, #ec008c 25% 50%, #facc15 50% 75%, #0f172a 75% 100%);
    height: 4px;
    top: auto;
    bottom: 0;
    border-radius: 0;
}
.pa-hero-name {
    font-size: 22px;
    font-weight: 900;
    margin: 0 0 4px;
    line-height: 1.3;
}
.pa-hero-meta {
    font-size: 12.5px;
    color: #94a3b8;
    margin: 0;
    line-height: 1.6;
}
.pa-hero-actions {
    display: flex;
    gap: 10px;
    margin-top: 16px;
    flex-wrap: wrap;
}
.pa-hero .btn {
    background: rgba(255,255,255,0.1);
    border-color: rgba(255,255,255,0.2);
    color: #fff;
    font-size: 13px;
}
.pa-hero .btn:hover {
    background: rgba(255,255,255,0.2);
    color: #fff;
}
.pa-hero .btn-main {
    font-size: 13px;
}

/* KPI بطاقات */
.pa-kpi-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
    margin-bottom: 20px;
}
.pa-kpi {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 16px 14px;
    text-align: center;
    box-shadow: 0 1px 3px rgba(15,23,42,0.05);
}
.pa-kpi-val {
    font-size: 20px;
    font-weight: 900;
    line-height: 1.2;
    margin-bottom: 4px;
}
.pa-kpi-lbl {
    font-size: 11.5px;
    color: var(--muted);
    font-weight: 600;
}
.pa-kpi.accent-cyan  .pa-kpi-val { color: var(--cyan); }
.pa-kpi.accent-rose  .pa-kpi-val { color: var(--rose); }
.pa-kpi.accent-amber .pa-kpi-val { color: var(--amber); }
.pa-kpi.accent-green .pa-kpi-val { color: var(--emerald); }

/* قسم — عنوان مع حاجز */
.pa-section-title {
    font-size: 15px;
    font-weight: 800;
    color: var(--text);
    margin: 0 0 12px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.pa-section-title::after {
    content: '';
    flex: 1;
    height: 1px;
    background: var(--border);
}

/* بطاقة الأوردر */
.pa-order-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 14px 16px;
    margin-bottom: 10px;
    box-shadow: 0 1px 3px rgba(15,23,42,0.04);
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.pa-order-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 8px;
}
.pa-order-num {
    font-weight: 900;
    font-size: 14px;
    color: var(--text);
    text-decoration: none;
}
.pa-order-num:hover { color: var(--cyan); }
.pa-order-title {
    font-size: 12.5px;
    color: var(--muted);
    margin: 0;
    line-height: 1.5;
}
.pa-order-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    flex-wrap: wrap;
}
.pa-order-price {
    font-size: 15px;
    font-weight: 800;
    color: var(--text);
}
.pa-order-remaining {
    font-size: 12.5px;
    font-weight: 700;
    color: var(--rose);
}
.pa-order-remaining.zero { color: var(--emerald); }
.pa-order-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding-top: 8px;
    border-top: 1px solid var(--border);
}

/* إشعارات */
.pa-notif {
    padding: 10px 0;
    border-bottom: 1px solid var(--border);
    display: flex;
    gap: 10px;
    align-items: flex-start;
}
.pa-notif:last-child { border-bottom: none; }
.pa-notif-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--cyan);
    margin-top: 5px;
    flex-shrink: 0;
}
.pa-notif-dot.read { background: var(--border); }
.pa-notif-title { font-weight: 700; font-size: 13px; }
.pa-notif-msg  { font-size: 12px; color: var(--muted); margin-top: 2px; }

/* بيانات العميل */
.pa-info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px 18px;
}
.pa-info-item {}
.pa-info-item small {
    display: block;
    font-size: 11px;
    color: var(--muted);
    font-weight: 600;
    margin-bottom: 2px;
}
.pa-info-item strong {
    font-size: 13.5px;
    font-weight: 800;
}

/* كشف حساب */
.pa-ledger-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.pa-ledger-table th {
    text-align: right;
    padding: 7px 10px;
    background: var(--subtle);
    border-bottom: 2px solid var(--border);
    font-weight: 700;
    white-space: nowrap;
}
.pa-ledger-table td {
    padding: 8px 10px;
    border-bottom: 1px solid var(--border);
    vertical-align: middle;
}
.pa-ledger-table tbody tr:hover { background: #f8fafc; }
.pa-ledger-table .debit  { color: var(--rose);    font-weight: 700; }
.pa-ledger-table .credit { color: var(--emerald); font-weight: 700; }
.pa-ledger-table .bal    { font-weight: 800; }

/* الأقسام tabs */
.pa-tabs {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
    margin-bottom: 16px;
    border-bottom: 2px solid var(--border);
    padding-bottom: 0;
}
.pa-tab {
    padding: 8px 14px;
    border-radius: 10px 10px 0 0;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    background: none;
    border: none;
    border-bottom: 2px solid transparent;
    margin-bottom: -2px;
    color: var(--muted);
    transition: color .15s, border-color .15s;
    font-family: inherit;
}
.pa-tab.active {
    color: var(--cyan);
    border-bottom-color: var(--cyan);
}
.pa-tab-panel { display: none; }
.pa-tab-panel.active { display: block; }

/* فلتر الطلبات */
.pa-filter-bar {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
    margin-bottom: 14px;
}
.pa-filter-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 14px;
    border-radius: 999px;
    border: 1px solid var(--border);
    background: var(--subtle);
    font-family: inherit;
    font-size: 12.5px;
    font-weight: 700;
    color: var(--muted);
    cursor: pointer;
    transition: background .15s, color .15s, border-color .15s;
}
.pa-filter-btn.active {
    background: var(--cyan);
    color: #fff;
    border-color: var(--cyan);
}
.pa-filter-count {
    background: rgba(255,255,255,0.25);
    border-radius: 999px;
    padding: 1px 6px;
    font-size: 11px;
}
.pa-filter-btn:not(.active) .pa-filter-count {
    background: var(--border);
    color: var(--text);
}

/* مؤشر الدفع */
.pa-pay-bar {
    background: var(--border);
    border-radius: 999px;
    height: 8px;
    overflow: hidden;
    margin: 6px 0;
}
.pa-pay-bar-fill {
    height: 100%;
    border-radius: 999px;
    background: var(--emerald);
    transition: width .4s ease;
}
.pa-pay-bar-fill.partial { background: var(--amber); }
.pa-pay-bar-fill.zero    { background: var(--rose); }

@media (min-width: 640px) {
    .pa-kpi-grid { grid-template-columns: repeat(4, 1fr); }
    .pa-info-grid { grid-template-columns: repeat(3, 1fr); }
}
</style>
@endpush

@section('content')

{{-- ============ Breadcrumb ============ --}}
<nav class="pa-breadcrumb" aria-label="مسار التنقل">
    <a href="{{ route('portal.lookup') }}" class="pa-breadcrumb-item">
        <i class="fa-solid fa-house" aria-hidden="true"></i>
        <span>الرئيسية</span>
    </a>
    <span class="pa-breadcrumb-sep" aria-hidden="true">/</span>
    <span class="pa-breadcrumb-item is-current" aria-current="page">لوحة التحكم</span>
</nav>

{{-- ============ شريط الترحيب ============ --}}
<div class="pa-hero">
    <h1 class="pa-hero-name">أهلاً، {{ $customer->name }}</h1>
    <p class="pa-hero-meta">
        {{ $customer->payment_terms }}
        @if ($customer->price_list_name) · قائمة أسعار: {{ $customer->price_list_name }} @endif
        @if ($customer->tax_number) · ض.ق.م: {{ $customer->tax_number }} @endif
    </p>
    <div class="pa-hero-actions">
        <a href="{{ route('portal.lookup') }}" class="btn-main">+ طلب جديد</a>
        <form method="POST" action="{{ route('portal.leave') }}" style="display:inline;">
            @csrf
            <button type="submit" class="btn">خروج</button>
        </form>
    </div>
</div>

{{-- ============ KPIs ============ --}}
<div class="pa-kpi-grid">
    <div class="pa-kpi accent-rose">
        <div class="pa-kpi-val">{{ number_format($balance, 2) }}</div>
        <div class="pa-kpi-lbl">المتبقي عليك (ج.م)</div>
    </div>
    <div class="pa-kpi accent-cyan">
        <div class="pa-kpi-val">{{ $activeOrdersCount() }}</div>
        <div class="pa-kpi-lbl">الأوردرات النشطة</div>
    </div>
    <div class="pa-kpi accent-amber">
        <div class="pa-kpi-val">{{ $pendingProofsCount() }}</div>
        <div class="pa-kpi-lbl">بروفات تنتظر اعتمادك</div>
    </div>
    <div class="pa-kpi accent-green">
        <div class="pa-kpi-val">{{ $completedOrdersCount() }}</div>
        <div class="pa-kpi-lbl">طلبات مكتملة</div>
    </div>
</div>

{{-- ============ تنبيه بروفات ============ --}}
@if ($pendingProofsCount() > 0)
    <div class="card" style="border-right: 4px solid var(--amber); margin-bottom: 16px; padding: 14px 16px;">
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <span style="font-size:20px;">⚠️</span>
            <strong style="flex:1;">لديك {{ $pendingProofsCount() }} بروفة تنتظر اعتمادك</strong>
        </div>
        <div style="margin-top:10px; display:flex; gap:8px; flex-wrap:wrap;">
            @foreach ($orders->where('stage', 4)->where('proof_status', 'pending') as $po)
                <a href="{{ route('portal.orders.show', $po) }}" class="btn" style="border-color:var(--amber); color:var(--amber);">
                    {{ $po->order_number }} — اعتماد البروفة
                </a>
            @endforeach
        </div>
    </div>
@endif

{{-- ============ إشعارات غير مقروءة ============ --}}
@if ($unreadNotificationsCount() > 0)
    <div class="card" style="margin-bottom: 16px;">
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px; flex-wrap:wrap; gap:8px;">
            <h3 style="margin:0; font-size:15px;">
                إشعارات جديدة
                <span class="badge b-c" style="margin-inline-start:6px;">{{ $unreadNotificationsCount() }}</span>
            </h3>
            <form method="POST" action="{{ route('portal.notifications.read') }}">
                @csrf
                <button type="submit" class="btn" style="font-size:12px;">تحديد الكل كمقروء</button>
            </form>
        </div>
        @foreach ($notifications->where('is_read', false)->take(5) as $note)
            <div class="pa-notif">
                <div class="pa-notif-dot"></div>
                <div>
                    <div class="pa-notif-title">{{ $note->title }}</div>
                    <div class="pa-notif-msg">{{ $note->message }}</div>
                </div>
            </div>
        @endforeach
    </div>
@endif

{{-- ============ Tabs ============ --}}
<div class="card" style="padding-top: 14px;">
    <div class="pa-tabs" id="paTabs" role="tablist">
        <button class="pa-tab active" data-tab="orders" role="tab">طلباتي</button>
        <button class="pa-tab" data-tab="ledger" role="tab">كشف الحساب</button>
        <button class="pa-tab" data-tab="notifs" role="tab">الإشعارات</button>
        <button class="pa-tab" data-tab="profile" role="tab">بياناتي</button>
    </div>

    {{-- TAB: الطلبات --}}
    <div class="pa-tab-panel active" id="tab-orders">

        {{-- ===== فلتر الطلبات ===== --}}
        <div class="pa-filter-bar" id="paOrderFilter">
            <button class="pa-filter-btn active" data-filter="all">الكل <span class="pa-filter-count">{{ $orders->count() }}</span></button>
            <button class="pa-filter-btn" data-filter="active">جارية <span class="pa-filter-count">{{ $activeOrdersCount() }}</span></button>
            <button class="pa-filter-btn" data-filter="done">مكتملة <span class="pa-filter-count">{{ $completedOrdersCount() }}</span></button>
        </div>

        <div id="paOrderList">
        @forelse ($orders as $order)
            @php
                $remaining = max(0, (float)$order->effectiveTotal() - (float)$order->down_payment_paid);
                $paidPct   = $order->effectiveTotal() > 0
                    ? min(100, round($order->down_payment_paid / $order->effectiveTotal() * 100))
                    : 0;
                $barClass  = $paidPct >= 100 ? '' : ($paidPct > 0 ? 'partial' : 'zero');
                $filterGroup = $order->stage === 9 ? 'done' : 'active';
            @endphp
            <div class="pa-order-card" data-order-filter="{{ $filterGroup }}">
                <div class="pa-order-head">
                    <div>
                        <a href="{{ route('portal.orders.show', $order) }}" class="pa-order-num">{{ $order->order_number }}</a>
                        <p class="pa-order-title">{{ $order->title }} · {{ $order->activityLabel() }}</p>
                    </div>
                    <span class="badge {{ $stageBadgeClass($order) }}">{{ $order->stage }}. {{ $order->stageName() }}</span>
                </div>

                <div class="pa-order-row">
                    <div>
                        <div class="pa-order-price">{{ number_format($order->effectiveTotal(), 2) }} ج.م</div>
                        <div style="font-size:11px; color:var(--muted);">
                            كمية {{ number_format($order->quantity) }}
                            @if($order->area_sqm) · {{ $order->area_sqm }} م² @endif
                        </div>
                    </div>
                    @if ($order->stage < 9)
                        <div style="text-align:left;">
                            <div class="pa-order-remaining {{ $remaining == 0 ? 'zero' : '' }}">
                                {{ $remaining == 0 ? 'مسدد بالكامل ✓' : 'المتبقي: ' . number_format($remaining, 2) . ' ج.م' }}
                            </div>
                            <div style="font-size:11px; color:var(--muted);">مقدمة: {{ number_format($order->down_payment_paid, 2) }} / {{ number_format($order->required_down_payment, 2) }}</div>
                        </div>
                    @endif
                </div>

                {{-- شريط الدفع --}}
                @if ($order->required_down_payment > 0)
                    <div>
                        <div class="pa-pay-bar">
                            <div class="pa-pay-bar-fill {{ $barClass }}" style="width:{{ $paidPct }}%;"></div>
                        </div>
                        <div style="font-size:11px; color:var(--muted); text-align:left;">{{ $paidPct }}% مدفوع</div>
                    </div>
                @endif

                {{-- البروفة --}}
                @if ($order->proof_file_path)
                    <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                        <span style="font-size:12px; color:var(--muted);">البروفة:</span>
                        <span class="badge {{ $proofStatusBadge($order) }}">{{ $proofStatusLabel($order) }}</span>
                        @if ($order->stage === 4 && $order->proof_status === 'pending')
                            <a href="{{ route('portal.orders.show', $order) }}" class="btn" style="font-size:11px; padding:3px 10px; border-color:var(--amber); color:var(--amber);">اعتماد الآن</a>
                        @endif
                    </div>
                @endif

                {{-- موعد التسليم --}}
                @if ($order->scheduled_delivery_at)
                    @php
                        $isLate    = ! $order->delivered_at && $order->scheduled_delivery_at->isPast();
                        $daysLeft  = ! $order->delivered_at ? (int) now()->diffInDays($order->scheduled_delivery_at, false) : null;
                    @endphp
                    <div style="font-size:12px; color:{{ $isLate ? 'var(--rose)' : 'var(--muted)' }}; display:flex; align-items:center; gap:5px; flex-wrap:wrap;">
                        <span>📅</span>
                        <span>موعد التسليم: <strong>{{ $order->scheduled_delivery_at->format('d/m/Y') }}</strong></span>
                        @if ($order->delivered_at)
                            <span style="color:var(--emerald);">· تم التسليم {{ $order->delivered_at->format('d/m/Y') }} ✓</span>
                        @elseif ($isLate)
                            <span class="badge b-r" style="font-size:10px;">متأخر</span>
                        @elseif ($daysLeft !== null && $daysLeft <= 2)
                            <span class="badge b-y" style="font-size:10px;">{{ $daysLeft === 0 ? 'اليوم' : "خلال {$daysLeft} يوم" }}</span>
                        @endif
                    </div>
                @endif

                {{-- الفاتورة --}}
                @if ($order->invoice_number)
                    <div style="font-size:12px; color:var(--emerald); font-weight:700;">
                        🧾 فاتورة: {{ $order->invoice_number }}
                        @if ($order->invoiced_at) · {{ $order->invoiced_at->format('d/m/Y') }} @endif
                    </div>
                @endif

                <div class="pa-order-footer">
                    <span style="font-size:11.5px; color:var(--muted);">{{ $order->created_at->format('d/m/Y') }}</span>
                    <div style="display:flex; gap:6px; align-items:center;">
                        {{-- زر إعادة الطلب (Reorder) --}}
                        <form method="POST" action="{{ route('portal.orders.reorder', $order) }}" style="display:inline;">
                            @csrf
                            <button type="submit" class="btn" style="font-size:11px; padding:4px 10px;" title="إعادة طلب بنفس المواصفات">
                                🔁 إعادة طلب
                            </button>
                        </form>
                        <a href="{{ route('portal.orders.show', $order) }}" class="btn" style="font-size:12px;">عرض الأوردر</a>
                    </div>
                </div>
            </div>
        @empty
            <div style="text-align:center; padding:30px; color:var(--muted);">لا توجد طلبات بعد.</div>
        @endforelse
        </div>
    </div>

    {{-- TAB: كشف الحساب --}}
    <div class="pa-tab-panel" id="tab-ledger">
        @if ($balance > 0)
            <div style="background:var(--rose-soft); border-radius:10px; padding:12px 14px; margin-bottom:14px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px;">
                <span style="font-weight:700;">إجمالي المستحق عليك</span>
                <strong style="color:var(--rose); font-size:18px;">{{ number_format($balance, 2) }} ج.م</strong>
            </div>
        @elseif ($balance < 0)
            <div style="background:var(--emerald-soft); border-radius:10px; padding:12px 14px; margin-bottom:14px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px;">
                <span style="font-weight:700;">رصيد دائن لصالحك</span>
                <strong style="color:var(--emerald); font-size:18px;">{{ number_format(abs($balance), 2) }} ج.م</strong>
            </div>
        @else
            <div style="background:var(--emerald-soft); border-radius:10px; padding:12px 14px; margin-bottom:14px; text-align:center; font-weight:700; color:var(--emerald);">
                حسابك مسدد بالكامل ✓
            </div>
        @endif

        <div class="table-wrap">
            <table class="pa-ledger-table">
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
                    @forelse ($ledgerRows() as ['entry' => $entry, 'running' => $running])
                        <tr>
                            <td>{{ $entry->entry_date->format('d/m/Y') }}</td>
                            <td>{{ $entry->typeLabel() }}</td>
                            <td style="white-space:nowrap;">
                                {{ $entry->reference ?? '—' }}
                                @if ($entry->order)
                                    <a href="{{ route('portal.orders.show', $entry->order) }}"
                                       title="تتبع الطلب {{ $entry->order->order_number }}"
                                       style="display:inline-flex; align-items:center; justify-content:center; width:22px; height:22px; border-radius:6px; background:var(--cyan); color:#fff; margin-inline-start:4px; text-decoration:none; font-size:12px; vertical-align:middle; flex-shrink:0;">
                                        &#x1F4E6;
                                    </a>
                                @endif
                            </td>
                            <td>{{ $entry->description ?? '—' }}</td>
                            <td class="debit">{{ $entry->debit > 0 ? number_format($entry->debit, 2) : '—' }}</td>
                            <td class="credit">{{ $entry->credit > 0 ? number_format($entry->credit, 2) : '—' }}</td>
                            <td class="bal" style="color:{{ $running > 0 ? 'var(--rose)' : 'var(--emerald)' }};">{{ number_format($running, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="text-align:center; color:var(--muted);">لا توجد قيود مالية.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- TAB: الإشعارات --}}
    <div class="pa-tab-panel" id="tab-notifs">
        @if ($notifications->isNotEmpty())
            <div style="margin-bottom:12px; display:flex; justify-content:flex-end;">
                <form method="POST" action="{{ route('portal.notifications.read') }}">
                    @csrf
                    <button type="submit" class="btn" style="font-size:12px;">تحديد الكل كمقروء</button>
                </form>
            </div>
            @foreach ($notifications as $note)
                <div class="pa-notif">
                    <div class="pa-notif-dot {{ $note->is_read ? 'read' : '' }}"></div>
                    <div style="flex:1;">
                        <div class="pa-notif-title">{{ $note->title }}</div>
                        <div class="pa-notif-msg">{{ $note->message }}</div>
                        <div style="font-size:11px; color:var(--border); margin-top:3px;">{{ $note->created_at->format('d/m/Y H:i') }}</div>
                    </div>
                </div>
            @endforeach
        @else
            <div style="text-align:center; padding:30px; color:var(--muted);">لا توجد إشعارات.</div>
        @endif
    </div>

    {{-- TAB: بياناتي --}}
    <div class="pa-tab-panel" id="tab-profile">
        <div class="pa-info-grid">
            <div class="pa-info-item">
                <small>الاسم</small>
                <strong>{{ $customer->name }}</strong>
            </div>
            <div class="pa-info-item">
                <small>رقم الهاتف</small>
                <strong>{{ $customer->phone ?? '—' }}</strong>
            </div>
            @if ($customer->address)
                <div class="pa-info-item">
                    <small>العنوان</small>
                    <strong>{{ $customer->address }}</strong>
                </div>
            @endif
            <div class="pa-info-item">
                <small>شروط الدفع</small>
                <strong>{{ $customer->payment_terms }}</strong>
            </div>
            <div class="pa-info-item">
                <small>قائمة الأسعار</small>
                <strong>{{ $customer->price_list_name }}</strong>
            </div>
            @if ($customer->tax_number)
                <div class="pa-info-item">
                    <small>الرقم الضريبي</small>
                    <strong>{{ $customer->tax_number }}</strong>
                </div>
            @endif
            <div class="pa-info-item">
                <small>الحد الائتماني</small>
                <strong>{{ number_format($customer->credit_limit, 2) }} ج.م</strong>
            </div>
            <div class="pa-info-item">
                <small>الرصيد المتاح</small>
                <strong style="color:{{ $availableCredit >= 0 ? 'var(--emerald)' : 'var(--rose)' }};">
                    {{ number_format($availableCredit, 2) }} ج.م
                </strong>
            </div>
            @if ($customer->category)
                <div class="pa-info-item">
                    <small>فئة العميل</small>
                    <strong>{{ $customer->category->name }}</strong>
                </div>
            @endif
        </div>
    </div>

</div>

{{-- ============ Flash messages ============ --}}
@if (session('success'))
    <div class="alert alert-success" style="margin-top:16px;">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-error" style="margin-top:16px;">{{ session('error') }}</div>
@endif

@push('scripts')
<script>
(function () {
    // ===== Tabs =====
    const tabs    = document.querySelectorAll('.pa-tab');
    const panels  = document.querySelectorAll('.pa-tab-panel');
    const KEY     = 'pa_active_tab';

    function activate(id) {
        tabs.forEach(t => t.classList.toggle('active', t.dataset.tab === id));
        panels.forEach(p => p.classList.toggle('active', p.id === 'tab-' + id));
        try { sessionStorage.setItem(KEY, id); } catch {}
    }

    // استعادة الـ tab الأخير
    const saved = (() => { try { return sessionStorage.getItem(KEY); } catch { return null; } })();
    if (saved && document.getElementById('tab-' + saved)) activate(saved);

    tabs.forEach(tab => tab.addEventListener('click', () => activate(tab.dataset.tab)));

    // ===== فلتر الطلبات =====
    const filterBtns  = document.querySelectorAll('.pa-filter-btn');
    const orderCards  = document.querySelectorAll('[data-order-filter]');

    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const f = btn.dataset.filter;
            filterBtns.forEach(b => b.classList.toggle('active', b.dataset.filter === f));
            orderCards.forEach(card => {
                const show = f === 'all' || card.dataset.orderFilter === f;
                card.style.display = show ? '' : 'none';
            });
        });
    });
})();
</script>
@endpush

@endsection
