<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'CMYK ERP') | CMYK</title>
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
            --cyan-soft: #e0f2fe;
            --magenta: #db2777;
            --magenta-soft: #fce7f3;
            --amber: #d97706;
            --amber-soft: #fef3c7;
            --emerald: #059669;
            --emerald-soft: #d1fae5;
            --rose: #e11d48;
            --rose-soft: #ffe4e6;
            --ink: #0f172a;
            --space-1: 8px;
            --space-2: 12px;
            --space-3: 16px;
            --space-4: 22px;
            --space-5: 28px;
            --space-6: 36px;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Cairo', 'Segoe UI', Tahoma, Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
            font-size: 14.5px;
            line-height: 1.65;
        }
        .cmyk-bar {
            height: 5px;
            background: linear-gradient(to left, #00aeef 0% 25%, #ec008c 25% 50%, #facc15 50% 75%, #0f172a 75% 100%);
            position: sticky;
            top: 0;
            z-index: 110;
        }
        .shell {
            display: flex;
            flex-direction: column;
            min-height: calc(100vh - 5px);
        }
        .topbar-nav {
            background: #0f172a;
            color: #fff;
            padding: 10px 26px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 14px;
            position: sticky;
            top: 5px;
            z-index: 100;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.14);
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: #fff;
            text-decoration: none;
        }
        .brand-logo {
            font-weight: 900;
            font-size: 21px;
            letter-spacing: 1px;
        }
        .top-menu {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .nav-link, .nav-trigger {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 9px;
            color: #cbd5e1;
            text-decoration: none;
            font-weight: 700;
            font-size: 13.5px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.08);
            cursor: pointer;
            font-family: inherit;
            transition: all 0.18s ease;
        }
        .nav-link:hover, .nav-trigger:hover, .nav-dropdown:hover > .nav-trigger {
            background: rgba(255, 255, 255, 0.14);
            color: #fff;
            border-color: rgba(255, 255, 255, 0.22);
        }
        .nav-link.active, .nav-trigger.active {
            background: var(--cyan);
            color: #fff;
            border-color: var(--cyan);
        }

        /* Hover Dropdown */
        .nav-dropdown {
            position: relative;
        }
        .nav-caret {
            font-size: 10px;
            opacity: 0.8;
            transition: transform 0.2s ease;
        }
        .nav-dropdown:hover .nav-caret {
            transform: rotate(180deg);
        }
        .dropdown-bridge {
            position: absolute;
            top: 100%;
            right: 0;
            padding-top: 8px;
            min-width: 235px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(6px);
            transition: opacity 0.18s ease, transform 0.18s ease, visibility 0.18s ease;
            z-index: 120;
        }
        .nav-dropdown:hover .dropdown-bridge,
        .nav-dropdown:focus-within .dropdown-bridge {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        .dropdown-menu {
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 6px;
            box-shadow: 0 14px 30px rgba(15, 23, 42, 0.16);
            display: flex;
            flex-direction: column;
            gap: 3px;
        }
        .dropdown-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 9px 12px;
            border-radius: 8px;
            color: var(--text);
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            transition: background 0.14s ease, color 0.14s ease;
        }
        .dropdown-item:hover {
            background: var(--cyan-soft);
            color: var(--cyan);
        }
        .dropdown-item.active {
            background: var(--ink);
            color: #fff;
        }
        .user-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .user-chip {
            font-size: 12px;
            color: #cbd5e1;
            text-align: left;
            line-height: 1.3;
        }
        .user-chip small {
            display: block;
            color: #94a3b8;
            font-size: 11px;
        }

        .main {
            padding: 22px 26px 48px;
            max-width: 1400px;
            width: 100%;
            margin: 0 auto;
        }
        .page-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: var(--space-3);
            flex-wrap: wrap;
            margin-bottom: var(--space-4);
        }
        .page-head h1 { margin: 0; font-size: 21px; font-weight: 800; line-height: 1.35; }
        .page-head p { margin: 6px 0 0; font-size: 13px; color: var(--muted); line-height: 1.6; }
        .page-head-actions {
            display: inline-flex;
            align-items: center;
            gap: var(--space-2);
            flex-shrink: 0;
        }

        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: var(--space-4);
            margin-bottom: var(--space-4);
            box-shadow: 0 1px 3px rgba(15,23,42,0.05);
        }
        .card h2, .card h3 { margin: 0 0 var(--space-3); font-size: 16.5px; font-weight: 800; }

        .stack > * + * { margin-top: var(--space-3); }
        .stack-lg > * + * { margin-top: var(--space-4); }

        .btn-add {
            width: 42px;
            height: 42px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            border: none;
            background: var(--ink);
            color: #fff;
            font-size: 26px;
            font-weight: 700;
            line-height: 1;
            text-decoration: none;
            box-shadow: 0 8px 18px rgba(15, 23, 42, 0.16);
            transition: transform 0.18s ease, background 0.18s ease;
        }
        .btn-add:hover { background: #1e293b; transform: translateY(-1px); color: #fff; }

        .filters-bar {
            display: flex;
            flex-wrap: wrap;
            gap: var(--space-2);
            align-items: end;
            margin-bottom: var(--space-4);
            padding: var(--space-3);
            background: var(--subtle);
            border: 1px solid var(--border);
            border-radius: 12px;
        }
        .filters-bar .field { margin: 0; min-width: 160px; flex: 1; }
        .filters-bar .field-grow { flex: 2; min-width: 200px; }
        .filters-actions {
            display: inline-flex;
            gap: 8px;
            align-items: center;
            padding-bottom: 1px;
        }

        .data-table th a {
            color: inherit;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .data-table th a:hover { color: var(--cyan); }
        .data-table th .sort-ind { font-size: 10px; opacity: 0.55; }
        .data-table th.is-sorted .sort-ind { opacity: 1; color: var(--cyan); }
        .data-table tbody tr { transition: background 0.12s ease; }
        .data-table tbody tr:hover { background: #f8fafc; }
        .data-table td .row-link {
            color: var(--text);
            font-weight: 800;
            text-decoration: none;
        }
        .data-table td .row-link:hover { color: var(--cyan); }

        .form-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: var(--space-2);
            flex-wrap: wrap;
            margin-bottom: var(--space-5);
            padding-bottom: var(--space-3);
            border-bottom: 1px solid var(--border);
        }
        .form-toolbar h2 {
            margin: 0;
            font-size: 17px;
            font-weight: 800;
        }
        .form-toolbar-actions {
            display: inline-flex;
            gap: 8px;
            align-items: center;
        }
        .form-section { margin-bottom: var(--space-5); }
        .form-section:last-child { margin-bottom: 0; }

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 18px;
        }
        .kpi {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 13px;
            padding: 14px 16px;
        }
        .kpi small { display: block; font-size: 12px; color: var(--muted); font-weight: 700; }
        .kpi strong { font-size: 21px; font-weight: 800; }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 9px;
            border: 1px solid #cbd5e1;
            background: #fff;
            color: var(--text);
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
        }
        .btn:hover { background: var(--subtle); }
        .btn-primary { background: var(--ink); color: #fff; border-color: var(--ink); }
        .btn-cyan { background: var(--cyan); color: #fff; border-color: var(--cyan); }
        .btn-emerald { background: var(--emerald); color: #fff; border-color: var(--emerald); }
        .btn-amber { background: var(--amber); color: #fff; border-color: var(--amber); }
        .btn-rose { background: var(--rose); color: #fff; border-color: var(--rose); }

        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 800;
        }
        .b-c { background: var(--cyan-soft); color: var(--cyan); }
        .b-m { background: var(--magenta-soft); color: var(--magenta); }
        .b-y { background: var(--amber-soft); color: #92400e; }
        .b-g { background: var(--emerald-soft); color: var(--emerald); }
        .b-r { background: var(--rose-soft); color: var(--rose); }
        .b-k { background: #e2e8f0; color: var(--ink); }

        .alert {
            padding: 12px 16px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 13.5px;
            margin-bottom: 16px;
        }
        .alert-success { background: var(--emerald-soft); color: #064e3b; border: 1px solid #a7f3d0; }
        .alert-error { background: var(--rose-soft); color: #881337; border: 1px solid #fecdd3; }
        .alert-warn { background: var(--amber-soft); color: #78350f; border: 1px solid #fde68a; }

        .table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        th, td { padding: 12px 14px; text-align: right; border-bottom: 1px solid var(--border); vertical-align: middle; }
        th { background: var(--subtle); font-weight: 800; color: var(--muted); font-size: 12.5px; white-space: nowrap; }
        tr:last-child td { border-bottom: none; }

        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: var(--space-3) var(--space-4); }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: var(--space-3) var(--space-4); }
        .field { margin-bottom: var(--space-3); }
        .field label { display: block; font-size: 12.5px; font-weight: 700; margin-bottom: 6px; color: #334155; }
        .input {
            width: 100%;
            padding: 9px 12px;
            border-radius: 9px;
            border: 1px solid #cbd5e1;
            background: var(--subtle);
            font-family: inherit;
            font-size: 13.5px;
        }
        .input:focus { outline: 2px solid var(--cyan-soft); border-color: var(--cyan); background: #fff; }

        .stages-bar {
            display: grid;
            grid-template-columns: repeat(9, minmax(0, 1fr));
            gap: 6px;
            margin: 12px 0;
        }
        .st-pill {
            padding: 8px 6px;
            border-radius: 8px;
            text-align: center;
            font-size: 11px;
            font-weight: 700;
            background: #e2e8f0;
            color: #475569;
        }
        .st-pill.done { background: var(--emerald-soft); color: #065f46; }
        .st-pill.now { background: var(--cyan); color: #fff; }

        @media (max-width: 1024px) {
            .shell { grid-template-columns: 1fr; }
            .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .grid-2, .grid-3 { grid-template-columns: 1fr; }
            .stages-bar { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (max-width: 720px) {
            .main { padding: 16px 14px 36px; }
            .filters-bar { padding: var(--space-2); }
            .data-table thead { display: none; }
            .data-table, .data-table tbody, .data-table tr, .data-table td { display: block; width: 100%; }
            .data-table tr {
                background: var(--surface);
                border: 1px solid var(--border);
                border-radius: 12px;
                padding: var(--space-2) var(--space-3);
                margin-bottom: var(--space-2);
            }
            .data-table td {
                border: none;
                padding: 8px 0;
                display: flex;
                justify-content: space-between;
                gap: 12px;
            }
            .data-table td::before {
                content: attr(data-label);
                font-weight: 800;
                color: var(--muted);
                font-size: 12px;
                flex-shrink: 0;
            }
            .data-table td.td-actions { justify-content: flex-end; padding-top: 10px; }
        }
    </style>
</head>
<body>
    <div class="cmyk-bar"></div>

    @if(auth()->user()->isStaff())
        <div class="shell">
            <header class="topbar-nav">
                <a href="{{ route('admin.dashboard') }}" class="brand">
                    <span class="brand-logo">CMYK</span>
                    <span class="badge b-c">ERP</span>
                </a>

                <nav class="top-menu" aria-label="القائمة الرئيسية">
                    <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                        الرئيسية
                    </a>

                    <div class="nav-dropdown">
                        <button type="button" class="nav-trigger {{ request()->routeIs('admin.items.*', 'admin.suppliers.*') ? 'active' : '' }}">
                            <span>المخزن</span>
                            <span class="nav-caret">▾</span>
                        </button>
                        <div class="dropdown-bridge">
                            <div class="dropdown-menu">
                                <a href="{{ route('admin.items.index') }}" class="dropdown-item {{ request()->routeIs('admin.items.*') ? 'active' : '' }}">الأصناف والمجموعات والتسعير</a>
                                <a href="{{ route('admin.suppliers.index') }}" class="dropdown-item {{ request()->routeIs('admin.suppliers.*') ? 'active' : '' }}">الموردين والمشتريات وOutsource</a>
                            </div>
                        </div>
                    </div>

                    <div class="nav-dropdown">
                        <button type="button" class="nav-trigger {{ request()->routeIs('admin.accounts.*', 'admin.customers.*', 'admin.users.*') ? 'active' : '' }}">
                            <span>الحسابات</span>
                            <span class="nav-caret">▾</span>
                        </button>
                        <div class="dropdown-bridge">
                            <div class="dropdown-menu">
                                <a href="{{ route('admin.accounts.index') }}" class="dropdown-item {{ request()->routeIs('admin.accounts.*') ? 'active' : '' }}">شجرة الحسابات والقيود</a>
                                <a href="{{ route('admin.customers.index') }}" class="dropdown-item {{ request()->routeIs('admin.customers.*') ? 'active' : '' }}">العملاء وكشوف الحساب</a>
                                <a href="{{ route('admin.users.index') }}" class="dropdown-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">المستخدمون</a>
                            </div>
                        </div>
                    </div>

                    <div class="nav-dropdown">
                        <button type="button" class="nav-trigger {{ request()->routeIs('admin.kanban', 'admin.orders.*') ? 'active' : '' }}">
                            <span>العمليات</span>
                            <span class="nav-caret">▾</span>
                        </button>
                        <div class="dropdown-bridge">
                            <div class="dropdown-menu">
                                <a href="{{ route('admin.kanban') }}" class="dropdown-item {{ request()->routeIs('admin.kanban') ? 'active' : '' }}">لوحة الإنتاج Kanban (9 مراحل)</a>
                                <a href="{{ route('admin.orders.create') }}" class="dropdown-item {{ request()->routeIs('admin.orders.create') ? 'active' : '' }}">+ إنشاء أوردر جديد</a>
                            </div>
                        </div>
                    </div>

                    <div class="nav-dropdown">
                        <button type="button" class="nav-trigger {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
                            <span>التقارير</span>
                            <span class="nav-caret">▾</span>
                        </button>
                        <div class="dropdown-bridge">
                            <div class="dropdown-menu">
                                <a href="{{ route('admin.reports.index') }}" class="dropdown-item {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">ملخص الأرباح والمبيعات</a>
                                <a href="{{ route('admin.reports.index') }}#trial-balance" class="dropdown-item">ميزان المراجعة (الشجرة)</a>
                                <a href="{{ route('admin.reports.index') }}#orders-report" class="dropdown-item">تقرير المراحل والهالك</a>
                            </div>
                        </div>
                    </div>
                </nav>

                <div class="user-actions">
                    <div class="user-chip">
                        <strong>{{ auth()->user()->name }}</strong>
                        <small>{{ auth()->user()->roleLabel() }}</small>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="btn">خروج</button>
                    </form>
                </div>
            </header>
            <main class="main">
                @include('shared.flash')
                @yield('content')
            </main>
        </div>
    @else
        <div class="shell">
            <header class="topbar-nav">
                <a href="{{ route('portal.dashboard') }}" class="brand">
                    <span class="brand-logo">CMYK</span>
                    <span class="badge b-c">بوابة العملاء</span>
                </a>
                <nav class="top-menu">
                    <a href="{{ route('portal.dashboard') }}" class="nav-link {{ request()->routeIs('portal.dashboard') ? 'active' : '' }}">كشف الحساب والطلبات</a>
                    <a href="{{ route('portal.orders.create') }}" class="nav-link {{ request()->routeIs('portal.orders.create') ? 'active' : '' }}">+ طلب أوردر جديد</a>
                    <a href="{{ route('portal.statement.print') }}" target="_blank" class="nav-link">تصدير كشف الحساب PDF</a>
                </nav>
                <div class="user-actions">
                    <div class="user-chip">
                        <strong>{{ auth()->user()->name }}</strong>
                        <small>حساب عميل</small>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="btn">خروج</button>
                    </form>
                </div>
            </header>
            <main class="main">
                @include('shared.flash')
                @yield('content')
            </main>
        </div>
    @endif
</body>
</html>
