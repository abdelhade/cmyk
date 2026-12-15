<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>فاتورة مبيعات — {{ $order->invoice_number }} | {{ $company['company_name'] }}</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; margin: 28px; color: #0f172a; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #0f172a; padding-bottom: 14px; margin-bottom: 18px; }
        .party-box { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 14px; margin-bottom: 16px; font-size: 13.5px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 13.5px; }
        th, td { border: 1px solid #cbd5e1; padding: 9px 10px; text-align: right; }
        th { background: #f1f5f9; }
        .totals { width: 320px; margin-right: auto; margin-top: 16px; }
        .totals td { font-weight: 700; }
        .actions { margin-bottom: 16px; display: flex; gap: 8px; }
        @media print { .actions { display: none; } body { margin: 16px; } }
    </style>
</head>
<body>
    <div class="actions">
        <button onclick="window.print()" style="padding:8px 16px; font-weight:bold; cursor:pointer;">طباعة الفاتورة / PDF</button>
        <button onclick="window.close(); history.back();" style="padding:8px 14px; cursor:pointer;">رجوع</button>
    </div>

    <div class="head">
        <div>
            <h1 style="margin:0; font-size:24px;">{{ $company['company_name'] }} — فاتورة مبيعات</h1>
            @if (! empty($company['company_phone']) || ! empty($company['company_address']))
                <p style="margin:4px 0 0; color:#475569; font-size:13px;">
                    {{ trim(implode(' · ', array_filter([$company['company_phone'], $company['company_address']]))) }}
                </p>
            @endif
        </div>
        <div style="text-align:left;">
            <div style="font-size:19px; font-weight:800;">{{ $order->invoice_number }}</div>
            <div style="font-size:13px; color:#475569;">تاريخ الفاتورة: {{ $order->invoiced_at?->format('Y-m-d') ?? now()->format('Y-m-d') }}</div>
            <div style="font-size:13px; color:#475569;">أمر شغل: {{ $order->order_number }}</div>
        </div>
    </div>

    <div class="party-box">
        <div>
            <div><strong>العميل:</strong> {{ $order->customer?->name ?? '—' }}</div>
            <div><strong>الهاتف:</strong> {{ $order->customer?->phone ?? '—' }}</div>
            <div><strong>الرقم الضريبي:</strong> {{ $order->customer?->tax_number ?? '—' }}</div>
        </div>
        <div>
            <div><strong>شروط الدفع:</strong> {{ $order->customer?->payment_terms ?? '—' }}</div>
            <div><strong>النشاط:</strong> {{ $order->activityLabel() }}</div>
            <div><strong>عنوان التسليم:</strong> {{ $order->delivery_address ?: ($order->customer?->address ?? '—') }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>البيان</th>
                <th>الكمية / المقاس</th>
                <th>الإجمالي (ج.م)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td>
                    <strong>{{ $order->title }}</strong>
                    @if ($order->item)
                        <div style="font-size:12px; color:#475569;">{{ $order->item->name }}</div>
                    @endif
                </td>
                <td>
                    {{ number_format($order->quantity) }}
                    @if ($order->area_sqm)
                        ({{ $order->width_m }}×{{ $order->height_m }} م = {{ $order->area_sqm }} م²)
                    @endif
                </td>
                <td>{{ number_format($basePrice(), 2) }}</td>
            </tr>
            @foreach ($order->changeRequests->where('status', 'approved')->values() as $idx => $cr)
                <tr>
                    <td>{{ $idx + 2 }}</td>
                    <td>أمر تغيير معتمد: {{ $cr->description }}</td>
                    <td>—</td>
                    <td>{{ number_format((float) $cr->extra_cost, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tbody>
            <tr>
                <th>إجمالي الفاتورة</th>
                <td>{{ number_format($order->effectiveTotal(), 2) }} ج.م</td>
            </tr>
            <tr>
                <th>المدفوع مقدماً</th>
                <td>{{ number_format((float) $order->down_payment_paid, 2) }} ج.م</td>
            </tr>
            <tr style="background:#f1f5f9;">
                <th>المتبقي المستحق</th>
                <td>{{ number_format($remainingAmount(), 2) }} ج.م</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
