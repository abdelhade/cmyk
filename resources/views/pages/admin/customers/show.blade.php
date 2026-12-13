@extends('layouts.app')

@section('title', 'كشف حساب العميل — ' . $customer->name)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $customer->name }} @if($customer->account) <small style="font-size:13px; color:var(--cyan);">({{ $customer->account->code }})</small> @endif</h1>
            <p>الحد الائتماني: {{ number_format($customer->credit_limit, 2) }} ج.م · الرصيد الحالي: <strong>{{ number_format($balance, 2) }} ج.م</strong>@if ($customer->category) · الفئة: {{ $customer->category->name }}@elseif ($customer->classification) · الفئة: {{ $customer->classification }}@endif</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.customers.edit', $customer) }}" class="btn">تعديل</a>
            <a href="{{ route('admin.customers.statement.print', $customer) }}" target="_blank" class="btn">طباعة / PDF</a>
            <a href="{{ route('admin.customers.index') }}" class="btn">كل العملاء</a>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.customers.ledger.store', $customer) }}">
            @csrf
            <div class="form-toolbar">
                <h2>تسجيل حركة مالية</h2>
                <div class="form-toolbar-actions">
                    <button type="submit" class="btn-main">ترحيل القيد</button>
                </div>
            </div>
            <div class="grid-2">
                <div class="field">
                    <label>نوع الحركة</label>
                    <select name="entry_type" class="input">
                        <option value="receipt">سند قبض (دائن)</option>
                        <option value="credit_note">إشعار خصم (دائن)</option>
                        <option value="return">مرتجع (دائن)</option>
                        <option value="invoice">فاتورة يدوية (مدين)</option>
                    </select>
                </div>
                <div class="field">
                    <label>الصندوق / البنك (لسند القبض)</label>
                    <select name="cash_account_id" class="input">
                        @foreach ($cashAccounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field"><label>المبلغ (ج.م)</label><input type="number" step="0.01" name="amount" class="input" required></div>
                <div class="field"><label>المرجع</label><input type="text" name="reference" class="input" placeholder="RCV-101"></div>
                <div class="field"><label>البيان</label><input type="text" name="description" class="input" required placeholder="سداد دفعة من الحساب"></div>
            </div>
        </form>
    </div>

    <div class="card">
        <h3>كشف الحساب التفصيلي</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>التاريخ</th><th>النوع</th><th>المرجع</th><th>البيان</th><th>مدين</th><th>دائن</th><th>الرصيد</th></tr></thead>
                <tbody>
                    @forelse ($ledgerRows() as ['entry' => $entry, 'running' => $running])
                        <tr>
                            <td data-label="التاريخ">{{ $entry->entry_date->format('Y-m-d') }}</td>
                            <td data-label="النوع">{{ $entry->typeLabel() }}</td>
                            <td data-label="المرجع">{{ $entry->reference }}</td>
                            <td data-label="البيان">{{ $entry->description }}</td>
                            <td data-label="مدين">{{ $entry->debit > 0 ? number_format($entry->debit, 2) : '—' }}</td>
                            <td data-label="دائن">{{ $entry->credit > 0 ? number_format($entry->credit, 2) : '—' }}</td>
                            <td data-label="الرصيد"><strong>{{ number_format($running, 2) }} ج.م</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="text-align:center;padding:24px;color:var(--muted);">لا توجد حركات بعد.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
