@extends('layouts.app')

@section('title', 'لوحة تحكم المطبعة')

@section('content')
    <div class="page-head">
        <div>
            <h1>لوحة تحكم المطبعة (CMYK ERP)</h1>
            <p>نظرة سريعة على الطلبات الواردة، البروفات، خطوط الإنتاج، والتنبيهات المالية</p>
        </div>
        <div style="display:flex; gap:8px;">
            <a href="{{ route('admin.kanban') }}" class="btn btn-primary">لوحة الإنتاج Kanban</a>
            <a href="{{ route('admin.orders.create') }}" class="btn btn-cyan">+ إنشاء أوردر</a>
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi">
            <small>طلبات جديدة / ما قبل التصميم (1-2)</small>
            <strong style="color:var(--cyan);">{{ $newOrdersCount }}</strong>
        </div>
        <div class="kpi">
            <small>بروفات بانتظار العميل (4)</small>
            <strong style="color:var(--amber);">{{ $pendingProofsCount }}</strong>
        </div>
        <div class="kpi">
            <small>أوامر شغل قيد الإنتاج والجودة (5-7)</small>
            <strong style="color:var(--emerald);">{{ $inProductionCount }}</strong>
        </div>
        <div class="kpi">
            <small>محجوب عند البوابة المالية (4←5)</small>
            <strong style="color:var(--rose);">{{ $blockedOrders->count() }}</strong>
        </div>
    </div>

    @if ($blockedOrders->count() > 0)
        <div class="card" style="border-right:4px solid var(--rose);">
            <h3>أوامر معتمدة البروفة ومحجوبة بواسطة البوابة المالية</h3>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>الأوردر</th><th>العميل</th><th>القيمة</th><th>إجراء</th></tr></thead>
                    <tbody>
                        @foreach ($blockedOrders as $ord)
                            <tr>
                                <td><strong>{{ $ord->order_number }}</strong> — {{ $ord->title }}</td>
                                <td>{{ $ord->customer->name }}</td>
                                <td>{{ number_format($ord->effectiveTotal(), 2) }} ج.م</td>
                                <td><a href="{{ route('admin.orders.show', $ord) }}" class="btn btn-rose">مراجعة الائتمان / استثناء</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="card">
        <h3>الأوامر النشطة</h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>رقم الأوردر</th>
                        <th>العميل</th>
                        <th>الطلب</th>
                        <th>النشاط</th>
                        <th>السعر</th>
                        <th>المرحلة الحالية</th>
                        <th>فتح</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($urgentOrders as $order)
                        <tr>
                            <td><strong>{{ $order->order_number }}</strong></td>
                            <td>{{ $order->customer->name }}</td>
                            <td>{{ $order->title }}</td>
                            <td>{{ $order->activityLabel() }}</td>
                            <td>{{ number_format($order->effectiveTotal(), 2) }} ج.م</td>
                            <td><span class="badge b-c">{{ $order->stage }}. {{ $order->stageName() }}</span></td>
                            <td><a href="{{ route('admin.orders.show', $order) }}" class="btn">إدارة الأوردر</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="text-align:center;">لا توجد أوامر نشطة حالياً.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
