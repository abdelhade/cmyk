@extends('layouts.app')

@section('title', 'فواتير الشراء')

@section('content')
    <div class="page-head">
        <div>
            <h1>فواتير الشراء</h1>
            <p>أوامر الشراء المفوترة / المسددة</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.po.index') }}" class="btn">أوامر الشراء</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.purchase-invoices.index') }}" class="filters-bar">
        <div class="field field-grow">
            <label for="q">بحث</label>
            <input type="search" id="q" name="q" class="input" value="{{ $filters['q'] }}" placeholder="رقم PO / مورد">
        </div>
        <div class="field">
            <label for="status">الحالة</label>
            <select id="status" name="status" class="input">
                <option value="">الكل</option>
                <option value="invoiced" @selected($filters['status'] === 'invoiced')>مفوتر</option>
                <option value="paid" @selected($filters['status'] === 'paid')>مسدد</option>
            </select>
        </div>
        <div class="filters-actions">
            <button type="submit" class="btn btn-primary">تطبيق</button>
            <a href="{{ route('admin.purchase-invoices.index') }}" class="btn">مسح</a>
        </div>
    </form>

    <div class="card" style="padding-top: var(--space-3);">
        <h3 style="margin:0 0 var(--space-3);">القائمة ({{ $purchaseOrders->total() }})</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>رقم PO</th><th>المورد</th><th>المبلغ</th><th>الحالة</th><th>تاريخ الفاتورة</th></tr></thead>
                <tbody>
                    @forelse ($purchaseOrders as $po)
                        <tr>
                            <td data-label="رقم PO"><strong>{{ $po->po_number }}</strong></td>
                            <td data-label="المورد">{{ $po->supplier->name }}</td>
                            <td data-label="المبلغ">{{ number_format($po->total_amount, 2) }} ج.م</td>
                            <td data-label="الحالة"><span class="badge {{ $po->status === 'paid' ? 'b-g' : 'b-c' }}">{{ $po->statusLabel() }}</span></td>
                            <td data-label="تاريخ الفاتورة">{{ optional($po->invoiced_at)->format('Y-m-d') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="text-align:center;padding:28px;color:var(--muted);">لا توجد فواتير شراء.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:var(--space-3);">{{ $purchaseOrders->links() }}</div>
    </div>
@endsection
