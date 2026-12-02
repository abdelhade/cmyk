@extends('layouts.app')

@section('title', 'الموردين والمشتريات والتشغيل الخارجي')

@section('content')
    <div class="page-head">
        <div>
            <h1>الموردين والمشتريات والتشغيل الخارجي (Outsource)</h1>
            <p>دورة المشتريات: طلب شراء (PO) ← إذن استلام مخزني ← فاتورة مورد ← سداد</p>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <h3>إضافة مورد (خامات أو خدمات خارجية)</h3>
            <form method="POST" action="{{ route('admin.suppliers.store') }}">
                @csrf
                <div class="grid-2">
                    <div class="field"><label>اسم المورد *</label><input type="text" name="name" class="input" required></div>
                    <div class="field">
                        <label>نوع المورد</label>
                        <select name="type" class="input">
                            <option value="material">مورد خامات (ورق / أحبار / يفط)</option>
                            <option value="outsource">تشغيل خارجي (تكسير / سلوفان / قص...)</option>
                        </select>
                    </div>
                    <div class="field"><label>الهاتف</label><input type="text" name="phone" class="input"></div>
                    <div class="field"><label>التخصص</label><input type="text" name="specialty" class="input" placeholder="ورق كوشيه / تكسير وسلوفان"></div>
                </div>
                <button type="submit" class="btn btn-primary">حفظ المورد</button>
            </form>
        </div>

        <div class="card">
            <h3>إنشاء طلب شراء (PO)</h3>
            <form method="POST" action="{{ route('admin.po.store') }}">
                @csrf
                <div class="grid-2">
                    <div class="field">
                        <label>المورد *</label>
                        <select name="supplier_id" class="input" required>
                            @foreach ($suppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->name }} ({{ $sup->typeLabel() }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field"><label>الإجمالي (ج.م) *</label><input type="number" step="0.01" name="total_amount" class="input" required></div>
                </div>
                <div class="field"><label>ملاحظات / بنود الشراء</label><input type="text" name="notes" class="input" placeholder="30 رزمة ورق + أحبار"></div>
                <button type="submit" class="btn btn-cyan">إصدار طلب شراء</button>
            </form>
        </div>
    </div>

    <div class="card">
        <h3>أوامر الشراء (PO) ودورة الاستلام والسداد</h3>
        <div class="table-wrap">
            <table>
                <thead><tr><th>رقم PO</th><th>المورد</th><th>التفاصيل</th><th>المبلغ</th><th>الحالة الحالية</th><th>الخطوة التالية</th></tr></thead>
                <tbody>
                    @foreach ($purchaseOrders as $po)
                        <tr>
                            <td><strong>{{ $po->po_number }}</strong></td>
                            <td>{{ $po->supplier->name }}</td>
                            <td>{{ $po->notes }}</td>
                            <td>{{ number_format($po->total_amount, 2) }} ج.م</td>
                            <td><span class="badge b-c">{{ $po->statusLabel() }}</span></td>
                            <td>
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
                                            {{ $po->status === 'ordered' ? 'إذن استلام مخزني ◄' : ($po->status === 'received' ? 'تسجيل فاتورة مورد ◄' : 'تسجيل سداد ◄') }}
                                        </button>
                                    </form>
                                @else
                                    <span class="badge b-g">مكتمل</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <h3>أرصدة الموردين</h3>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>حساب الشجرة</th><th>المورد</th><th>النوع</th><th>التخصص</th><th>الرصيد المستحق للمورد</th></tr></thead>
                    <tbody>
                        @foreach ($suppliers as $sup)
                            <tr>
                                <td><code>{{ $sup->account?->code ?? '—' }}</code></td>
                                <td><strong>{{ $sup->name }}</strong></td>
                                <td>{{ $sup->typeLabel() }}</td>
                                <td>{{ $sup->specialty ?? '—' }}</td>
                                <td><strong>{{ number_format($sup->currentBalance(), 2) }} ج.م</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h3>مهام التشغيل الخارجي (Outsource)</h3>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>أمر الشغل</th><th>المورد</th><th>المهمة</th><th>التكلفة</th></tr></thead>
                    <tbody>
                        @foreach ($outsourceJobs as $job)
                            <tr>
                                <td><a href="{{ route('admin.orders.show', $job->order) }}">{{ $job->order->order_number }}</a></td>
                                <td>{{ $job->supplier->name }}</td>
                                <td>{{ $job->task_name }}</td>
                                <td>{{ number_format($job->cost, 2) }} ج.م</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
