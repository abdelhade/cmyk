@extends('layouts.app')

@section('title', 'التقارير المالية والتشغيلية')

@section('content')
    <div class="page-head">
        <div>
            <h1>التقارير</h1>
            <p>ملخص مالي وتشغيلي في شاشة واحدة</p>
        </div>
        <button type="button" class="btn btn-primary" onclick="window.print()">طباعة / تصدير PDF</button>
    </div>

    <form method="GET" action="{{ route('admin.reports.index') }}" class="filters-bar">
        <div class="field field-grow">
            <label for="q">بحث في التقارير</label>
            <input type="search" id="q" name="q" class="input" value="{{ $filters['q'] ?? '' }}" placeholder="حساب / مرحلة / كود">
        </div>
        <div class="filters-actions">
            <button type="submit" class="btn btn-primary">تطبيق</button>
            <a href="{{ route('admin.reports.index') }}" class="btn">مسح</a>
        </div>
    </form>

    <div class="kpi-grid">
        <div class="kpi"><small>إجمالي الإيرادات</small><strong style="color:var(--emerald);">{{ number_format($totalRevenues, 2) }} ج.م</strong></div>
        <div class="kpi"><small>إجمالي المصروفات</small><strong style="color:var(--rose);">{{ number_format($totalExpenses, 2) }} ج.م</strong></div>
        <div class="kpi"><small>صافي النتيجة (ربح / خسارة)</small><strong style="color:{{ $netIncome >= 0 ? 'var(--cyan)' : 'var(--rose)' }};">{{ number_format($netIncome, 2) }} ج.م</strong></div>
        <div class="kpi"><small>السيولة (الصناديق والبنوك)</small><strong>{{ number_format($cashAndBanks, 2) }} ج.م</strong></div>
    </div>

    <div class="grid-2">
        <div class="card" id="orders-report">
            <h3>تقرير مراحل الأوردرات والهالك والتشغيل الخارجي</h3>
            <p style="margin-top:0; font-size:13px; color:var(--muted);">
                إجمالي التشغيل الخارجي (Outsource): <strong>{{ number_format($outsourceTotal, 2) }} ج.م</strong>
                · متوسط الهالك المسجل: <strong>{{ $avgWastage }}%</strong>
            </p>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>المرحلة</th><th>عدد الأوردرات</th><th>إجمالي القيمة</th></tr></thead>
                    <tbody>
                        @foreach ($stageBreakdown as $row)
                            <tr>
                                <td><strong>{{ $row['stage'] }}. {{ $row['name'] }}</strong></td>
                                <td>{{ $row['count'] }}</td>
                                <td>{{ number_format($row['total'], 2) }} ج.م</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h3>ملخص الذمم والأرصدة</h3>
            <table>
                <tbody>
                    <tr><td>إجمالي ذمم العملاء المستحقة</td><td><strong style="color:var(--cyan);">{{ number_format($customersReceivable, 2) }} ج.م</strong></td></tr>
                    <tr><td>إجمالي التزامات الموردين</td><td><strong style="color:var(--rose);">{{ number_format($suppliersPayable, 2) }} ج.م</strong></td></tr>
                    <tr><td>أرصدة الصناديق والبنوك</td><td><strong style="color:var(--emerald);">{{ number_format($cashAndBanks, 2) }} ج.م</strong></td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card" id="trial-balance">
        <h3>ميزان المراجعة المصغر (من شجرة الحسابات)</h3>
        <div class="table-wrap">
            <table>
                <thead><tr><th>الكود</th><th>الحساب</th><th>النوع</th><th>مدين</th><th>دائن</th></tr></thead>
                <tbody>
                    @php $sumDebit = 0; $sumCredit = 0; @endphp
                    @foreach ($leafAccounts as $acc)
                        @php
                            $bal = $acc->balance();
                            $isDebit = ($acc->isDebitNormal() && $bal >= 0) || (! $acc->isDebitNormal() && $bal < 0);
                            $absBal = abs($bal);
                            if ($isDebit) $sumDebit += $absBal; else $sumCredit += $absBal;
                        @endphp
                        @if ($absBal > 0)
                            <tr>
                                <td><code>{{ $acc->code }}</code></td>
                                <td>{{ $acc->name }}</td>
                                <td>{{ $acc->typeLabel() }}</td>
                                <td>{{ $isDebit ? number_format($absBal, 2) : '—' }}</td>
                                <td>{{ ! $isDebit ? number_format($absBal, 2) : '—' }}</td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background:#f8fafc; font-weight:800;">
                        <td colspan="3">الإجمالي</td>
                        <td>{{ number_format($sumDebit, 2) }} ج.م</td>
                        <td>{{ number_format($sumCredit, 2) }} ج.م</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
@endsection
