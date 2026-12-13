@extends('layouts.app')

@section('title', 'لوحة الإحصاءات')

@section('content')
    <style>
        .dash-hero {
            position: relative;
            overflow: hidden;
            border-radius: 18px;
            padding: 22px 24px;
            margin-bottom: var(--space-4);
            color: #fff;
            background:
                radial-gradient(1200px 240px at 100% 0%, rgba(0, 174, 239, 0.38), transparent 55%),
                radial-gradient(900px 220px at 0% 100%, rgba(236, 0, 140, 0.28), transparent 50%),
                linear-gradient(135deg, #0b1220 0%, #12304d 58%, #0f172a 100%);
            box-shadow: 0 16px 36px rgba(15, 23, 42, 0.18);
        }
        .dash-hero::after {
            content: "";
            position: absolute;
            inset: auto 0 0 0;
            height: 4px;
            background: linear-gradient(to left, #00aeef 0% 25%, #ec008c 25% 50%, #facc15 50% 75%, #111827 75% 100%);
        }
        .dash-hero h1 { margin: 0; font-size: 24px; font-weight: 800; }
        .dash-hero p { margin: 8px 0 0; color: #cbd5e1; max-width: 62ch; }
        .dash-hero-row {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: flex-start;
            flex-wrap: wrap;
        }
        .dash-hero-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .dash-hero .btn { background: rgba(255,255,255,0.08); color: #fff; border-color: rgba(255,255,255,0.16); }
        .dash-hero .btn:hover { background: rgba(255,255,255,0.16); }
        .dash-hero .btn-main { color: #fff; }

        .period-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: var(--space-4);
        }
        .period-chip {
            display: inline-flex;
            align-items: center;
            padding: 8px 14px;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: #fff;
            color: var(--muted);
            text-decoration: none;
            font-weight: 800;
            font-size: 13px;
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease, color 0.2s ease, background 0.2s ease;
        }
        .period-chip:hover {
            transform: translateY(-2px);
            color: var(--text);
            border-color: #94a3b8;
            box-shadow: 0 8px 18px rgba(15, 23, 42, 0.08);
        }
        .period-chip.is-active {
            background: var(--ink);
            border-color: var(--ink);
            color: #fff;
        }

        .dash-focus {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 18px;
        }
        .dash-kpi {
            position: relative;
            display: block;
            overflow: hidden;
            text-decoration: none;
            color: inherit;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 18px 18px 12px;
            min-height: 168px;
            box-shadow: 0 1px 3px rgba(15,23,42,0.05);
            transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.22s ease, border-color 0.22s ease;
        }
        .dash-kpi::before {
            content: "";
            position: absolute;
            inset: 0 auto 0 0;
            width: 4px;
            background: var(--cyan);
        }
        .dash-kpi.tone-magenta::before { background: var(--magenta); }
        .dash-kpi.tone-amber::before { background: var(--amber); }
        .dash-kpi.tone-emerald::before { background: var(--emerald); }
        .dash-kpi.tone-rose::before { background: var(--rose); }
        .dash-kpi:hover {
            transform: translateY(-5px);
            border-color: #cbd5e1;
            box-shadow: 0 16px 30px rgba(15, 23, 42, 0.12);
        }
        .dash-kpi .caption { display: block; font-size: 12px; color: var(--cyan); font-weight: 800; }
        .dash-kpi small { display: block; margin-top: 8px; font-size: 13px; color: var(--muted); font-weight: 800; }
        .dash-kpi strong { display: block; margin-top: 6px; font-size: 30px; font-weight: 800; letter-spacing: -0.03em; line-height: 1.2; }
        .dash-kpi .hint { display: block; margin-top: 4px; font-size: 12px; color: #64748b; }

        .kpi-sections { display: grid; gap: 10px; margin-bottom: 18px; }
        .kpi-section {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(15,23,42,0.05);
            scroll-margin-top: 78px;
        }
        .kpi-section > summary {
            display: grid;
            grid-template-columns: 1fr auto auto;
            gap: 14px;
            align-items: center;
            padding: 14px 16px;
            cursor: pointer;
            list-style: none;
        }
        .kpi-section > summary::-webkit-details-marker { display: none; }
        .kpi-section > summary:hover { background: var(--subtle); }
        .kpi-section-title strong { display: block; font-size: 15px; font-weight: 800; }
        .kpi-section-title small { display: block; margin-top: 2px; color: var(--muted); font-size: 12px; font-weight: 700; }
        .kpi-section-hero { text-align: left; }
        .kpi-section-hero small { display: block; color: var(--muted); font-size: 11px; font-weight: 800; }
        .kpi-section-hero b { display: block; margin-top: 2px; font-size: 18px; font-weight: 800; }
        .kpi-section-toggle {
            width: 28px;
            height: 28px;
            border-radius: 999px;
            border: 1px solid var(--border);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--muted);
            font-size: 16px;
            font-weight: 800;
            transition: transform 0.2s ease, background 0.2s ease;
        }
        .kpi-section[open] .kpi-section-toggle { transform: rotate(180deg); background: var(--subtle); }
        .kpi-section-body { padding: 0 16px 16px; }
        .kpi-hero {
            position: relative;
            display: block;
            text-decoration: none;
            color: inherit;
            background: var(--subtle);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 16px 16px 14px;
            margin-bottom: 10px;
        }
        .kpi-hero::before {
            content: "";
            position: absolute;
            inset: 0 auto 0 0;
            width: 4px;
            background: var(--cyan);
        }
        .kpi-hero.tone-magenta::before { background: var(--magenta); }
        .kpi-hero.tone-amber::before { background: var(--amber); }
        .kpi-hero.tone-emerald::before { background: var(--emerald); }
        .kpi-hero.tone-rose::before { background: var(--rose); }
        .kpi-hero small { display: block; font-size: 12px; color: var(--muted); font-weight: 800; }
        .kpi-hero strong { display: block; margin-top: 4px; font-size: 28px; font-weight: 800; letter-spacing: -0.03em; }
        .kpi-hero .hint { display: block; margin-top: 4px; font-size: 12px; color: #64748b; }
        .kpi-rows { display: grid; gap: 0; border: 1px solid var(--border); border-radius: 14px; overflow: hidden; }
        .kpi-row {
            display: grid;
            grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr) auto;
            gap: 12px;
            align-items: center;
            padding: 12px 14px;
            text-decoration: none;
            color: inherit;
            background: #fff;
            border-top: 1px solid var(--border);
        }
        .kpi-row:first-child { border-top: 0; }
        .kpi-row:hover { background: var(--subtle); }
        .kpi-row .name { font-weight: 800; }
        .kpi-row .hint { display: block; margin-top: 2px; font-size: 12px; color: var(--muted); font-weight: 600; }
        .kpi-row .value { font-size: 16px; font-weight: 800; text-align: left; }
        .kpi-row .meta { justify-self: start; }
        .dash-delta {
            display: inline-flex;
            margin-top: 8px;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
            background: #f1f5f9;
            color: #475569;
        }
        .dash-delta.up { background: var(--emerald-soft); color: #065f46; }
        .dash-delta.down { background: var(--rose-soft); color: #9f1239; }
        .spark {
            position: relative;
            width: 100%;
            height: 36px;
            margin-top: 8px;
            overflow: hidden;
        }
        .spark canvas {
            display: block;
            width: 100% !important;
            height: 36px !important;
        }

        .chart-grid {
            display: grid;
            grid-template-columns: 1.4fr 1fr;
            gap: 14px;
            margin-bottom: 14px;
        }
        .chart-grid.equal { grid-template-columns: 1fr 1fr; }
        .chart-grid.thirds { grid-template-columns: 1fr 1fr 1fr; }
        .chart-card { margin-bottom: 0; }
        .chart-card h3 { margin-bottom: 4px; }
        .chart-card .sub { margin: 0 0 12px; color: var(--muted); font-size: 12.5px; }
        .chart-box { position: relative; height: 280px; overflow: hidden; }
        .chart-box.sm { height: 240px; }
        .chart-box canvas {
            display: block;
            width: 100% !important;
            height: 100% !important;
        }
        .chart-empty {
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--muted);
            font-weight: 700;
            background: var(--subtle);
            border-radius: 12px;
        }
        .dash-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }
        .dash-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 14px 28px rgba(15, 23, 42, 0.1);
            border-color: #cbd5e1;
        }

        .pipe-row {
            display: grid;
            grid-template-columns: 160px 1fr 70px;
            gap: 10px;
            align-items: center;
            margin-bottom: 10px;
        }
        .pipe-track {
            height: 10px;
            border-radius: 999px;
            background: #e2e8f0;
            overflow: hidden;
        }
        .pipe-fill {
            height: 100%;
            border-radius: 999px;
            background: linear-gradient(to left, #00aeef, #0284c7);
            transition: width 0.4s ease;
        }
        .activity-list { list-style: none; margin: 0; padding: 0; }
        .activity-list li {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px solid var(--border);
        }
        .activity-list li:last-child { border-bottom: 0; }
        .activity-list a { color: inherit; text-decoration: none; font-weight: 800; }
        .activity-list a:hover { color: var(--cyan); }

        @media (max-width: 1100px) {
            .chart-grid, .chart-grid.equal, .chart-grid.thirds { grid-template-columns: 1fr; }
            .pipe-row { grid-template-columns: 1fr; }
        }
        @media (max-width: 860px) {
            .dash-focus { grid-template-columns: 1fr; }
        }
        @media (max-width: 640px) {
            .dash-hero { padding: 18px; }
            .kpi-section > summary { grid-template-columns: 1fr auto; }
            .kpi-section-hero { grid-column: 1; }
            .dash-kpi strong, .kpi-hero strong { font-size: 26px; }
            .kpi-row { grid-template-columns: 1fr auto; }
            .kpi-row .meta { grid-column: 1 / -1; }
        }
    </style>

    <div class="dash-hero">
        <div class="dash-hero-row">
            <div>
                <h1>لوحة الإحصاءات والتشغيل</h1>
                <p>مؤشرات المطبعة للفترة «{{ $periodLabel }}» مع اتجاهات الطلبات والتحصيل والإنتاج والمخزون.</p>
            </div>
            <div class="dash-hero-actions">
                @if ($canSeeOrders)
                    <a href="{{ route('admin.kanban') }}" class="btn">لوحة الإنتاج Kanban</a>
                    <a href="{{ route('admin.orders.create') }}" class="btn-main">+ إنشاء أوردر</a>
                @endif
            </div>
        </div>
    </div>

    <div class="period-chips" role="tablist" aria-label="فترة الإحصاءات">
        @foreach ($periods as $key => $label)
            <a href="{{ $periodUrl($key) }}" class="period-chip {{ $filters['period'] === $key ? 'is-active' : '' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="dash-focus">
        @foreach ($focusKpis as $focus)
            @if ($kpiIsLink($focus['kpi'], $focus['links']))
                <a href="{{ $focus['kpi']['href'] }}" class="dash-kpi tone-{{ $focus['kpi']['tone'] }}">
                    <span class="caption">{{ $focus['caption'] }}</span>
                    <small>{{ $focus['kpi']['label'] }}</small>
                    <strong>{{ $focus['kpi']['display'] }}</strong>
                    <span class="hint">{{ $focus['kpi']['hint'] }}</span>
                    @if ($hasDelta($focus['kpi']['delta'] ?? null))
                        <span class="dash-delta {{ $deltaTone($focus['kpi']['delta'], $focus['kpi']['invertDelta'] ?? false) }}">مقابل الفترة السابقة {{ $deltaLabel($focus['kpi']['delta']) }}</span>
                    @endif
                    <div class="spark"><canvas data-spark='@json($focus['kpi']['spark'])' data-tone="{{ $focus['kpi']['tone'] }}"></canvas></div>
                </a>
            @else
                <div class="dash-kpi tone-{{ $focus['kpi']['tone'] }}">
                    <span class="caption">{{ $focus['caption'] }}</span>
                    <small>{{ $focus['kpi']['label'] }}</small>
                    <strong>{{ $focus['kpi']['display'] }}</strong>
                    <span class="hint">{{ $focus['kpi']['hint'] }}</span>
                    @if ($hasDelta($focus['kpi']['delta'] ?? null))
                        <span class="dash-delta {{ $deltaTone($focus['kpi']['delta'], $focus['kpi']['invertDelta'] ?? false) }}">مقابل الفترة السابقة {{ $deltaLabel($focus['kpi']['delta']) }}</span>
                    @endif
                    <div class="spark"><canvas data-spark='@json($focus['kpi']['spark'])' data-tone="{{ $focus['kpi']['tone'] }}"></canvas></div>
                </div>
            @endif
        @endforeach
    </div>

    <div class="kpi-sections">
        @foreach ($kpiSections as $section)
            <details class="kpi-section" id="kpi-{{ $section['id'] }}">
                <summary>
                    <span class="kpi-section-title">
                        <strong>{{ $section['title'] }}</strong>
                        <small>{{ $section['hint'] }}</small>
                    </span>
                    <span class="kpi-section-hero">
                        <small>{{ $section['hero']['label'] }}</small>
                        <b>{{ $section['hero']['display'] }}</b>
                    </span>
                    <span class="kpi-section-toggle" aria-hidden="true">▾</span>
                </summary>
                <div class="kpi-section-body">
                    @if ($kpiIsLink($section['hero'], $section['links']))
                        <a href="{{ $section['hero']['href'] }}" class="kpi-hero tone-{{ $section['hero']['tone'] }}">
                            <small>{{ $section['hero']['label'] }}</small>
                            <strong>{{ $section['hero']['display'] }}</strong>
                            <span class="hint">{{ $section['hero']['hint'] }}</span>
                            @if ($hasDelta($section['hero']['delta'] ?? null))
                                <span class="dash-delta {{ $deltaTone($section['hero']['delta'], $section['hero']['invertDelta'] ?? false) }}">مقابل الفترة السابقة {{ $deltaLabel($section['hero']['delta']) }}</span>
                            @endif
                        </a>
                    @else
                        <div class="kpi-hero tone-{{ $section['hero']['tone'] }}">
                            <small>{{ $section['hero']['label'] }}</small>
                            <strong>{{ $section['hero']['display'] }}</strong>
                            <span class="hint">{{ $section['hero']['hint'] }}</span>
                            @if ($hasDelta($section['hero']['delta'] ?? null))
                                <span class="dash-delta {{ $deltaTone($section['hero']['delta'], $section['hero']['invertDelta'] ?? false) }}">مقابل الفترة السابقة {{ $deltaLabel($section['hero']['delta']) }}</span>
                            @endif
                        </div>
                    @endif

                    @if (count($section['items']) > 0)
                        <div class="kpi-rows">
                            @foreach ($section['items'] as $kpi)
                                @if ($kpiIsLink($kpi, $sectionItemAllowsLink($section, $kpi)))
                                    <a href="{{ $kpi['href'] }}" class="kpi-row">
                                        <div>
                                            <div class="name">{{ $kpi['label'] }}</div>
                                            <span class="hint">{{ $kpi['hint'] }}</span>
                                        </div>
                                        <div class="value">{{ $kpi['display'] }}</div>
                                        <div class="meta">
                                            @if ($hasDelta($kpi['delta'] ?? null))
                                                <span class="dash-delta {{ $deltaTone($kpi['delta'], $kpi['invertDelta'] ?? false) }}">{{ $deltaLabel($kpi['delta']) }}</span>
                                            @endif
                                        </div>
                                    </a>
                                @else
                                    <div class="kpi-row">
                                        <div>
                                            <div class="name">{{ $kpi['label'] }}</div>
                                            <span class="hint">{{ $kpi['hint'] }}</span>
                                        </div>
                                        <div class="value">{{ $kpi['display'] }}</div>
                                        <div class="meta">
                                            @if ($hasDelta($kpi['delta'] ?? null))
                                                <span class="dash-delta {{ $deltaTone($kpi['delta'], $kpi['invertDelta'] ?? false) }}">{{ $deltaLabel($kpi['delta']) }}</span>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>
            </details>
        @endforeach
    </div>

    @if ($blockedOrders->count() > 0 && $canSeeOrders)
        <div class="card dash-card" style="border-right:4px solid var(--rose);">
            <h3>أوامر معتمدة البروفة ومحجوبة بواسطة البوابة المالية</h3>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>الأوردر</th><th>العميل</th><th>القيمة</th><th>إجراء</th></tr></thead>
                    <tbody>
                        @foreach ($blockedOrders as $ord)
                            <tr>
                                <td><a class="row-link" href="{{ route('admin.orders.show', $ord) }}">{{ $ord->order_number }} — {{ $ord->title }}</a></td>
                                <td>{{ $ord->customer->name }}</td>
                                <td>{{ $money($ord->effectiveTotal()) }}</td>
                                <td><a href="{{ route('admin.orders.show', $ord) }}" class="btn">مراجعة الائتمان / استثناء</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="chart-grid">
        <div class="card dash-card chart-card">
            <h3>حركة الطلبات خلال 6 أشهر</h3>
            <p class="sub">عدد الأوامر وقيمتها الشهرية</p>
            <div class="chart-box">
                @if ($chartHasData($charts['ordersTrend']['counts']) || $chartHasData($charts['ordersTrend']['values']))
                    <canvas id="chartOrdersTrend"></canvas>
                @else
                    <div class="chart-empty">لا توجد طلبات في السلسلة الزمنية بعد</div>
                @endif
            </div>
        </div>
        <div class="card dash-card chart-card">
            <h3>توزيع الأنشطة</h3>
            <p class="sub">أوفست · سكرين · يفط · ديجيتال</p>
            <div class="chart-box">
                @if ($chartHasData($charts['activity']['values']))
                    <canvas id="chartActivity"></canvas>
                @else
                    <div class="chart-empty">لا توجد أوامر مصنّفة</div>
                @endif
            </div>
        </div>
    </div>

    <div class="chart-grid equal">
        <div class="card dash-card chart-card">
            <h3>مراحل خط الإنتاج</h3>
            <p class="sub">عدد الأوامر في كل مرحلة حالياً</p>
            <div class="chart-box">
                @if ($chartHasData($charts['stages']['counts']))
                    <canvas id="chartStages"></canvas>
                @else
                    <div class="chart-empty">لا توجد أوامر على الخط</div>
                @endif
            </div>
        </div>
        <div class="card dash-card chart-card">
            <h3>رادار التشغيل</h3>
            <p class="sub">كثافة المراحل من الطلب حتى الفوترة</p>
            <div class="chart-box">
                @if ($chartHasData($charts['radar']['values']))
                    <canvas id="chartRadar"></canvas>
                @else
                    <div class="chart-empty">لا توجد كثافة مراحل</div>
                @endif
            </div>
        </div>
    </div>

    @if ($canSeeFinance)
        <div class="chart-grid">
            <div class="card dash-card chart-card">
                <h3>الإيرادات مقابل المصروفات</h3>
                <p class="sub">حركة القيود الشهرية على الحسابات</p>
                <div class="chart-box">
                    @if ($chartHasData($charts['financeTrend']['revenue']) || $chartHasData($charts['financeTrend']['expense']))
                        <canvas id="chartFinance"></canvas>
                    @else
                        <div class="chart-empty">لا توجد حركة مالية في الأشهر المعروضة</div>
                    @endif
                </div>
            </div>
            <div class="card dash-card chart-card">
                <h3>هيكل الأرصدة</h3>
                <p class="sub">سيولة · ذمم مدينة · ذمم دائنة</p>
                <div class="chart-box">
                    @if ($chartHasData($charts['balances']['values']))
                        <canvas id="chartBalances"></canvas>
                    @else
                        <div class="chart-empty">الأرصدة صفر حالياً</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="chart-grid thirds">
            <div class="card dash-card chart-card">
                <h3>القبض مقابل الدفع</h3>
                <p class="sub">تحصيل العملاء وسداد الموردين</p>
                <div class="chart-box sm">
                    @if ($chartHasData($charts['cashFlow']['receipts']) || $chartHasData($charts['cashFlow']['payments']))
                        <canvas id="chartCashFlow"></canvas>
                    @else
                        <div class="chart-empty">لا توجد سندات في السلسلة</div>
                    @endif
                </div>
            </div>
            <div class="card dash-card chart-card">
                <h3>تحصيل المقدم</h3>
                <p class="sub">المحصّل مقابل المتبقي على الأوامر</p>
                <div class="chart-box sm">
                    @if ($chartHasData($charts['collection']['values']))
                        <canvas id="chartCollection"></canvas>
                    @else
                        <div class="chart-empty">لا يوجد مقدم مطلوب</div>
                    @endif
                </div>
            </div>
            <div class="card dash-card chart-card">
                <h3>حالة البروفات</h3>
                <p class="sub">اعتماد العميل ومسار التعديل</p>
                <div class="chart-box sm">
                    @if ($chartHasData($charts['proofs']['values']))
                        <canvas id="chartProofs"></canvas>
                    @else
                        <div class="chart-empty">لا توجد بروفات مسجّلة</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="chart-grid equal">
            <div class="card dash-card chart-card">
                <h3>أعلى العملاء مديونية</h3>
                <p class="sub">الرصيد الحالي من كشف الحساب</p>
                <div class="chart-box">
                    @if ($chartHasData($charts['topCustomers']['values']))
                        <canvas id="chartCustomers"></canvas>
                    @else
                        <div class="chart-empty">لا توجد أرصدة عملاء</div>
                    @endif
                </div>
            </div>
            <div class="card dash-card chart-card">
                <h3>أوامر الشراء حسب الحالة</h3>
                <p class="sub">من الطلب حتى السداد</p>
                <div class="chart-box">
                    @if ($chartHasData($charts['purchase']['values']))
                        <canvas id="chartPurchase"></canvas>
                    @else
                        <div class="chart-empty">لا توجد أوامر شراء</div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <div class="chart-grid equal">
        <div class="card dash-card chart-card">
            <h3>مخزون الأصناف الأعلى</h3>
            <p class="sub">الكميات المتاحة حالياً</p>
            <div class="chart-box">
                @if ($chartHasData($charts['stock']['values']))
                    <canvas id="chartStock"></canvas>
                @else
                    <div class="chart-empty">المخزون غير متحرك أو صفر</div>
                @endif
            </div>
        </div>
        <div class="card dash-card">
            <h3>شريط المراحل</h3>
            <p class="sub" style="margin-top:-8px;color:var(--muted);font-size:12.5px;">مكتمل ومفوتر: {{ $completedCount }} أمر</p>
            @foreach ($pipeline as $row)
                <div class="pipe-row">
                    <div><strong>{{ $row['stage'] }}. {{ $row['name'] }}</strong></div>
                    <div class="pipe-track"><div class="pipe-fill" style="width: {{ $pipelineWidth($row['count']) }}%;"></div></div>
                    <div>{{ $row['count'] }}</div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="grid-2">
        <div class="card dash-card">
            <h3>آخر حركات المراحل</h3>
            <ul class="activity-list">
                @forelse ($recentLogs as $log)
                    <li>
                        <div>
                            @if ($canSeeOrders && $log->order)
                                <a href="{{ route('admin.orders.show', $log->order) }}">{{ $log->order->order_number }}</a>
                            @else
                                <strong>{{ $log->order?->order_number }}</strong>
                            @endif
                            <div class="hint" style="color:var(--muted);font-size:12px;">{{ $logActionLabel($log->action) }} · {{ $log->user?->name ?? 'النظام' }}</div>
                        </div>
                        <small style="color:var(--muted);">{{ $log->created_at?->format('Y-m-d H:i') }}</small>
                    </li>
                @empty
                    <li>لا توجد حركات مسجّلة بعد.</li>
                @endforelse
            </ul>
        </div>
        <div class="card dash-card">
            <h3>أصناف منخفضة المخزون</h3>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>الصنف</th><th>الكمية</th></tr></thead>
                    <tbody>
                        @forelse ($lowStock as $item)
                            <tr>
                                <td>
                                    @if (auth()->user()->hasPermission('items.view'))
                                        <a class="row-link" href="{{ route('admin.items.edit', $item) }}">{{ $item->name }}</a>
                                    @else
                                        {{ $item->name }}
                                    @endif
                                </td>
                                <td>{{ number_format((float) $item->stock_qty, 3) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" style="text-align:center;">لا توجد أصناف منخفضة حالياً.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if ($canSeeOrders)
        <div class="card dash-card">
            <h3>الأوامر النشطة</h3>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>رقم الأوردر</th>
                            <th>العميل</th>
                            <th>الطلب</th>
                            <th>النشاط</th>
                            <th>السعر</th>
                            <th>المرحلة الحالية</th>
                            <th>فتح</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($urgentOrders as $order)
                            <tr>
                                <td><a class="row-link" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a></td>
                                <td>{{ $order->customer->name }}</td>
                                <td>{{ $order->title }}</td>
                                <td>{{ $order->activityLabel() }}</td>
                                <td>{{ $money($order->effectiveTotal()) }}</td>
                                <td><span class="badge b-c">{{ $order->stage }}. {{ $order->stageName() }}</span></td>
                                <td><a href="{{ route('admin.orders.show', $order) }}" class="btn">إدارة الأوردر</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" style="text-align:center;">لا توجد أوامر نشطة حالياً.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            const payload = @json($charts);
            const tones = {
                cyan: '#0284c7',
                magenta: '#db2777',
                amber: '#d97706',
                emerald: '#059669',
                rose: '#e11d48',
            };
            const cmyk = ['#00aeef', '#ec008c', '#facc15', '#0f172a', '#0284c7', '#db2777', '#059669', '#d97706', '#e11d48'];

            if (window.Chart) {
                Chart.defaults.font.family = 'Cairo, Segoe UI, Tahoma, sans-serif';
                Chart.defaults.color = '#475569';
                Chart.defaults.plugins.legend.rtl = true;
                Chart.defaults.plugins.legend.labels.usePointStyle = true;
            }

            const make = (id, config) => {
                const el = document.getElementById(id);
                if (!el || !window.Chart) return;
                new Chart(el, config);
            };

            make('chartOrdersTrend', {
                type: 'bar',
                data: {
                    labels: payload.ordersTrend.labels,
                    datasets: [
                        { type: 'line', label: 'قيمة الأوامر', data: payload.ordersTrend.values, borderColor: '#ec008c', backgroundColor: 'rgba(236,0,140,0.12)', yAxisID: 'y1', tension: 0.35, fill: true },
                        { type: 'bar', label: 'عدد الأوامر', data: payload.ordersTrend.counts, backgroundColor: 'rgba(0,174,239,0.75)', yAxisID: 'y', borderRadius: 8 },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { position: 'bottom' } },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 } },
                        y1: { beginAtZero: true, position: 'left', grid: { drawOnChartArea: false } },
                    },
                },
            });

            make('chartActivity', {
                type: 'doughnut',
                data: {
                    labels: payload.activity.labels,
                    datasets: [{ data: payload.activity.values, backgroundColor: cmyk, borderWidth: 0, hoverOffset: 8 }],
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, cutout: '62%' },
            });

            make('chartStages', {
                type: 'bar',
                data: {
                    labels: payload.stages.labels,
                    datasets: [{ label: 'عدد الأوامر', data: payload.stages.counts, backgroundColor: '#00aeef', borderRadius: 8 }],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { x: { beginAtZero: true, ticks: { precision: 0 } } },
                },
            });

            make('chartRadar', {
                type: 'radar',
                data: {
                    labels: payload.radar.labels,
                    datasets: [{ label: 'الأوامر', data: payload.radar.values, borderColor: '#ec008c', backgroundColor: 'rgba(236,0,140,0.18)', pointBackgroundColor: '#00aeef' }],
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { r: { beginAtZero: true, ticks: { precision: 0 } } } },
            });

            make('chartFinance', {
                type: 'line',
                data: {
                    labels: payload.financeTrend.labels,
                    datasets: [
                        { label: 'إيرادات', data: payload.financeTrend.revenue, borderColor: '#059669', backgroundColor: 'rgba(5,150,105,0.12)', fill: true, tension: 0.35 },
                        { label: 'مصروفات', data: payload.financeTrend.expense, borderColor: '#e11d48', backgroundColor: 'rgba(225,29,72,0.10)', fill: true, tension: 0.35 },
                    ],
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } },
            });

            make('chartBalances', {
                type: 'polarArea',
                data: {
                    labels: payload.balances.labels,
                    datasets: [{ data: payload.balances.values, backgroundColor: ['rgba(0,174,239,0.7)', 'rgba(236,0,140,0.65)', 'rgba(250,204,21,0.75)'] }],
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } },
            });

            make('chartCashFlow', {
                type: 'bar',
                data: {
                    labels: payload.cashFlow.labels,
                    datasets: [
                        { label: 'قبض', data: payload.cashFlow.receipts, backgroundColor: '#059669', borderRadius: 7 },
                        { label: 'دفع', data: payload.cashFlow.payments, backgroundColor: '#e11d48', borderRadius: 7 },
                    ],
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } },
            });

            make('chartCollection', {
                type: 'doughnut',
                data: {
                    labels: payload.collection.labels,
                    datasets: [{ data: payload.collection.values, backgroundColor: ['#059669', '#facc15'], borderWidth: 0, hoverOffset: 8 }],
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, cutout: '64%' },
            });

            make('chartProofs', {
                type: 'pie',
                data: {
                    labels: payload.proofs.labels,
                    datasets: [{ data: payload.proofs.values, backgroundColor: cmyk, borderWidth: 0, hoverOffset: 8 }],
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } },
            });

            make('chartCustomers', {
                type: 'bar',
                data: {
                    labels: payload.topCustomers.labels,
                    datasets: [{ label: 'الرصيد', data: payload.topCustomers.values, backgroundColor: '#db2777', borderRadius: 8 }],
                },
                options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true } } },
            });

            make('chartPurchase', {
                type: 'doughnut',
                data: {
                    labels: payload.purchase.labels,
                    datasets: [{ data: payload.purchase.values, backgroundColor: cmyk, borderWidth: 0, hoverOffset: 8 }],
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, cutout: '58%' },
            });

            make('chartStock', {
                type: 'bar',
                data: {
                    labels: payload.stock.labels,
                    datasets: [{ label: 'الكمية', data: payload.stock.values, backgroundColor: '#00aeef', borderRadius: 8 }],
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } },
            });

            document.querySelectorAll('.spark canvas').forEach((canvas) => {
                if (!window.Chart) return;
                let data = [];
                try { data = JSON.parse(canvas.getAttribute('data-spark') || '[]'); } catch (e) { data = []; }
                const tone = tones[canvas.dataset.tone] || tones.cyan;
                new Chart(canvas, {
                    type: 'line',
                    data: {
                        labels: data.map((_, i) => i + 1),
                        datasets: [{ data, borderColor: tone, backgroundColor: tone + '22', fill: true, tension: 0.4, pointRadius: 0, borderWidth: 2 }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false }, tooltip: { enabled: false } },
                        scales: { x: { display: false }, y: { display: false } },
                    },
                });
            });

            document.querySelectorAll('details.kpi-section').forEach((section) => {
                section.addEventListener('toggle', () => {
                    if (!section.open || !window.Chart) return;
                    section.querySelectorAll('canvas').forEach((canvas) => {
                        Chart.getChart(canvas)?.resize();
                    });
                });
            });
        })();
    </script>
@endsection
