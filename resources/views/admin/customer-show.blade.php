@extends('layouts.app')

@section('title', 'كشف حساب العميل — ' . $customer->name)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $customer->name }} @if($customer->account) <small style="font-size:13px; color:var(--cyan);">({{ $customer->account->code }})</small> @endif</h1>
            <p>الحد الائتماني: {{ number_format($customer->credit_limit, 2) }} ج.م · الرصيد الحالي: <strong>{{ number_format($balance, 2) }} ج.م</strong></p>
        </div>
        <div style="display:flex; gap:8px;">
            <a href="{{ route('admin.customers.statement.print', $customer) }}" target="_blank" class="btn">طباعة / PDF كشف الحساب</a>
            <a href="{{ route('admin.customers.index') }}" class="btn">كل العملاء</a>
        </div>
    </div>

    <div class="card">
        <h3>تسجيل حركة مالية (سند قبض / إشعار خصم / مرتجع / فاتورة)</h3>
        <form method="POST" action="{{ route('admin.customers.ledger.store', $customer) }}" class="grid-3">
            @csrf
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
            <div style="display:flex; align-items:flex-end; margin-bottom:12px;">
                <button type="submit" class="btn btn-emerald" style="width:100%; justify-content:center;">ترحيل القيد</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h3>كشف الحساب التفصيلي</h3>
        <div class="table-wrap">
            <table>
                <thead><tr><th>التاريخ</th><th>النوع</th><th>المرجع</th><th>البيان</th><th>مدين</th><th>دائن</th><th>الرصيد</th></tr></thead>
                <tbody>
                    @php $running = 0; @endphp
                    @foreach ($ledgerEntries as $entry)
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
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
