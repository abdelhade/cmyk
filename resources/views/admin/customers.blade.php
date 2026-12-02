@extends('layouts.app')

@section('title', 'العملاء والحدود الائتمانية')

@section('content')
    <div class="page-head">
        <div>
            <h1>إدارة العملاء وكشوف الحسابات</h1>
            <p>البيانات الضريبية، شروط الدفع، قوائم الأسعار، والحدود الائتمانية</p>
        </div>
    </div>

    <div class="card">
        <h3>إضافة عميل جديد (مع إمكانية تفعيل حساب بوابة العميل)</h3>
        <form method="POST" action="{{ route('admin.customers.store') }}">
            @csrf
            <div class="grid-3">
                <div class="field"><label>اسم العميل *</label><input type="text" name="name" class="input" required></div>
                <div class="field"><label>الهاتف</label><input type="text" name="phone" class="input"></div>
                <div class="field"><label>الرقم الضريبي</label><input type="text" name="tax_number" class="input"></div>
                <div class="field"><label>شروط الدفع</label><input type="text" name="payment_terms" class="input" value="50% مقدم" required></div>
                <div class="field"><label>قائمة الأسعار</label><input type="text" name="price_list_name" class="input" value="قياسي" required></div>
                <div class="field"><label>الحد الائتماني (ج.م)</label><input type="number" step="0.01" name="credit_limit" class="input" value="20000" required></div>
                <div class="field"><label>الرصيد الافتتاحي (ج.م)</label><input type="number" step="0.01" name="opening_balance" class="input" value="0" required></div>
                <div class="field"><label>يوزر البوابة (اختياري)</label><input type="text" name="portal_username" class="input" placeholder="client_user"></div>
                <div class="field"><label>كلمة مرور البوابة</label><input type="password" name="portal_password" class="input" placeholder="••••••"></div>
            </div>
            <button type="submit" class="btn btn-cyan">حفظ العميل</button>
        </form>
    </div>

    <div class="card">
        <h3>قائمة العملاء</h3>
        <div class="table-wrap">
            <table>
                <thead><tr><th>حساب الشجرة</th><th>العميل</th><th>حساب البوابة</th><th>شروط الدفع</th><th>قائمة الأسعار</th><th>الحد الائتماني</th><th>الرصيد الحالي</th><th>كشف الحساب</th></tr></thead>
                <tbody>
                    @foreach ($customers as $c)
                        @php $bal = $c->currentBalance(); @endphp
                        <tr>
                            <td><code>{{ $c->account?->code ?? '—' }}</code></td>
                            <td><strong>{{ $c->name }}</strong></td>
                            <td>{{ $c->user?->username ?? '—' }}</td>
                            <td>{{ $c->payment_terms }}</td>
                            <td>{{ $c->price_list_name }}</td>
                            <td>{{ number_format($c->credit_limit, 2) }} ج.م</td>
                            <td>
                                <strong style="color:{{ $bal > $c->credit_limit ? 'var(--rose)' : 'var(--ink)' }};">{{ number_format($bal, 2) }} ج.م</strong>
                            </td>
                            <td><a href="{{ route('admin.customers.show', $c) }}" class="btn">كشف الحساب</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
