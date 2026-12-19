<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>كشف حساب — {{ $account->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f1f5f9;
            --surface: #ffffff;
            --subtle: #f8fafc;
            --text: #0f172a;
            --muted: #64748b;
            --border: #e2e8f0;
            --cyan: #0284c7;
            --emerald: #059669;
            --rose: #e11d48;
            --space-3: 16px;
            --space-4: 22px;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Cairo', 'Segoe UI', Tahoma, Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
            font-size: 14px;
            line-height: 1.65;
        }

        .cmyk-bar {
            height: 5px;
            background: linear-gradient(to left, #00aeef 0% 25%, #ec008c 25% 50%, #facc15 50% 75%, #0f172a 75% 100%);
        }
        .header {
            background: #0f172a;
            color: #fff;
            padding: 14px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
        }
        .header-brand { font-size: 20px; font-weight: 900; letter-spacing: 1px; }
        .header-label { font-size: 12px; color: #94a3b8; }
        .print-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 9px;
            border: 1px solid rgba(255,255,255,0.2);
            background: rgba(255,255,255,0.08);
            color: #fff;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.15s;
        }
        .print-btn:hover { background: rgba(255,255,255,0.18); }

        .main {
            max-width: 1100px;
            margin: 0 auto;
            padding: 28px 24px 60px;
        }
        .stmt-header {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 22px 24px;
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
        }
        .stmt-title h1 { margin: 0; font-size: 22px; font-weight: 800; }
        .stmt-title p { margin: 6px 0 0; font-size: 13px; color: var(--muted); }
        .stmt-meta {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px 24px;
        }
        .stmt-meta-item p:first-child { margin: 0; font-size: 11px; color: var(--muted); font-weight: 700; }
        .stmt-meta-item p:last-child { margin: 3px 0 0; font-weight: 800; font-size: 15px; }

        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: var(--space-4);
            margin-bottom: 20px;
        }
        .card h2 { margin: 0 0 16px; font-size: 16px; font-weight: 800; }

        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        th, td { padding: 11px 14px; text-align: right; border-bottom: 1px solid var(--border); vertical-align: middle; }
        th { background: var(--subtle); font-weight: 800; color: var(--muted); font-size: 12px; white-space: nowrap; }
        tr:last-child td { border-bottom: none; }
        tfoot tr { background: var(--subtle); }
        tfoot td { font-weight: 700; }

        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 800;
        }
        .b-g { background: #d1fae5; color: #065f46; }
        .b-r { background: #ffe4e6; color: #9f1239; }
        .b-c { background: #e0f2fe; color: #0369a1; }
        .b-a { background: #fef3c7; color: #92400e; }

        .stage-cell { min-width: 170px; }
        .stage-progress {
            margin-top: 6px;
            height: 5px;
            width: 100%;
            max-width: 180px;
            background: #e2e8f0;
            border-radius: 999px;
            overflow: hidden;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .stage-progress-fill {
            height: 100%;
            border-radius: 999px;
            background: var(--cyan);
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .stage-progress-fill.is-done { background: var(--emerald); }
        .stage-progress-fill.is-early { background: #d97706; }

        .footer-note {
            margin-top: 32px;
            text-align: center;
            font-size: 12px;
            color: var(--muted);
        }

        @media print {
            .print-btn, .header { display: none; }
            .cmyk-bar { display: block; }
            body { background: #fff; }
            .main { padding: 10px; }
            .card, .stmt-header { box-shadow: none; border: 1px solid #ddd; }
        }
        @media (max-width: 640px) {
            .stmt-header { flex-direction: column; }
            .stmt-meta { grid-template-columns: 1fr; }
            th, td { padding: 9px 10px; }
        }
    </style>
</head>
<body>

<div class="cmyk-bar"></div>

<div class="header">
    <div>
        <div class="header-brand">CMYK</div>
        <div class="header-label">كشف حساب — {{ $account->categoryLabel() }}</div>
    </div>
    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
        <button type="button" class="print-btn" id="btnDirectPdf" onclick="downloadStatementPdf(this)">
            <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <span>تنزيل PDF</span>
        </button>
        <button type="button" class="print-btn" onclick="window.print()">
            <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a1 1 0 001-1v-4H8v4a1 1 0 001 1zm1-9V5a1 1 0 00-1-1H9a1 1 0 00-1 1v3h8z"/>
            </svg>
            طباعة / PDF
        </button>
    </div>
</div>

<div class="main" id="statementPdfContent">

    {{-- رأس الكشف --}}
    <div class="stmt-header">
        <div class="stmt-title">
            <h1>{{ $account->name }}</h1>
            <p>
                كود الحساب: <strong>{{ $account->code }}</strong> ·
                التصنيف: {{ $account->categoryLabel() }} ·
                النوع: {{ $account->typeLabel() }}
                @if ($account->parent)
                    · الحساب الرئيسي: {{ $account->parent->name }}
                @endif
            </p>
        </div>
        <div class="stmt-meta">
            <div class="stmt-meta-item">
                <p>الرصيد الحالي</p>
                <p style="color: {{ $balance >= 0 ? 'var(--emerald)' : 'var(--rose)' }}; font-size:19px;">
                    {{ number_format($balance, 2) }} ج.م
                </p>
            </div>
            <div class="stmt-meta-item">
                <p>الحالة</p>
                <p>
                    @if ($account->is_active)
                        <span class="badge b-g">نشط</span>
                    @else
                        <span class="badge b-r">موقوف</span>
                    @endif
                </p>
            </div>
            <div class="stmt-meta-item">
                <p>عدد الحركات</p>
                <p>{{ $ledgerRows->count() }}</p>
            </div>
            <div class="stmt-meta-item">
                <p>تاريخ الإصدار</p>
                <p style="font-size:13px;">{{ $generatedAt }}</p>
            </div>
        </div>
    </div>

    {{-- جدول الحركات --}}
    <div class="card">
        <h2>تفاصيل الحركات المحاسبية</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>التاريخ</th>
                        <th>رقم القيد</th>
                        <th>البيان</th>
                        <th>مرجع</th>
                        <th>مدين</th>
                        <th>دائن</th>
                        <th>الرصيد</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ledgerRows as $i => $row)
                        @php
                            $line  = $row['line'];
                            $entry = $row['entry'];
                            $run   = $row['running'];
                        @endphp
                        <tr>
                            <td style="color:var(--muted);font-size:12px;">{{ $i + 1 }}</td>
                            <td style="white-space:nowrap;">{{ $entry?->entry_date }}</td>
                            <td><code style="font-size:12px;">{{ $entry?->entry_number }}</code></td>
                            <td>{{ $entry?->description }}</td>
                            <td style="color:var(--muted);font-size:13px;">{{ $entry?->reference ?? '—' }}</td>
                            <td style="color:{{ $line->debit > 0 ? 'var(--rose)' : 'var(--muted)' }}; font-weight: {{ $line->debit > 0 ? '700' : '400' }};">
                                {{ $line->debit > 0 ? number_format($line->debit, 2) . ' ج.م' : '—' }}
                            </td>
                            <td style="color:{{ $line->credit > 0 ? 'var(--emerald)' : 'var(--muted)' }}; font-weight: {{ $line->credit > 0 ? '700' : '400' }};">
                                {{ $line->credit > 0 ? number_format($line->credit, 2) . ' ج.م' : '—' }}
                            </td>
                            <td>
                                <strong style="color: {{ $run >= 0 ? 'inherit' : 'var(--rose)' }}">
                                    {{ number_format($run, 2) }} ج.م
                                </strong>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align:center;padding:32px;color:var(--muted);">
                                لا توجد حركات مسجلة لهذا الحساب.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($ledgerRows->count() > 0)
                    <tfoot>
                        <tr>
                            <td colspan="5">الرصيد الختامي</td>
                            <td colspan="3">
                                <strong style="font-size:15px; color: {{ $balance >= 0 ? 'var(--emerald)' : 'var(--rose)' }}">
                                    {{ number_format($balance, 2) }} ج.م
                                </strong>
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    {{-- الطلبات ومراحلها (لحسابات العملاء فقط) --}}
    @if ($account->customer)
        <div class="card">
            <h2>الطلبات ومراحلها ({{ $orders->count() }})</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>رقم الطلب</th>
                            <th>الطلب</th>
                            <th>الكمية</th>
                            <th>الإجمالي</th>
                            <th>المرحلة الحالية</th>
                            <th>التاريخ</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $i => $order)
                            @php
                                $stage = (int) $order->stage;
                                $stagePercent = min(100, max(0, (int) round(($stage / 9) * 100)));
                                $stageBadgeClass = $stage >= 9 ? 'b-g' : ($stage >= 5 ? 'b-c' : 'b-a');
                                $stageFillClass = $stage >= 9 ? 'is-done' : ($stage >= 5 ? '' : 'is-early');
                            @endphp
                            <tr>
                                <td style="color:var(--muted);font-size:12px;">{{ $i + 1 }}</td>
                                <td><code style="font-size:12px;">{{ $order->order_number }}</code></td>
                                <td>
                                    <div style="font-weight:700;">{{ $order->title }}</div>
                                    <div style="font-size:12px;color:var(--muted);">{{ $order->activityLabel() }}</div>
                                </td>
                                <td>{{ number_format((float) $order->quantity, 0) }}</td>
                                <td style="white-space:nowrap;font-weight:700;">{{ number_format($order->effectiveTotal(), 2) }} ج.م</td>
                                <td class="stage-cell">
                                    <span class="badge {{ $stageBadgeClass }}">{{ $stage }}/9 — {{ $order->stageName() }}</span>
                                    <div class="stage-progress" aria-hidden="true">
                                        <div class="stage-progress-fill {{ $stageFillClass }}" style="width: {{ $stagePercent }}%;"></div>
                                    </div>
                                </td>
                                <td style="white-space:nowrap;color:var(--muted);font-size:13px;">{{ $order->created_at?->format('Y-m-d') ?? '—' }}</td>
                                <td style="white-space:nowrap;">
                                    @php
                                        $trackToken = \App\Http\Controllers\PortalController::trackToken(
                                            $order->order_number,
                                            (string) $account->customer->phone
                                        );
                                    @endphp
                                    <a href="{{ route('portal.orders.show', $order) }}?t={{ $trackToken }}"
                                       target="_blank"
                                       title="تتبع الطلب"
                                       style="display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; border-radius:8px; background:var(--cyan); color:#fff; text-decoration:none; flex-shrink:0;">
                                        <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <circle cx="11" cy="11" r="8"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35"/>
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align:center;padding:32px;color:var(--muted);">
                                    لا توجد طلبات مسجلة لهذا العميل.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <p class="footer-note">
        هذا الكشف صادر تلقائياً من نظام CMYK ERP بتاريخ {{ $generatedAt }} · للاستفسار تواصل مع إدارة المطبعة
    </p>

</div>
<script src="https://cdn.jsdelivr.net/npm/html2pdf.js@0.10.2/dist/html2pdf.bundle.min.js"></script>
<script>
    async function downloadStatementPdf(btn) {
        const el = document.getElementById('statementPdfContent');
        const label = btn?.querySelector('span');
        const origText = label ? label.textContent : '';
        if (btn) {
            btn.disabled = true;
            if (label) label.textContent = 'جاري التجهيز…';
        }

        const notifyParent = (status) => {
            if (window.parent && window.parent !== window) {
                window.parent.postMessage({ type: 'cmyk-statement-pdf', status }, window.location.origin);
            }
        };

        try {
            if (document.fonts && document.fonts.ready) {
                await document.fonts.ready;
            }

            if (typeof html2pdf === 'undefined') {
                if (window.parent && window.parent !== window) {
                    notifyParent('fallback-print');
                } else {
                    window.print();
                }
                return;
            }

            const filename = @json('كشف-حساب-' . $account->code . '.pdf');
            await html2pdf()
                .set({
                    margin: [8, 8, 8, 8],
                    filename,
                    image: { type: 'jpeg', quality: 0.98 },
                    html2canvas: { scale: 2, useCORS: true, scrollY: 0, scrollX: 0 },
                    jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
                    pagebreak: { mode: ['avoid-all', 'css', 'legacy'] },
                })
                .from(el)
                .save();

            notifyParent('done');
        } catch (err) {
            notifyParent('error');
        } finally {
            if (btn) {
                btn.disabled = false;
                if (label) label.textContent = origText;
            }
        }
    }

    (function () {
        const params = new URLSearchParams(window.location.search);
        if (params.get('download') === '1') {
            window.addEventListener('load', () => {
                setTimeout(() => downloadStatementPdf(document.getElementById('btnDirectPdf')), 150);
            });
        } else if (params.get('print') === '1') {
            window.addEventListener('load', () => {
                setTimeout(() => window.print(), 200);
            });
        }
    })();
</script>
</body>
</html>
