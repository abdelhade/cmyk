@extends('layouts.app')

@section('title', 'فواتير البيع')

@section('content')
    <div class="page-head">
        <div>
            <h1>فواتير البيع</h1>
            <p>الطلبات المكتملة والمفوترة</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.orders.index') }}" class="btn">الطلبات</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.sales-invoices.index') }}" class="filters-bar">
        <div class="field field-grow">
            <label for="q">بحث</label>
            <input type="search" id="q" name="q" class="input" value="{{ $filters['q'] }}" placeholder="رقم / عنوان / عميل">
        </div>
        <div class="filters-actions">
            <button type="submit" class="btn btn-primary">تطبيق</button>
            <a href="{{ route('admin.sales-invoices.index') }}" class="btn">مسح</a>
        </div>
    </form>

    <div class="card" style="padding-top: var(--space-3);">
        <h3 style="margin:0 0 var(--space-3);">القائمة ({{ $orders->total() }})</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>رقم الطلب</th><th>العميل</th><th>العنوان</th><th>الإجمالي</th><th></th></tr></thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td data-label="رقم الطلب"><a href="{{ route('admin.orders.show', $order) }}" class="row-link">{{ $order->order_number }}</a></td>
                            <td data-label="العميل">{{ $order->customer?->name ?? '—' }}</td>
                            <td data-label="العنوان">{{ $order->title }}</td>
                            <td data-label="الإجمالي"><strong>{{ number_format($order->effectiveTotal(), 2) }} ج.م</strong></td>
                            <td class="td-actions" data-label="">
                                <a href="{{ route('admin.orders.invoice-print', $order) }}" class="btn btn-primary" target="_blank">طباعة</a>
                                <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-icon" title="عرض" aria-label="عرض">
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="text-align:center;padding:28px;color:var(--muted);">لا توجد فواتير بيع.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:var(--space-3);">{{ $orders->links() }}</div>
    </div>
@endsection
