@extends('layouts.app')

@section('title', 'أوامر الشراء')

@section('content')
    @php
        $sortUrl = function (string $column) use ($filters) {
            $nextDir = ($filters['sort'] === $column && $filters['dir'] === 'asc') ? 'desc' : 'asc';

            return route('admin.po.index', array_filter([
                'q' => $filters['q'] ?: null,
                'status' => $filters['status'] ?: null,
                'supplier_id' => $filters['supplier_id'] ?: null,
                'sort' => $column,
                'dir' => $nextDir,
            ]));
        };
    @endphp

    <div class="page-head">
        <div>
            <h1>أوامر الشراء</h1>
            <p>طلب شراء ← استلام ← فاتورة ← سداد</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.po.create') }}" class="btn-add" title="طلب شراء جديد" aria-label="طلب شراء جديد">+</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.po.index') }}" class="filters-bar">
        <div class="field field-grow">
            <label for="q">بحث</label>
            <input type="search" id="q" name="q" class="input" value="{{ $filters['q'] }}" placeholder="رقم PO / المورد / ملاحظات">
        </div>
        <div class="field">
            <label for="supplier_id">المورد</label>
            <select id="supplier_id" name="supplier_id" class="input">
                <option value="">الكل</option>
                @foreach ($suppliers as $sup)
                    <option value="{{ $sup->id }}" @selected($filters['supplier_id'] == $sup->id)>{{ $sup->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="status">الحالة</label>
            <select id="status" name="status" class="input">
                <option value="">الكل</option>
                @foreach (['ordered' => 'طلب شراء', 'received' => 'تم الاستلام', 'invoiced' => 'فاتورة مورد', 'paid' => 'تم السداد'] as $value => $label)
                    <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
        <input type="hidden" name="dir" value="{{ $filters['dir'] }}">
        <div class="filters-actions">
            <button type="submit" class="btn btn-primary">تطبيق</button>
            <a href="{{ route('admin.po.index') }}" class="btn">مسح</a>
        </div>
    </form>

    <div class="card" style="padding-top: var(--space-3); padding-bottom: var(--space-2);">
        <h3 style="margin:0 0 var(--space-3);">القائمة ({{ $purchaseOrders->count() }})</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="{{ $filters['sort'] === 'po_number' ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('po_number') }}">رقم PO <span class="sort-ind">{{ $filters['sort'] === 'po_number' ? ($filters['dir'] === 'asc' ? '▲' : '▼') : '↕' }}</span></a>
                        </th>
                        <th>المورد</th>
                        <th>التفاصيل</th>
                        <th class="{{ $filters['sort'] === 'total_amount' ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('total_amount') }}">المبلغ <span class="sort-ind">{{ $filters['sort'] === 'total_amount' ? ($filters['dir'] === 'asc' ? '▲' : '▼') : '↕' }}</span></a>
                        </th>
                        <th class="{{ $filters['sort'] === 'status' ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('status') }}">الحالة <span class="sort-ind">{{ $filters['sort'] === 'status' ? ($filters['dir'] === 'asc' ? '▲' : '▼') : '↕' }}</span></a>
                        </th>
                        <th>الخطوة التالية</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($purchaseOrders as $po)
                        <tr>
                            <td data-label="رقم PO"><strong>{{ $po->po_number }}</strong></td>
                            <td data-label="المورد">{{ $po->supplier->name }}</td>
                            <td data-label="التفاصيل">{{ $po->notes ?? '—' }}</td>
                            <td data-label="المبلغ">{{ number_format($po->total_amount, 2) }} ج.م</td>
                            <td data-label="الحالة"><span class="badge b-c">{{ $po->statusLabel() }}</span></td>
                            <td data-label="الخطوة التالية">
                                @if ($po->status !== 'paid')
                                    <form method="POST" action="{{ route('admin.po.advance', $po) }}" style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                                        @csrf
                                        @if ($po->status === 'invoiced')
                                            <select name="cash_account_id" class="input" style="max-width:165px; padding:5px 8px; font-size:12px;">
                                                @foreach ($cashAccounts as $acc)
                                                    <option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }}</option>
                                                @endforeach
                                            </select>
                                        @endif
                                        <button type="submit" class="btn btn-emerald">
                                            {{ $po->status === 'ordered' ? 'إذن استلام ◄' : ($po->status === 'received' ? 'فاتورة مورد ◄' : 'سداد ◄') }}
                                        </button>
                                    </form>
                                @else
                                    <span class="badge b-g">مكتمل</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="text-align:center;padding:28px;color:var(--muted);">لا توجد أوامر شراء مطابقة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($outsourceJobs->isNotEmpty())
        <div class="card">
            <h3>مهام التشغيل الخارجي</h3>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>أمر الشغل</th><th>المورد</th><th>المهمة</th><th>التكلفة</th></tr></thead>
                    <tbody>
                        @foreach ($outsourceJobs as $job)
                            <tr>
                                <td data-label="أمر الشغل"><a href="{{ route('admin.orders.show', $job->order) }}" class="row-link">{{ $job->order->order_number }}</a></td>
                                <td data-label="المورد">{{ $job->supplier->name }}</td>
                                <td data-label="المهمة">{{ $job->task_name }}</td>
                                <td data-label="التكلفة">{{ number_format($job->cost, 2) }} ج.م</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
