<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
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
        html { scroll-behavior: smooth; }
        @view-transition {
            navigation: auto;
        }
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
            overflow: hidden;
            view-transition-name: cmyk-bar;
        }
        .cmyk-nav-progress {
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, transparent 0%, rgba(255, 255, 255, 0.85) 50%, transparent 100%);
            transform: translateX(100%);
            opacity: 0;
            pointer-events: none;
        }
        .cmyk-nav-progress.is-loading {
            opacity: 1;
            animation: cmykProgressSweep 0.85s cubic-bezier(0.22, 1, 0.36, 1) infinite;
        }
        @keyframes cmykProgressSweep {
            from { transform: translateX(100%); }
            to { transform: translateX(-100%); }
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
            flex-wrap: nowrap;
            gap: 14px;
            position: sticky;
            top: 5px;
            z-index: 100;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.14);
            view-transition-name: topbar-nav;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: #fff;
            text-decoration: none;
            flex-shrink: 0;
        }
        .brand-logo {
            font-weight: 900;
            font-size: 21px;
            letter-spacing: 1px;
        }
        .nav-toggle {
            display: none;
            width: 42px;
            height: 42px;
            padding: 0;
            border-radius: 11px;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: rgba(255, 255, 255, 0.06);
            color: #fff;
            cursor: pointer;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 5px;
            flex-shrink: 0;
        }
        .nav-toggle span {
            display: block;
            width: 18px;
            height: 2px;
            border-radius: 2px;
            background: #fff;
            transition: transform 0.22s ease, opacity 0.22s ease;
        }
        .nav-backdrop {
            display: none;
        }
        .top-menu {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
            flex: 1;
            justify-content: center;
        }
        .side-nav-foot {
            display: none;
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
        .nav-dropdown.is-closing .dropdown-bridge {
            opacity: 0 !important;
            visibility: hidden !important;
            transform: translateY(6px) !important;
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
            view-transition-name: main-content;
            transition: opacity 0.16s ease;
        }
        .main.is-nav-leaving {
            opacity: 0.72;
        }
        @keyframes cmykPageEnter {
            from { opacity: 0.85; }
            to { opacity: 1; }
        }
        @supports not (view-transition-name: none) {
            .main {
                animation: cmykPageEnter 0.2s cubic-bezier(0.22, 1, 0.36, 1);
            }
        }
        ::view-transition-old(cmyk-bar),
        ::view-transition-new(cmyk-bar),
        ::view-transition-old(topbar-nav),
        ::view-transition-new(topbar-nav) {
            animation: none;
        }
        ::view-transition-old(main-content) {
            animation: cmykVtOut 0.14s cubic-bezier(0.4, 0, 1, 1) both;
        }
        ::view-transition-new(main-content) {
            animation: cmykVtIn 0.22s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        @keyframes cmykVtOut {
            from { opacity: 1; transform: translateY(0); }
            to { opacity: 0; transform: translateY(-4px); }
        }
        @keyframes cmykVtIn {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            ::view-transition-group(*),
            ::view-transition-old(*),
            ::view-transition-new(*) {
                animation: none !important;
            }
            .main, .cmyk-nav-progress {
                animation: none !important;
                transition: none !important;
            }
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

        .type-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: var(--space-4);
        }
        .type-tab {
            display: inline-flex;
            align-items: center;
            padding: 8px 14px;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--muted);
            text-decoration: none;
            font-size: 13px;
            font-weight: 800;
            transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
        }
        .type-tab:hover { border-color: #94a3b8; color: var(--text); }
        .type-tab.is-active {
            background: var(--ink);
            border-color: var(--ink);
            color: #fff;
        }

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
        .btn-icon {
            width: 34px;
            height: 32px;
            padding: 0;
            justify-content: center;
            font-size: 13px;
        }
        .btn-primary { background: var(--ink); color: #fff; border-color: var(--ink); }
        .btn-main {
            position: relative;
            overflow: hidden;
            isolation: isolate;
            min-width: 112px;
            padding: 11px 22px;
            border-radius: 11px;
            border: none;
            background: linear-gradient(135deg, #0b1220 0%, #164e75 100%);
            color: #fff;
            font-family: inherit;
            font-size: 14.5px;
            font-weight: 800;
            letter-spacing: 0.01em;
            cursor: pointer;
            box-shadow:
                0 10px 22px rgba(2, 132, 199, 0.28),
                0 2px 0 rgba(255, 255, 255, 0.08) inset;
            transition:
                transform 0.28s cubic-bezier(0.22, 1, 0.36, 1),
                box-shadow 0.28s cubic-bezier(0.22, 1, 0.36, 1),
                background 0.28s ease;
        }
        .btn-main::before {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(
                115deg,
                transparent 30%,
                rgba(255, 255, 255, 0.22) 48%,
                transparent 62%
            );
            transform: translateX(120%);
            transition: transform 0.55s cubic-bezier(0.22, 1, 0.36, 1);
            pointer-events: none;
            z-index: 0;
        }
        .btn-main::after {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 3px;
            background: linear-gradient(to left, #00aeef, #ec008c, #facc15);
            transform: scaleX(0.42);
            transform-origin: center;
            transition: transform 0.32s cubic-bezier(0.22, 1, 0.36, 1);
            z-index: 1;
        }
        .btn-main:hover {
            transform: translateY(-3px) scale(1.02);
            background: linear-gradient(135deg, #122033 0%, #0284c7 100%);
            box-shadow:
                0 16px 32px rgba(2, 132, 199, 0.4),
                0 0 0 4px rgba(0, 174, 239, 0.14),
                0 2px 0 rgba(255, 255, 255, 0.12) inset;
            color: #fff;
        }
        .btn-main:hover::before {
            transform: translateX(-120%);
        }
        .btn-main:hover::after {
            transform: scaleX(1);
        }
        .btn-main:active {
            transform: translateY(-1px) scale(0.99);
            box-shadow:
                0 8px 16px rgba(2, 132, 199, 0.28),
                0 2px 0 rgba(255, 255, 255, 0.08) inset;
        }
        .btn-main:focus-visible {
            outline: 3px solid rgba(0, 174, 239, 0.45);
            outline-offset: 2px;
        }
        @media (prefers-reduced-motion: reduce) {
            .btn-main,
            .btn-main::before,
            .btn-main::after {
                transition: none !important;
            }
            .btn-main:hover {
                transform: none;
            }
            .btn-main:hover::before {
                transform: none;
            }
        }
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
            /* الجداول تبقى جدول عادي — تمرير أفقي عبر .table-wrap */
        }

        @media (max-width: 960px) {
            .topbar-nav {
                padding: 10px 14px;
                gap: 10px;
            }
            .nav-toggle { display: inline-flex; }
            .topbar-nav .user-actions { display: none; }
            .nav-backdrop {
                display: block;
                position: fixed;
                inset: 0;
                background: rgba(15, 23, 42, 0.42);
                backdrop-filter: blur(10px);
                -webkit-backdrop-filter: blur(10px);
                opacity: 0;
                visibility: hidden;
                transition: opacity 0.22s ease, visibility 0.22s ease;
                z-index: 140;
            }
            body.nav-open .topbar-nav {
                z-index: 160;
            }
            .top-menu {
                position: fixed;
                top: 0;
                right: 0;
                width: min(320px, 88vw);
                height: 100dvh;
                height: 100vh;
                margin: 0;
                padding: 18px 14px 24px;
                background: #0b1220;
                border-left: 1px solid rgba(255, 255, 255, 0.08);
                box-shadow: -18px 0 40px rgba(2, 8, 23, 0.35);
                flex-direction: column;
                align-items: stretch;
                justify-content: flex-start;
                flex-wrap: nowrap;
                gap: 8px;
                overflow-y: auto;
                z-index: 150;
                transform: translateX(105%);
                transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1);
                backdrop-filter: none;
                -webkit-backdrop-filter: none;
                isolation: isolate;
            }
            .top-menu::before {
                content: "القائمة";
                display: block;
                font-size: 12px;
                font-weight: 800;
                color: #94a3b8;
                letter-spacing: 0.04em;
                margin: 4px 4px 10px;
            }
            .nav-link, .nav-trigger {
                width: 100%;
                justify-content: space-between;
                padding: 12px 14px;
                border-radius: 12px;
            }
            .nav-dropdown { width: 100%; }
            .dropdown-bridge {
                position: static;
                opacity: 1;
                visibility: visible;
                transform: none;
                padding: 0;
                min-width: 0;
                max-height: 0;
                overflow: hidden;
                transition: max-height 0.28s ease;
            }
            .nav-dropdown.is-open .dropdown-bridge,
            .nav-dropdown:focus-within .dropdown-bridge {
                max-height: 280px;
                padding-top: 6px;
            }
            .nav-dropdown:hover .dropdown-bridge {
                max-height: 0;
                padding-top: 0;
            }
            .nav-dropdown.is-open:hover .dropdown-bridge,
            .nav-dropdown:focus-within .dropdown-bridge {
                max-height: 280px;
                padding-top: 6px;
            }
            .nav-dropdown.is-open .nav-caret { transform: rotate(180deg); }
            .dropdown-menu {
                background: rgba(255, 255, 255, 0.04);
                border-color: rgba(255, 255, 255, 0.08);
                box-shadow: none;
            }
            .dropdown-item {
                color: #e2e8f0;
            }
            .dropdown-item:hover,
            .dropdown-item.active {
                background: rgba(2, 132, 199, 0.22);
                color: #fff;
            }
            .side-nav-foot {
                display: flex;
                flex-direction: column;
                gap: 12px;
                margin-top: auto;
                padding-top: 18px;
                border-top: 1px solid rgba(255, 255, 255, 0.1);
            }
            .side-nav-foot .user-chip {
                text-align: right;
            }
            .side-nav-foot .btn {
                width: 100%;
                justify-content: center;
                background: #fff;
            }
            body.nav-open { overflow: hidden; }
            body.nav-open .nav-backdrop {
                opacity: 1;
                visibility: visible;
            }
            body.nav-open .top-menu {
                transform: translateX(0);
            }
            body.nav-open .nav-toggle span:nth-child(1) {
                transform: translateY(7px) rotate(45deg);
            }
            body.nav-open .nav-toggle span:nth-child(2) { opacity: 0; }
            body.nav-open .nav-toggle span:nth-child(3) {
                transform: translateY(-7px) rotate(-45deg);
            }
        }
        .pa-breadcrumb {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 16px;
            font-size: 13px;
            font-weight: 700;
            flex-wrap: wrap;
        }
        .pa-breadcrumb-item {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: var(--muted);
            text-decoration: none;
            padding: 4px 10px;
            border-radius: 8px;
            transition: background 0.14s ease, color 0.14s ease;
        }
        .pa-breadcrumb-item:hover {
            background: var(--subtle);
            color: var(--cyan);
        }
        .pa-breadcrumb-item.is-current {
            color: var(--text);
            cursor: default;
        }
        .pa-breadcrumb-item.is-current:hover {
            background: none;
            color: var(--text);
        }
        .pa-breadcrumb-sep {
            color: var(--border);
            font-size: 15px;
            line-height: 1;
            user-select: none;
        }

        /* Tom Select — searchable selects (matches .input) */
        .ts-wrapper.single .ts-control {
            padding: 9px 12px;
            border-radius: 9px;
            border: 1px solid #cbd5e1;
            background: var(--subtle);
            font-family: inherit;
            font-size: 13.5px;
            min-height: 40px;
            box-shadow: none;
        }
        .ts-wrapper.single .ts-control input { font-family: inherit; }
        .ts-wrapper.focus .ts-control {
            outline: 2px solid var(--cyan-soft);
            border-color: var(--cyan);
            background: #fff;
            box-shadow: none;
        }
        .ts-dropdown {
            border-radius: 9px;
            border: 1px solid var(--border);
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.12);
            font-family: inherit;
            font-size: 13.5px;
            direction: rtl;
            text-align: right;
        }
        .ts-dropdown .option.active { background: var(--cyan-soft); color: var(--cyan); }
        .ts-wrapper { width: 100%; }
        .filters-bar .ts-wrapper { min-width: 140px; }

        .select-with-add {
            display: flex;
            align-items: stretch;
            gap: 8px;
        }
        .select-with-add .ts-wrapper,
        .select-with-add > select { flex: 1; min-width: 0; }
        .btn-select-add {
            flex: 0 0 40px;
            width: 40px;
            border-radius: 9px;
            border: 1px solid #cbd5e1;
            background: #0f172a;
            color: #fff;
            font-size: 22px;
            font-weight: 700;
            line-height: 1;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .btn-select-add:hover { background: #1e293b; }

        .cmyk-modal[hidden] { display: none !important; }
        .cmyk-modal {
            position: fixed;
            inset: 0;
            z-index: 300;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .cmyk-modal-backdrop {
            position: absolute;
            inset: 0;
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(3px);
        }
        .cmyk-modal-panel {
            position: relative;
            z-index: 1;
            width: min(520px, 100%);
            background: var(--surface);
            border-radius: 14px;
            border: 1px solid var(--border);
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.22);
            padding: var(--space-4);
            max-height: min(90vh, 720px);
            overflow: auto;
        }
        .cmyk-modal-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: var(--space-3);
        }
        .cmyk-modal-head h2 { margin: 0; font-size: 1.15rem; }
        .cmyk-modal-error {
            display: none;
            margin-bottom: var(--space-3);
            padding: 10px 12px;
            border-radius: 9px;
            background: var(--rose-soft);
            color: #881337;
            font-weight: 700;
            font-size: 13px;
        }
        .cmyk-modal-error.is-visible { display: block; }

        /* Navbar Notifications Bell */
        .nav-notif-wrap {
            position: relative;
        }
        .nav-notif-btn {
            position: relative;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: rgba(255, 255, 255, 0.06);
            color: #e2e8f0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 16px;
            transition: background 0.16s ease, color 0.16s ease, border-color 0.16s ease;
        }
        .nav-notif-btn:hover,
        .nav-notif-btn[aria-expanded="true"] {
            background: rgba(255, 255, 255, 0.16);
            color: #fff;
            border-color: rgba(255, 255, 255, 0.28);
        }
        .nav-notif-btn.has-unread {
            border-color: rgba(236, 0, 140, 0.55);
            color: #fff;
        }
        .nav-notif-btn.is-ringing i {
            animation: cmykBellRing 0.7s ease;
            transform-origin: top center;
        }
        @keyframes cmykBellRing {
            0%, 100% { transform: rotate(0); }
            20% { transform: rotate(16deg); }
            40% { transform: rotate(-14deg); }
            60% { transform: rotate(10deg); }
            80% { transform: rotate(-6deg); }
        }
        .nav-notif-badge {
            position: absolute;
            top: -5px;
            left: -5px;
            min-width: 19px;
            height: 19px;
            padding: 0 5px;
            border-radius: 999px;
            background: #ec008c;
            color: #fff;
            font-size: 11px;
            font-weight: 800;
            line-height: 19px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(236, 0, 140, 0.45);
        }
        .nav-notif-badge[hidden] { display: none; }
        .nav-notif-menu {
            position: absolute;
            top: calc(100% + 10px);
            left: 0;
            width: min(360px, 90vw);
            background: var(--surface);
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 14px;
            box-shadow: 0 18px 42px rgba(15, 23, 42, 0.2);
            z-index: 220;
            overflow: hidden;
        }
        .nav-notif-menu[hidden] { display: none; }
        .nav-notif-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 12px 14px;
            background: var(--subtle);
            border-bottom: 1px solid var(--border);
        }
        .nav-notif-head strong { font-size: 13.5px; }
        .nav-notif-readall {
            border: 0;
            background: transparent;
            color: var(--cyan);
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            padding: 2px 6px;
            border-radius: 6px;
        }
        .nav-notif-readall:hover { background: var(--cyan-soft); }
        .nav-notif-list {
            max-height: 320px;
            overflow-y: auto;
        }
        .nav-notif-item {
            display: block;
            padding: 11px 14px;
            text-decoration: none;
            color: var(--text);
            border-bottom: 1px solid var(--border);
            transition: background 0.14s ease;
        }
        .nav-notif-item:hover { background: var(--subtle); }
        .nav-notif-item:last-child { border-bottom: none; }
        .nav-notif-item-title {
            font-size: 13px;
            font-weight: 800;
            color: var(--cyan);
            margin-bottom: 2px;
        }
        .nav-notif-item-msg {
            font-size: 12.5px;
            color: var(--text);
            line-height: 1.45;
        }
        .nav-notif-item-time {
            font-size: 11px;
            color: var(--muted);
            margin-top: 3px;
        }
        .nav-notif-empty {
            padding: 22px 14px;
            text-align: center;
            color: var(--muted);
            font-size: 13px;
        }
        .nav-notif-foot {
            padding: 10px 14px;
            background: var(--subtle);
            border-top: 1px solid var(--border);
            text-align: center;
        }
        .nav-notif-foot a {
            color: var(--cyan);
            font-weight: 800;
            font-size: 12.5px;
            text-decoration: none;
        }
        .nav-notif-foot a:hover { text-decoration: underline; }
        .cmyk-notif-toast {
            position: fixed;
            bottom: 22px;
            left: 22px;
            z-index: 420;
            width: min(360px, calc(100vw - 32px));
            background: #0f172a;
            color: #fff;
            border-radius: 14px;
            padding: 14px 16px;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.28);
            border-right: 4px solid #ec008c;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .cmyk-notif-toast[hidden] { display: none; }
        .cmyk-notif-toast-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
    </style>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.default.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <script type="speculationrules">
        {
            "prefetch": [
                {
                    "where": {
                        "and": [
                            { "selector_matches": ".topbar-nav a[href]" },
                            { "not": { "selector_matches": "[target='_blank']" } }
                        ]
                    },
                    "eagerness": "moderate"
                }
            ]
        }
    </script>
    @stack('styles')
</head>
<body>
    <div class="cmyk-bar"><span class="cmyk-nav-progress" id="navProgressBar" aria-hidden="true"></span></div>
    <div class="nav-backdrop" id="navBackdrop" hidden></div>

    @if(auth()->check() && auth()->user()->isStaff())
        @php
            $canViewPortalInbox = auth()->user()->hasPermission('orders.view');
            $adminNotifSvc = $canViewPortalInbox ? app(\App\Services\AdminNotificationService::class) : null;
            $adminUnreadNotifications = $adminNotifSvc ? $adminNotifSvc->unreadForUser(auth()->user(), 8) : collect();
            $adminUnreadCount = $adminNotifSvc ? $adminNotifSvc->unreadCountForUser(auth()->user()) : 0;
        @endphp
        <div class="shell">
            <header class="topbar-nav">
                <a href="{{ route('admin.dashboard') }}" class="brand">
                    <span class="brand-logo">CMYK</span>
                    <span class="badge b-c">ERP</span>
                </a>

                <nav class="top-menu" id="sideNav" aria-label="القائمة الرئيسية">
                    @if (auth()->user()->hasPermission('dashboard.view'))
                        <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">الرئيسية</a>
                    @endif

                    @if (auth()->user()->hasAnyPermission('accounts.view', 'customer_categories.view'))
                        <div class="nav-dropdown">
                            <button type="button" class="nav-trigger {{ request()->routeIs('admin.accounts.*', 'admin.customer-categories.*') ? 'active' : '' }}" data-nav-accordion aria-expanded="false">
                                <span>الحسابات</span>
                                <span class="nav-caret">▾</span>
                            </button>
                            <div class="dropdown-bridge">
                                <div class="dropdown-menu">
                                    @if (auth()->user()->hasPermission('accounts.view'))
                                        <a href="{{ route('admin.accounts.index', ['type' => 'customer']) }}" class="dropdown-item {{ request('type') === 'customer' && request()->routeIs('admin.accounts.*') ? 'active' : '' }}">العملاء</a>
                                        <a href="{{ route('admin.accounts.index', ['type' => 'supplier']) }}" class="dropdown-item {{ request('type') === 'supplier' ? 'active' : '' }}">الموردين</a>
                                        <a href="{{ route('admin.accounts.index', ['type' => 'cashbox']) }}" class="dropdown-item {{ request('type') === 'cashbox' ? 'active' : '' }}">الصناديق</a>
                                        <a href="{{ route('admin.accounts.index', ['type' => 'bank']) }}" class="dropdown-item {{ request('type') === 'bank' ? 'active' : '' }}">البنوك</a>
                                        <a href="{{ route('admin.accounts.index', ['type' => 'warehouse']) }}" class="dropdown-item {{ request('type') === 'warehouse' ? 'active' : '' }}">المخازن</a>
                                        <a href="{{ route('admin.accounts.index', ['type' => 'employee']) }}" class="dropdown-item {{ request('type') === 'employee' ? 'active' : '' }}">الموظفين</a>
                                        <a href="{{ route('admin.accounts.index', ['type' => 'expense']) }}" class="dropdown-item {{ request('type') === 'expense' ? 'active' : '' }}">المصروفات</a>
                                        <a href="{{ route('admin.accounts.index', ['type' => 'revenue']) }}" class="dropdown-item {{ request('type') === 'revenue' ? 'active' : '' }}">الإيرادات</a>
                                    @endif
                                    @if (auth()->user()->hasPermission('customer_categories.view'))
                                        <a href="{{ route('admin.customer-categories.index') }}" class="dropdown-item {{ request()->routeIs('admin.customer-categories.*') ? 'active' : '' }}">فئات العملاء</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    @if (auth()->user()->hasAnyPermission('items.view', 'item_groups.view'))
                        <div class="nav-dropdown">
                            <button type="button" class="nav-trigger {{ request()->routeIs('admin.activities.*', 'admin.items.*', 'admin.groups.*') ? 'active' : '' }}" data-nav-accordion aria-expanded="false">
                                <span>المخزون</span>
                                <span class="nav-caret">▾</span>
                            </button>
                            <div class="dropdown-bridge">
                                <div class="dropdown-menu">
                                    @if (auth()->user()->hasPermission('items.view'))
                                        <a href="{{ route('admin.activities.index') }}" class="dropdown-item {{ request()->routeIs('admin.activities.*') ? 'active' : '' }}">الأنشطة والأصناف</a>
                                    @endif
                                    @if (auth()->user()->hasPermission('item_groups.view'))
                                        <a href="{{ route('admin.groups.index') }}" class="dropdown-item {{ request()->routeIs('admin.groups.*') ? 'active' : '' }}">المجموعات</a>
                                    @endif
                                    @if (auth()->user()->hasPermission('items.view'))
                                        <a href="{{ route('admin.items.index') }}" class="dropdown-item {{ request()->routeIs('admin.items.index') ? 'active' : '' }}">كل الأصناف</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    @if (auth()->user()->hasAnyPermission('purchase_orders.view', 'purchase_invoices.view', 'orders.view', 'sales_invoices.view', 'vouchers.view', 'transfers.view'))
                        <div class="nav-dropdown">
                            <button type="button" class="nav-trigger {{ request()->routeIs('admin.po.*', 'admin.purchase-invoices.*', 'admin.orders.*', 'admin.portal-orders.*', 'admin.kanban', 'admin.sales-invoices.*', 'admin.vouchers.*', 'admin.transfers.*') ? 'active' : '' }}" data-nav-accordion aria-expanded="false">
                                <span>العمليات</span>
                                <span class="nav-caret">▾</span>
                            </button>
                            <div class="dropdown-bridge">
                                <div class="dropdown-menu">
                                    @if (auth()->user()->hasPermission('purchase_orders.view'))
                                        <a href="{{ route('admin.po.index') }}" class="dropdown-item {{ request()->routeIs('admin.po.*') ? 'active' : '' }}">أوامر الشراء</a>
                                    @endif
                                    @if (auth()->user()->hasPermission('purchase_invoices.view'))
                                        <a href="{{ route('admin.purchase-invoices.index') }}" class="dropdown-item {{ request()->routeIs('admin.purchase-invoices.*') ? 'active' : '' }}">فواتير الشراء</a>
                                    @endif
                                    @if (auth()->user()->hasPermission('orders.view'))
                                        <a href="{{ route('admin.orders.index') }}" class="dropdown-item {{ request()->routeIs('admin.orders.*', 'admin.kanban') ? 'active' : '' }}">الطلبات</a>
                                        <a href="{{ route('admin.portal-orders.index') }}" class="dropdown-item {{ request()->routeIs('admin.portal-orders.*') ? 'active' : '' }}">
                                            <span>طلبات العملاء</span>
                                            <span class="badge b-m" data-notif-menu-badge @if($adminUnreadCount === 0) hidden @endif>{{ $adminUnreadCount }}</span>
                                        </a>
                                    @endif
                                    @if (auth()->user()->hasPermission('sales_invoices.view'))
                                        <a href="{{ route('admin.sales-invoices.index') }}" class="dropdown-item {{ request()->routeIs('admin.sales-invoices.*') ? 'active' : '' }}">فواتير البيع</a>
                                    @endif
                                    @if (auth()->user()->hasPermission('vouchers.view'))
                                        <a href="{{ route('admin.vouchers.index') }}" class="dropdown-item {{ request()->routeIs('admin.vouchers.*') ? 'active' : '' }}">السندات</a>
                                    @endif
                                    @if (auth()->user()->hasPermission('transfers.view'))
                                        <a href="{{ route('admin.transfers.index') }}" class="dropdown-item {{ request()->routeIs('admin.transfers.*') ? 'active' : '' }}">التحويلات</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    @if (auth()->user()->hasPermission('reports.view'))
                        <a href="{{ route('admin.reports.index') }}" class="nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">التقارير</a>
                    @endif
                    @if (auth()->user()->hasPermission('users.view'))
                        <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">المستخدمون</a>
                    @endif
                    @if (auth()->user()->hasPermission('settings.view'))
                        <a href="{{ route('admin.settings.index') }}" class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">الإعدادات</a>
                    @endif

                    <div class="side-nav-foot">
                        @if ($canViewPortalInbox)
                            <a href="{{ route('admin.portal-orders.index') }}" class="nav-link {{ request()->routeIs('admin.portal-orders.*') ? 'active' : '' }}">
                                <span>طلبات العملاء الواردة</span>
                                <span class="badge b-m" data-notif-menu-badge @if($adminUnreadCount === 0) hidden @endif>{{ $adminUnreadCount }}</span>
                            </a>
                        @endif
                        <div class="user-chip">
                            <strong>{{ auth()->user()->name }}</strong>
                            <small>{{ auth()->user()->roleLabel() }}</small>
                        </div>
                        <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                            @csrf
                            <button type="submit" class="btn" title="خروج" aria-label="خروج">
                                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                                <span>خروج</span>
                            </button>
                        </form>
                    </div>
                </nav>

                <div class="user-actions">
                    @if ($canViewPortalInbox)
                        <div class="nav-notif-wrap" id="adminNotifWrap">
                            <button
                                type="button"
                                class="nav-notif-btn {{ $adminUnreadCount > 0 ? 'has-unread' : '' }}"
                                id="adminNotifBtn"
                                aria-label="إشعارات طلبات العملاء"
                                aria-expanded="false"
                                aria-controls="adminNotifMenu"
                            >
                                <i class="fa-solid fa-bell" aria-hidden="true"></i>
                                <span class="nav-notif-badge" id="adminNotifBadge" @if($adminUnreadCount === 0) hidden @endif>{{ $adminUnreadCount }}</span>
                            </button>

                            <div class="nav-notif-menu" id="adminNotifMenu" hidden>
                                <div class="nav-notif-head">
                                    <strong>إشعارات طلبات العملاء</strong>
                                    <button type="button" class="nav-notif-readall" id="adminNotifReadAll" @if($adminUnreadCount === 0) hidden @endif>
                                        تحديد الكل كمقروء
                                    </button>
                                </div>
                                <div class="nav-notif-list" id="adminNotifList">
                                    @forelse ($adminUnreadNotifications as $note)
                                        <a
                                            href="{{ $note->order_id ? route('admin.orders.show', $note->order_id) : route('admin.portal-orders.index') }}"
                                            class="nav-notif-item"
                                            data-notif-id="{{ $note->id }}"
                                            data-read-url="{{ route('admin.notifications.read', $note) }}"
                                        >
                                            <div class="nav-notif-item-title">{{ $note->title }}</div>
                                            <div class="nav-notif-item-msg">{{ $note->message }}</div>
                                            <div class="nav-notif-item-time">{{ $note->created_at?->diffForHumans() }}</div>
                                        </a>
                                    @empty
                                        <div class="nav-notif-empty">لا توجد إشعارات جديدة حالياً.</div>
                                    @endforelse
                                </div>
                                <div class="nav-notif-foot">
                                    <a href="{{ route('admin.portal-orders.index') }}">عرض كل طلبات العملاء</a>
                                </div>
                            </div>
                        </div>
                    @endif
                    <div class="user-chip">
                        <strong>{{ auth()->user()->name }}</strong>
                        <small>{{ auth()->user()->roleLabel() }}</small>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                        @csrf
                        <button type="submit" class="btn" title="خروج" aria-label="خروج">
                            <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                            <span>خروج</span>
                        </button>
                    </form>
                </div>

                <button type="button" class="nav-toggle" id="navToggle" aria-label="فتح القائمة" aria-controls="sideNav" aria-expanded="false">
                    <span></span><span></span><span></span>
                </button>
            </header>
            <main class="main">
                @include('shared.flash')
                @yield('content')
            </main>
        </div>
        @if ($canViewPortalInbox)
            <div class="cmyk-notif-toast" id="adminNotifToast" hidden>
                <div>
                    <strong id="adminNotifToastTitle" style="display:block;font-size:13.5px;"></strong>
                    <span id="adminNotifToastMsg" style="font-size:12.5px;color:#cbd5e1;"></span>
                </div>
                <div class="cmyk-notif-toast-actions">
                    <a href="{{ route('admin.portal-orders.index') }}" id="adminNotifToastLink" class="btn btn-primary" style="padding:4px 10px;font-size:12px;">عرض الطلب</a>
                    <button type="button" id="adminNotifToastClose" class="btn" style="padding:4px 10px;font-size:12px;">إغلاق</button>
                </div>
            </div>
        @endif
    @else
        <div class="shell">
            <header class="topbar-nav">
                <a href="{{ route('portal.lookup') }}" class="brand">
                    <span class="brand-logo">CMYK</span>
                    <span class="badge b-c">متابعة الطلب</span>
                </a>
                <nav class="top-menu" id="sideNav" aria-label="قائمة متابعة الطلب">
                    <a href="{{ route('portal.lookup') }}" class="nav-link {{ request()->routeIs('portal.lookup') ? 'active' : '' }}">متابعة الطلب</a>
                    @if (session()->has(\App\Support\PortalAccess::SESSION_KEY))
                        <a href="{{ route('portal.account') }}" class="nav-link {{ request()->routeIs('portal.account') ? 'active' : '' }}">حسابي</a>
                    @endif
                    <a href="{{ route('login') }}" class="nav-link">دخول الموظفين</a>
                    <div class="side-nav-foot">
                        <div class="user-chip">
                            <strong>بوابة المتابعة</strong>
                            <small>بدون حساب عميل</small>
                        </div>
                        @if (session()->has(\App\Support\PortalAccess::SESSION_KEY))
                            <form method="POST" action="{{ route('portal.leave') }}" style="margin:0;">
                                @csrf
                                <button type="submit" class="btn" title="إنهاء المتابعة" aria-label="إنهاء المتابعة">
                                    <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                                    <span>إنهاء المتابعة</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </nav>
                <div class="user-actions">
                    <div class="user-chip">
                        <strong>بوابة المتابعة</strong>
                        <small>رقم الطلب + الهاتف</small>
                    </div>
                    @if (session()->has(\App\Support\PortalAccess::SESSION_KEY))
                        <form method="POST" action="{{ route('portal.leave') }}" style="margin:0;">
                            @csrf
                            <button type="submit" class="btn" title="إنهاء المتابعة" aria-label="إنهاء المتابعة">
                                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                                <span>إنهاء المتابعة</span>
                            </button>
                        </form>
                    @endif
                </div>
                <button type="button" class="nav-toggle" id="navToggle" aria-label="فتح القائمة" aria-controls="sideNav" aria-expanded="false">
                    <span></span><span></span><span></span>
                </button>
            </header>
            <main class="main">
                @include('shared.flash')
                @yield('content')
            </main>
        </div>
    @endif

    @if(auth()->check() && auth()->user()->isStaff())
        <div class="cmyk-modal" id="quickCreateModal" hidden>
            <div class="cmyk-modal-backdrop" data-quick-close></div>
            <div class="cmyk-modal-panel" role="dialog" aria-modal="true" aria-labelledby="quickCreateTitle">
                <div class="cmyk-modal-head">
                    <h2 id="quickCreateTitle">إضافة جديدة</h2>
                    <button type="button" class="btn" data-quick-close aria-label="إغلاق">إغلاق</button>
                </div>
                <div class="cmyk-modal-error" id="quickCreateError"></div>
                <form id="quickCreateForm">
                    <div id="quickCreateFields" class="form-section"></div>
                    <div class="form-toolbar" style="margin-top: var(--space-3);">
                        <div></div>
                        <div class="form-toolbar-actions">
                            <button type="button" class="btn" data-quick-close>إلغاء</button>
                            <button type="submit" class="btn-main">حفظ</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <script>
        (function () {
            const toggle = document.getElementById('navToggle');
            const backdrop = document.getElementById('navBackdrop');
            if (!toggle || !backdrop) return;

            const setOpen = (open) => {
                document.body.classList.toggle('nav-open', open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                toggle.setAttribute('aria-label', open ? 'إغلاق القائمة' : 'فتح القائمة');
                backdrop.hidden = !open;
            };

            toggle.addEventListener('click', () => setOpen(!document.body.classList.contains('nav-open')));
            backdrop.addEventListener('click', () => setOpen(false));

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') setOpen(false);
            });

            document.querySelectorAll('[data-nav-accordion]').forEach((btn) => {
                btn.addEventListener('click', (e) => {
                    if (window.matchMedia('(min-width: 961px)').matches) return;
                    e.preventDefault();
                    const parent = btn.closest('.nav-dropdown');
                    const willOpen = !parent.classList.contains('is-open');
                    document.querySelectorAll('.nav-dropdown.is-open').forEach((el) => {
                        if (el !== parent) {
                            el.classList.remove('is-open');
                            el.querySelector('[data-nav-accordion]')?.setAttribute('aria-expanded', 'false');
                        }
                    });
                    parent.classList.toggle('is-open', willOpen);
                    btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                });
            });

            window.addEventListener('resize', () => {
                if (window.matchMedia('(min-width: 961px)').matches) setOpen(false);
            });

            const progressBar = document.getElementById('navProgressBar');
            const mainEl = document.querySelector('main.main');
            const supportsCrossDocVT = 'onpageswap' in window || typeof CSSViewTransitionRule !== 'undefined';

            const resetNavFeedback = () => {
                progressBar?.classList.remove('is-loading');
                mainEl?.classList.remove('is-nav-leaving');
                document.querySelectorAll('.nav-dropdown.is-closing').forEach((el) => el.classList.remove('is-closing'));
            };

            window.addEventListener('pageshow', resetNavFeedback);

            document.querySelectorAll('.topbar-nav a[href]').forEach((link) => {
                link.addEventListener('click', (e) => {
                    if (
                        e.defaultPrevented ||
                        e.button !== 0 ||
                        e.metaKey ||
                        e.ctrlKey ||
                        e.shiftKey ||
                        e.altKey ||
                        link.target === '_blank'
                    ) {
                        return;
                    }

                    const rawHref = link.getAttribute('href') || '';
                    if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('javascript:')) {
                        return;
                    }

                    const dest = new URL(link.href, window.location.origin);
                    if (dest.origin !== window.location.origin) {
                        return;
                    }
                    if (dest.pathname === window.location.pathname && dest.search === window.location.search) {
                        setOpen(false);
                        return;
                    }

                    document.querySelectorAll('.topbar-nav .nav-link.active, .topbar-nav .nav-trigger.active, .topbar-nav .dropdown-item.active')
                        .forEach((el) => el.classList.remove('active'));
                    if (link.classList.contains('nav-link') || link.classList.contains('dropdown-item')) {
                        link.classList.add('active');
                    }
                    const dropdown = link.closest('.nav-dropdown');
                    if (dropdown) {
                        dropdown.querySelector('.nav-trigger')?.classList.add('active');
                        dropdown.classList.add('is-closing');
                    }

                    setOpen(false);
                    progressBar?.classList.add('is-loading');
                    if (!supportsCrossDocVT && mainEl) {
                        mainEl.classList.add('is-nav-leaving');
                    }
                });
            });
        })();
    </script>
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>
    <script>
        window.CMYK_QUICK = {
            @if(auth()->check() && auth()->user()->isStaff())
            enabled: true,
            metaUrl: @json(route('admin.quick.meta')),
            routes: {
                account: @json(route('admin.quick.accounts')),
                supplier: @json(route('admin.quick.suppliers')),
                customer: @json(route('admin.quick.customers')),
                item: @json(route('admin.quick.items')),
                customer_category: @json(route('admin.quick.customer-categories')),
            },
            accountTypes: @json(\App\Http\Controllers\Admin\AccountingController::ACCOUNT_TYPES),
            @else
            enabled: false,
            @endif
            meta: null,
        };

        window.initSearchableSelects = function (root) {
            if (typeof TomSelect === 'undefined') return;
            const scope = root || document;
            const nodes = scope.matches?.('select') && !scope.matches('[data-no-search]')
                ? [scope]
                : Array.from(scope.querySelectorAll('select:not([data-no-search])'));

            nodes.forEach((el) => {
                if (el.tomselect || el.dataset.noSearch !== undefined) return;
                new TomSelect(el, {
                    allowEmptyOption: true,
                    create: false,
                    maxOptions: null,
                    placeholder: el.getAttribute('data-placeholder') || 'ابحث…',
                    plugins: ['dropdown_input'],
                    render: {
                        no_results: () => '<div class="no-results">لا توجد نتائج</div>',
                    },
                });
                if (window.CMYK_QUICK?.enabled) {
                    window.attachQuickCreate(el);
                }
            });
        };

        window.resolveQuickCreateKind = function (el) {
            if (el.dataset.noQuickCreate !== undefined) return null;
            if (el.closest('.filters-bar')) return null;

            const explicit = el.dataset.quickCreate;
            if (explicit) {
                return {
                    kind: explicit,
                    accountTypes: (el.dataset.accountTypes || '').split(',').map((s) => s.trim()).filter(Boolean),
                };
            }

            const name = (el.getAttribute('name') || '').replace(/\[\]$/, '');
            const base = name.includes('.') ? name.split('.').pop() : name;
            const key = base.includes('[') ? base.replace(/.*\[(\w+)\]$/, '$1') : base;

            if (key === 'supplier_id') return { kind: 'supplier', accountTypes: [] };
            if (key === 'customer_id') return { kind: 'customer', accountTypes: [] };
            if (key === 'item_id') return { kind: 'item', accountTypes: [] };
            if (key === 'customer_category_id') return { kind: 'customer_category', accountTypes: [] };
            if (key === 'cash_account_id') return { kind: 'account', accountTypes: ['cashbox', 'bank'] };
            if (key === 'counter_account_id') {
                const types = (el.dataset.accountTypes || 'expense,revenue,cashbox,bank')
                    .split(',').map((s) => s.trim()).filter(Boolean);
                return { kind: 'account', accountTypes: types };
            }

            return null;
        };

        window.attachQuickCreate = function (el) {
            if (!window.CMYK_QUICK?.enabled || el.dataset.quickAttached) return;
            const cfg = window.resolveQuickCreateKind(el);
            if (!cfg) return;

            el.dataset.quickAttached = '1';
            const tsWrap = el.tomselect?.wrapper || null;
            let wrap = el.closest('.select-with-add') || tsWrap?.closest('.select-with-add');

            if (!wrap) {
                wrap = document.createElement('div');
                wrap.className = 'select-with-add';
                const anchor = tsWrap || el;
                anchor.parentNode.insertBefore(wrap, anchor);
                if (el.parentNode !== wrap) wrap.appendChild(el);
                if (tsWrap && tsWrap.parentNode !== wrap) wrap.appendChild(tsWrap);
            }

            if (wrap.querySelector('.btn-select-add')) return;

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn-select-add';
            btn.title = 'إضافة جديد';
            btn.setAttribute('aria-label', 'إضافة جديد');
            btn.textContent = '+';
            btn.addEventListener('click', () => window.openQuickCreate(el, cfg));
            wrap.appendChild(btn);
        };

        window.openQuickCreate = async function (selectEl, cfg) {
            const modal = document.getElementById('quickCreateModal');
            const form = document.getElementById('quickCreateForm');
            const fields = document.getElementById('quickCreateFields');
            const title = document.getElementById('quickCreateTitle');
            const errorBox = document.getElementById('quickCreateError');
            if (!modal || !form || !fields) return;

            errorBox.classList.remove('is-visible');
            errorBox.textContent = '';
            form.dataset.kind = cfg.kind;
            form.dataset.selectId = selectEl.id || '';
            form._targetSelect = selectEl;
            form._cfg = cfg;

            if (!window.CMYK_QUICK.meta) {
                try {
                    const res = await fetch(window.CMYK_QUICK.metaUrl, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    window.CMYK_QUICK.meta = await res.json();
                } catch (e) {
                    window.CMYK_QUICK.meta = { item_groups: [], customer_categories: [], account_types: window.CMYK_QUICK.accountTypes };
                }
            }

            const labels = { account: 'حساب جديد', supplier: 'مورد جديد', customer: 'عميل جديد', item: 'صنف جديد', customer_category: 'فئة عملاء جديدة' };
            title.textContent = labels[cfg.kind] || 'إضافة جديدة';
            fields.innerHTML = window.buildQuickCreateFields(cfg);
            window.initSearchableSelects(fields);
            modal.hidden = false;
            fields.querySelector('input, select')?.focus();
        };

        window.buildQuickCreateFields = function (cfg) {
            if (cfg.kind === 'supplier') {
                return `
                    <div class="grid-2">
                        <div class="field"><label>اسم المورد *</label><input name="name" class="input" required></div>
                        <div class="field"><label>النوع *</label>
                            <select name="type" class="input" required>
                                <option value="material">مورد خامات</option>
                                <option value="outsource">تشغيل خارجي</option>
                            </select>
                        </div>
                        <div class="field"><label>تليفون</label><input name="phone" class="input"></div>
                        <div class="field"><label>التخصص</label><input name="specialty" class="input"></div>
                    </div>`;
            }

            if (cfg.kind === 'customer_category') {
                return `
                    <div class="grid-2">
                        <div class="field"><label>اسم الفئة *</label><input name="name" class="input" required placeholder="جملة / تجزئة / وكيل"></div>
                    </div>`;
            }

            const customerCategories = (window.CMYK_QUICK.meta?.customer_categories || [])
                .map((c) => `<option value="${c.id}">${c.name}</option>`).join('');
            const categoryField = `
                <div class="field"><label>فئة العميل</label>
                    <select name="customer_category_id" class="input" data-no-quick-create>
                        <option value="">— اختر الفئة —</option>${customerCategories}
                    </select>
                </div>`;

            if (cfg.kind === 'customer') {
                return `
                    <div class="grid-2">
                        <div class="field"><label>اسم العميل *</label><input name="name" class="input" required></div>
                        <div class="field"><label>تليفون</label><input name="phone" class="input"></div>
                        <div class="field"><label>عنوان</label><input name="address" class="input"></div>
                        <div class="field"><label>حد ائتمان *</label><input type="number" step="0.01" min="0" name="credit_limit" class="input" value="20000" required></div>
                        ${categoryField}
                    </div>`;
            }

            if (cfg.kind === 'item') {
                const groups = (window.CMYK_QUICK.meta?.item_groups || [])
                    .map((g) => `<option value="${g.id}">${g.name}</option>`).join('');
                return `
                    <div class="grid-2">
                        <div class="field"><label>اسم الصنف *</label><input name="name" class="input" required></div>
                        <div class="field"><label>المجموعة *</label>
                            <select name="item_group_id" class="input" required>
                                <option value="">— اختر —</option>${groups}
                            </select>
                        </div>
                        <div class="field"><label>السعر *</label><input type="number" step="0.01" min="0" name="base_price" class="input" value="0" required></div>
                        <div class="field"><label>النشاط</label>
                            <select name="activity_type" class="input">
                                <option value="offset">أوفست</option>
                                <option value="screen">سلك سكرين</option>
                                <option value="signage">يفط</option>
                                <option value="digital">ديجيتال</option>
                            </select>
                        </div>
                    </div>`;
            }

            // account
            const allTypes = window.CMYK_QUICK.accountTypes || {};
            const allowed = cfg.accountTypes?.length ? cfg.accountTypes : Object.keys(allTypes);
            const typeOptions = allowed.map((key) => {
                const label = allTypes[key] || key;
                return `<option value="${key}">${label}</option>`;
            }).join('');
            const showCredit = allowed.includes('customer');

            return `
                <div class="grid-2">
                    <div class="field"><label>اسم الحساب *</label><input name="name" class="input" required></div>
                    <div class="field"><label>التصنيف *</label>
                        <select name="type" class="input" required>${typeOptions}</select>
                    </div>
                    <div class="field"><label>تليفون</label><input name="phone" class="input"></div>
                    <div class="field"><label>عنوان</label><input name="address" class="input"></div>
                    ${showCredit ? '<div class="field"><label>حد ائتمان</label><input type="number" step="0.01" min="0" name="credit_limit" class="input" value="0"></div>' : ''}
                    ${showCredit ? categoryField : '<div class="field"><label>تصنيف إضافي</label><input name="classification" class="input"></div>'}
                </div>`;
        };

        window.closeQuickCreate = function () {
            const modal = document.getElementById('quickCreateModal');
            if (modal) modal.hidden = true;
        };

        document.addEventListener('DOMContentLoaded', () => {
            window.initSearchableSelects(document);

            const modal = document.getElementById('quickCreateModal');
            const form = document.getElementById('quickCreateForm');
            if (!modal || !form) return;

            modal.querySelectorAll('[data-quick-close]').forEach((el) => {
                el.addEventListener('click', () => window.closeQuickCreate());
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !modal.hidden) window.closeQuickCreate();
            });

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const errorBox = document.getElementById('quickCreateError');
                errorBox.classList.remove('is-visible');
                const kind = form.dataset.kind;
                const url = window.CMYK_QUICK.routes[kind];
                const selectEl = form._targetSelect;
                if (!url || !selectEl) return;

                const fd = new FormData(form);
                try {
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        },
                        body: fd,
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        const msg = data.message
                            || (data.errors ? Object.values(data.errors).flat().join(' ') : null)
                            || 'تعذر الحفظ.';
                        errorBox.textContent = msg;
                        errorBox.classList.add('is-visible');
                        return;
                    }

                    const opt = data.option;
                    if (selectEl.tomselect) {
                        selectEl.tomselect.addOption({ value: String(opt.id), text: opt.text });
                        selectEl.tomselect.addItem(String(opt.id));
                    } else {
                        const option = new Option(opt.text, opt.id, true, true);
                        selectEl.add(option);
                        selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                    }

                    if (kind === 'item' && opt.base_price != null) {
                        const row = selectEl.closest('tr');
                        const priceInput = row?.querySelector('.pi-price, .po-price');
                        if (priceInput && !priceInput.value) {
                            priceInput.value = Number(opt.base_price).toFixed(2);
                            priceInput.dispatchEvent(new Event('input', { bubbles: true }));
                        }
                    }

                    window.closeQuickCreate();
                } catch (err) {
                    errorBox.textContent = 'خطأ في الاتصال.';
                    errorBox.classList.add('is-visible');
                }
            });
        });

        @if(auth()->check() && auth()->user()->isStaff() && auth()->user()->hasPermission('orders.view'))
        (function () {
            const wrap = document.getElementById('adminNotifWrap');
            const btn = document.getElementById('adminNotifBtn');
            const menu = document.getElementById('adminNotifMenu');
            const badge = document.getElementById('adminNotifBadge');
            const list = document.getElementById('adminNotifList');
            const readAllBtn = document.getElementById('adminNotifReadAll');
            const toast = document.getElementById('adminNotifToast');
            const toastTitle = document.getElementById('adminNotifToastTitle');
            const toastMsg = document.getElementById('adminNotifToastMsg');
            const toastLink = document.getElementById('adminNotifToastLink');
            const toastClose = document.getElementById('adminNotifToastClose');

            if (!wrap || !btn || !menu || !badge || !list) return;

            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const feedUrl = @json(route('admin.notifications.feed'));
            const readAllUrl = @json(route('admin.notifications.read-all'));
            let knownIds = new Set(
                Array.from(list.querySelectorAll('[data-notif-id]')).map((el) => Number(el.dataset.notifId))
            );
            let toastTimer = null;
            let polling = false;
            let audioCtx = null;

            function playChime() {
                try {
                    const Ctx = window.AudioContext || window.webkitAudioContext;
                    if (!Ctx) return;
                    if (!audioCtx) audioCtx = new Ctx();
                    if (audioCtx.state === 'suspended') audioCtx.resume().catch(() => {});
                    const now = audioCtx.currentTime;
                    [660, 880].forEach((freq, idx) => {
                        const osc = audioCtx.createOscillator();
                        const gain = audioCtx.createGain();
                        osc.type = 'sine';
                        osc.frequency.value = freq;
                        gain.gain.setValueAtTime(0.001, now + idx * 0.11);
                        gain.gain.exponentialRampToValueAtTime(0.06, now + idx * 0.11 + 0.02);
                        gain.gain.exponentialRampToValueAtTime(0.0001, now + idx * 0.11 + 0.22);
                        osc.connect(gain);
                        gain.connect(audioCtx.destination);
                        osc.start(now + idx * 0.11);
                        osc.stop(now + idx * 0.11 + 0.24);
                    });
                } catch {}
            }

            async function refreshLivePortalOrdersTable() {
                const liveRegion = document.getElementById('portalOrdersLiveRegion');
                if (!liveRegion) return;
                try {
                    const res = await fetch(window.location.href, {
                        cache: 'no-store',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    if (!res.ok) return;
                    const html = await res.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const nextRegion = doc.getElementById('portalOrdersLiveRegion');
                    if (nextRegion) {
                        liveRegion.innerHTML = nextRegion.innerHTML;
                    }
                } catch {}
            }

            function escapeHtml(str) {
                const div = document.createElement('div');
                div.textContent = str ?? '';
                return div.innerHTML;
            }

            function renderFeed(data, notifyNew) {
                const count = Number(data.unread_count || 0);
                badge.textContent = String(count);
                badge.hidden = count <= 0;
                btn.classList.toggle('has-unread', count > 0);
                if (readAllBtn) readAllBtn.hidden = count <= 0;
                document.querySelectorAll('[data-notif-menu-badge]').forEach((el) => {
                    el.textContent = String(count);
                    el.hidden = count <= 0;
                });

                const items = Array.isArray(data.notifications) ? data.notifications : [];
                if (items.length === 0) {
                    list.innerHTML = '<div class="nav-notif-empty">لا توجد إشعارات جديدة حالياً.</div>';
                    knownIds = new Set();
                    return;
                }

                let newestUnseen = null;
                const nextIds = new Set();
                list.innerHTML = items.map((n) => {
                    const nid = Number(n.id);
                    nextIds.add(nid);
                    if (notifyNew && !knownIds.has(nid) && !newestUnseen) {
                        newestUnseen = n;
                    }
                    return `
                        <a href="${escapeHtml(n.url)}" class="nav-notif-item" data-notif-id="${nid}" data-read-url="${escapeHtml(n.read_url)}">
                            <div class="nav-notif-item-title">${escapeHtml(n.title)}</div>
                            <div class="nav-notif-item-msg">${escapeHtml(n.message)}</div>
                            <div class="nav-notif-item-time">${escapeHtml(n.created_at_human)}</div>
                        </a>
                    `;
                }).join('');
                knownIds = nextIds;

                if (newestUnseen) {
                    btn.classList.remove('is-ringing');
                    void btn.offsetWidth;
                    btn.classList.add('is-ringing');
                    playChime();
                    refreshLivePortalOrdersTable();

                    if (toast && toastTitle && toastMsg && toastLink) {
                        toastTitle.textContent = newestUnseen.title || 'طلب عميل جديد';
                        toastMsg.textContent = newestUnseen.message || '';
                        toastLink.href = newestUnseen.url || @json(route('admin.portal-orders.index'));
                        toast.hidden = false;
                        clearTimeout(toastTimer);
                        toastTimer = setTimeout(() => { toast.hidden = true; }, 8000);
                    }
                }
            }

            async function pollFeed(notifyNew = true) {
                if (document.hidden || polling) return;
                polling = true;
                try {
                    const res = await fetch(feedUrl, {
                        cache: 'no-store',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    renderFeed(data, notifyNew);
                } catch {
                } finally {
                    polling = false;
                }
            }

            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const willOpen = menu.hidden;
                menu.hidden = !willOpen;
                btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                if (willOpen) pollFeed(false);
            });

            document.addEventListener('click', (e) => {
                if (!wrap.contains(e.target)) {
                    menu.hidden = true;
                    btn.setAttribute('aria-expanded', 'false');
                }
            });

            list.addEventListener('click', (e) => {
                const item = e.target.closest('[data-read-url]');
                if (!item) return;
                const readUrl = item.dataset.readUrl;
                if (readUrl && navigator.sendBeacon) {
                    const fd = new FormData();
                    fd.append('_token', csrf);
                    navigator.sendBeacon(readUrl, fd);
                }
            });

            readAllBtn?.addEventListener('click', async () => {
                try {
                    const res = await fetch(readAllUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                    if (res.ok) {
                        renderFeed({ unread_count: 0, notifications: [] }, false);
                    }
                } catch {}
            });

            toastClose?.addEventListener('click', () => {
                if (toast) toast.hidden = true;
            });

            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) pollFeed(true);
            });
            window.addEventListener('focus', () => pollFeed(true));
            window.addEventListener('pageshow', () => pollFeed(true));

            if ('BroadcastChannel' in window) {
                try {
                    const ch = new BroadcastChannel('cmyk_portal_orders');
                    ch.addEventListener('message', () => pollFeed(true));
                } catch {}
            }
            window.addEventListener('storage', (e) => {
                if (e.key === 'cmyk_portal_order_ping') pollFeed(true);
            });

            setInterval(() => pollFeed(true), 4000);
        })();
        @endif
    </script>
    @stack('scripts')
</body>
</html>
