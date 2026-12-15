<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>أمر شغل للورشة — {{ $order->order_number }} | {{ $company['company_name'] }}</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; margin: 28px; color: #0f172a; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #0f172a; padding-bottom: 14px; margin-bottom: 18px; }
        .meta-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px 18px; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 14px; margin-bottom: 16px; font-size: 13.5px; }
        .meta-grid strong { display: block; font-size: 11.5px; color: #475569; margin-bottom: 2px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 13.5px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: right; }
        th { background: #f1f5f9; }
        .section-title { margin: 18px 0 6px; font-size: 15px; border-right: 4px solid #0284c7; padding-right: 8px; }
        .sign-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-top: 26px; }
        .sign-box { border: 1px dashed #94a3b8; border-radius: 6px; padding: 12px; min-height: 54px; font-size: 12.5px; color: #475569; }
        .actions { margin-bottom: 16px; display: flex; gap: 8px; }
        @media print { .actions { display: none; } body { margin: 16px; } }
    </style>
</head>
<body>
    <div class="actions">
        <button onclick="window.print()" style="padding:8px 16px; font-weight:bold; cursor:pointer;">طباعة أمر الشغل / PDF</button>
        <button onclick="window.close(); history.back();" style="padding:8px 14px; cursor:pointer;">رجوع</button>
    </div>

    <div class="head">
        <div>
            <h1 style="margin:0; font-size:22px;">{{ $company['company_name'] }} — بطاقة أمر شغل للورشة (Job Ticket)</h1>
            @if (! empty($company['company_phone']) || ! empty($company['company_address']))
                <p style="margin:4px 0 0; color:#475569; font-size:12.5px;">
                    {{ trim(implode(' · ', array_filter([$company['company_phone'], $company['company_address']]))) }}
                </p>
            @endif
        </div>
        <div style="text-align:left;">
            <div style="font-size:20px; font-weight:800;">{{ $order->order_number }}</div>
            <div style="font-size:12.5px; color:#475569;">المرحلة الحالية: {{ $order->stage }}. {{ $order->stageName() }}</div>
            <div style="font-size:12px; color:#475569;">تاريخ الطباعة: {{ now()->format('Y-m-d H:i') }}</div>
        </div>
    </div>

    <div class="meta-grid">
        <div><strong>عنوان الشغل</strong>{{ $order->title }}</div>
        <div><strong>العميل</strong>{{ $order->customer?->name ?? '—' }}</div>
        <div><strong>النشاط</strong>{{ $order->activityLabel() }}</div>
        <div><strong>الصنف</strong>{{ $order->item?->name ?? 'مواصفات خاصة' }}</div>
        <div><strong>الكمية المطلوبة</strong>{{ number_format($order->quantity) }}</div>
        <div><strong>المقاس / المساحة</strong>{{ $order->width_m && $order->height_m ? "{$order->width_m} × {$order->height_m} م ({$order->area_sqm} م²)" : '—' }}</div>
        <div><strong>نسبة الهالك المسموح</strong>{{ number_format((float) $order->wastage_percent, 2) }}%</div>
        <div><strong>حالة البروفة</strong>{{ $proofStatusLabel() }}</div>
        <div><strong>عنوان التسليم / التركيب</strong>{{ $order->delivery_address ?: '—' }}</div>
    </div>

    @if (! empty($order->attributes_json))
        <h3 class="section-title">المواصفات الفنية للتنفيذ</h3>
        <table>
            <tbody>
                @foreach ($order->attributes_json as $key => $val)
                    <tr>
                        <th style="width:220px;">{{ $key }}</th>
                        <td>{{ $val }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($order->notes || $order->proof_notes)
        <h3 class="section-title">ملاحظات التشغيل والبروفة</h3>
        <table>
            <tbody>
                @if ($order->notes)
                    <tr><th style="width:220px;">ملاحظات الطلب</th><td>{{ $order->notes }}</td></tr>
                @endif
                @if ($order->proof_notes)
                    <tr><th style="width:220px;">ملاحظات البروفة</th><td>{{ $order->proof_notes }}</td></tr>
                @endif
                @if ($order->design_file_name || $order->proof_file_name)
                    <tr>
                        <th>الملفات المرفقة</th>
                        <td>
                            @if ($order->design_file_name) التصميم: {{ $order->design_file_name }} @endif
                            @if ($order->design_file_name && $order->proof_file_name) · @endif
                            @if ($order->proof_file_name) البروفة: {{ $order->proof_file_name }} @endif
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    @endif

    @if ($order->materialIssues->isNotEmpty())
        <h3 class="section-title">خامات المخزون المصروفة للأمر</h3>
        <table>
            <thead>
                <tr><th>الصنف</th><th>الكمية المصروفة</th><th>ملاحظات</th></tr>
            </thead>
            <tbody>
                @foreach ($order->materialIssues as $issue)
                    <tr>
                        <td>{{ $issue->item?->name ?? '—' }}</td>
                        <td>{{ number_format((float) $issue->quantity, 3) }}</td>
                        <td>{{ $issue->notes ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($order->outsourceJobs->isNotEmpty())
        <h3 class="section-title">مهام التشغيل الخارجي (Outsource)</h3>
        <table>
            <thead>
                <tr><th>المورد</th><th>المهمة</th><th>ملاحظات</th></tr>
            </thead>
            <tbody>
                @foreach ($order->outsourceJobs as $job)
                    <tr>
                        <td>{{ $job->supplier?->name ?? '—' }}</td>
                        <td>{{ $job->task_name }}</td>
                        <td>{{ $job->notes ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="sign-grid">
        <div class="sign-box">مسؤول التصميم / التجهيز:</div>
        <div class="sign-box">مسؤول الطباعة / التشغيل:</div>
        <div class="sign-box">مسؤول التشطيب:</div>
        <div class="sign-box">فحص الجودة والتسليم:</div>
    </div>
</body>
</html>
