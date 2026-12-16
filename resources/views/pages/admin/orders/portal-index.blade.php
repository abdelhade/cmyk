@extends('layouts.app')

@section('title', 'طلبات العملاء')

@section('content')
    <div class="page-head">
        <div>
            <h1>طلبات العملاء الواردة</h1>
            <p>الطلبات المرسلة مباشرة من بوابة متابعة الطلب برقم الهاتف</p>
        </div>
        <div class="page-head-actions">
            @if ($unreadNotificationsCount > 0)
                <form method="POST" action="{{ route('admin.notifications.read-all') }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="btn">
                        <i class="fa-solid fa-check-double" aria-hidden="true"></i>
                        <span>تحديد الإشعارات كمقروءة ({{ $unreadNotificationsCount }})</span>
                    </button>
                </form>
            @endif
            <a href="{{ route('portal.lookup', ['tab' => 'new']) }}" target="_blank" rel="noopener" class="btn">
                <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                <span>فتح بوابة العملاء</span>
            </a>
            <a href="{{ route('admin.orders.index') }}" class="btn">كل الطلبات</a>
        </div>
    </div>

    <div id="portalOrdersLiveRegion">
    <div class="kpi-grid" style="margin-bottom:var(--space-4);">
        <div class="kpi">
            <small>إجمالي طلبات البوابة</small>
            <strong>{{ number_format($orders->total()) }}</strong>
        </div>
        <div class="kpi">
            <small>طلبات جديدة بانتظار المراجعة</small>
            <strong style="color: {{ $newOrdersCount > 0 ? 'var(--cyan)' : 'inherit' }};">{{ number_format($newOrdersCount) }}</strong>
        </div>
        <div class="kpi">
            <small>تنبيهات غير مقروءة</small>
            <strong style="color: {{ $unreadNotificationsCount > 0 ? 'var(--magenta)' : 'inherit' }};">{{ number_format($unreadNotificationsCount) }}</strong>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.portal-orders.index') }}" class="filters-bar">
        <div class="field field-grow">
            <label for="q">بحث</label>
            <input type="search" id="q" name="q" class="input" value="{{ $filters['q'] }}" placeholder="رقم الطلب / العنوان / اسم العميل / رقم الهاتف">
        </div>
        <div class="field">
            <label for="stage">المرحلة</label>
            <select id="stage" name="stage" class="input">
                <option value="">الكل</option>
                @foreach ($stages as $num => $meta)
                    <option value="{{ $num }}" @selected($filters['stage'] == $num)>{{ $num }}. {{ $meta['name'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="activity_type">النشاط</label>
            <select id="activity_type" name="activity_type" class="input">
                <option value="">الكل</option>
                @foreach ($activities as $value => $label)
                    <option value="{{ $value }}" @selected($filters['activity_type'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
        <input type="hidden" name="dir" value="{{ $filters['dir'] }}">
        <div class="filters-actions">
            <button type="submit" class="btn btn-primary">تطبيق</button>
            <a href="{{ route('admin.portal-orders.index') }}" class="btn">مسح</a>
        </div>
    </form>

    <div class="card" style="padding-top: var(--space-3);">
        <h3 style="margin:0 0 var(--space-3);">القائمة ({{ $orders->total() }})</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="{{ $isSorted('order_number') ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('order_number') }}">الرقم <span class="sort-ind">{{ $sortIndicator('order_number') }}</span></a>
                        </th>
                        <th>العميل</th>
                        <th>الهاتف</th>
                        <th class="{{ $isSorted('title') ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('title') }}">العنوان <span class="sort-ind">{{ $sortIndicator('title') }}</span></a>
                        </th>
                        <th>النشاط</th>
                        <th>الكمية</th>
                        <th class="{{ $isSorted('stage') ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('stage') }}">المرحلة <span class="sort-ind">{{ $sortIndicator('stage') }}</span></a>
                        </th>
                        <th class="{{ $isSorted('created_at') ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('created_at') }}">تاريخ الإرسال <span class="sort-ind">{{ $sortIndicator('created_at') }}</span></a>
                        </th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td data-label="الرقم">
                                <a href="{{ route('admin.orders.show', $order) }}" class="row-link">{{ $order->order_number }}</a>
                            </td>
                            <td data-label="العميل">{{ $order->customer?->name ?? '—' }}</td>
                            <td data-label="الهاتف" dir="ltr" style="text-align:right;"><code>{{ $order->customer?->phone ?? '—' }}</code></td>
                            <td data-label="العنوان">
                                {{ $order->title }}
                                @if ($order->item)
                                    <div style="font-size:11.5px;color:var(--muted);">{{ $order->item->name }}</div>
                                @endif
                            </td>
                            <td data-label="النشاط">{{ $order->activityLabel() }}</td>
                            <td data-label="الكمية">
                                {{ number_format($order->quantity) }}
                                @if ($order->area_sqm)
                                    <span style="color:var(--muted);font-size:12px;">({{ $order->area_sqm }} م²)</span>
                                @endif
                            </td>
                            <td data-label="المرحلة">
                                <span class="badge {{ (int) $order->stage === 1 ? 'b-m' : 'b-c' }}">
                                    {{ $order->stage }}. {{ $order->stageName() }}
                                </span>
                            </td>
                            <td data-label="تاريخ الإرسال" style="white-space:nowrap;font-size:12.5px;color:var(--muted);">
                                {{ $order->created_at?->format('Y-m-d H:i') }}
                            </td>
                            <td class="td-actions" data-label="">
                                <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-icon" title="عرض" aria-label="عرض">
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align:center;padding:28px;color:var(--muted);">
                                لا توجد طلبات واردة من بوابة العملاء حتى الآن.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:var(--space-3);">{{ $orders->links() }}</div>
    </div>
    </div>
@endsection
