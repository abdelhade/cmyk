<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>كشف حساب عميل — {{ $customer->name }} | CMYK</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; margin: 28px; color: #0f172a; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #0f172a; padding-bottom: 14px; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; font-size: 13.5px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: right; }
        th { background: #f1f5f9; }
        .actions { margin-bottom: 16px; }
        @media print { .actions { display: none; } }
    </style>
</head>
<body>
    <div class="actions">
        <button onclick="window.print()" style="padding:8px 16px; font-weight:bold; cursor:pointer;">طباعة / حفظ كملف PDF</button>
        <button onclick="window.close(); history.back();" style="padding:8px 14px; cursor:pointer;">رجوع</button>
    </div>

    <div class="head">
        @php
            $companySettings = \App\Models\Setting::getMany([
                'company_name' => config('app.name', 'CMYK'),
                'company_phone' => '',
                'company_address' => '',
            ]);
        @endphp
        <div>
            <h1 style="margin:0; font-size:24px;">{{ $companySettings['company_name'] }} — كشف حساب عميل تفصيلي</h1>
            @if (! empty($companySettings['company_phone']) || ! empty($companySettings['company_address']))
                <p style="margin:4px 0 0; color:#475569; font-size:13px;">
                    {{ trim(implode(' · ', array_filter([$companySettings['company_phone'], $companySettings['company_address']]))) }}
                </p>
            @endif
            <p style="margin:6px 0 0;"><strong>العميل:</strong> {{ $customer->name }} | <strong>الرقم الضريبي:</strong> {{ $customer->tax_number ?? '—' }}</p>
            <p style="margin:4px 0 0;"><strong>شروط الدفع:</strong> {{ $customer->payment_terms }} | <strong>الحد الائتماني:</strong> {{ number_format($customer->credit_limit, 2) }} ج.م</p>
        </div>
        <div style="text-align:left;">
            <div><strong>تاريخ الطباعة:</strong> {{ now()->format('Y-m-d') }}</div>
            <div style="font-size:18px; margin-top:6px;"><strong>الرصيد المستحق: {{ number_format($balance, 2) }} ج.م</strong></div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>التاريخ</th>
                <th>نوع الحركة</th>
                <th>المرجع</th>
                <th>البيان</th>
                <th>مدين</th>
                <th>دائن</th>
                <th>الرصيد التراكمي</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($ledgerRows() as ['entry' => $entry, 'running' => $running])
                <tr>
                    <td>{{ $entry->entry_date->format('Y-m-d') }}</td>
                    <td>{{ $entry->typeLabel() }}</td>
                    <td>{{ $entry->reference }}</td>
                    <td>{{ $entry->description }}</td>
                    <td>{{ $entry->debit > 0 ? number_format($entry->debit, 2) : '—' }}</td>
                    <td>{{ $entry->credit > 0 ? number_format($entry->credit, 2) : '—' }}</td>
                    <td><strong>{{ number_format($running, 2) }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;">لا توجد حركات مالية مسجلة.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
