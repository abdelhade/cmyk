<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CMYK | نظام إدارة المطبعة وبوابة العملاء</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&family=Montserrat:wght@900&display=swap" rel="stylesheet">
    <style>
        :root {
            --cyan: #00aeef;
            --magenta: #ec008c;
            --yellow: #facc15;
            --key: #0f172a;
            --bg: #f8fafc;
            --surface: #ffffff;
            --border: #e2e8f0;
            --text: #0f172a;
            --muted: #64748b;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Cairo', 'Segoe UI', Tahoma, Arial, sans-serif;
            background:
                radial-gradient(circle at 12% 18%, rgba(0, 174, 239, 0.10), transparent 36%),
                radial-gradient(circle at 88% 22%, rgba(236, 0, 140, 0.09), transparent 36%),
                radial-gradient(circle at 50% 90%, rgba(250, 204, 21, 0.10), transparent 40%),
                var(--bg);
            color: var(--text);
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }

        /* Top registration strip */
        .cmyk-strip {
            height: 6px;
            width: 100%;
            background: linear-gradient(to left, var(--cyan) 0% 25%, var(--magenta) 25% 50%, var(--yellow) 50% 75%, var(--key) 75% 100%);
        }

        .top-bar {
            width: 100%;
            padding: 14px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .top-tag {
            font-size: 13px;
            font-weight: 700;
            color: var(--muted);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .reg-dots {
            display: inline-flex;
            gap: 5px;
        }

        .reg-dots span {
            width: 9px;
            height: 9px;
            border-radius: 50%;
        }

        .doc-links {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .doc-link {
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            color: var(--text);
            background: var(--surface);
            border: 1px solid var(--border);
            padding: 6px 13px;
            border-radius: 9px;
            transition: all 0.2s ease;
        }

        .doc-link:hover {
            border-color: var(--cyan);
            color: #0284c7;
            transform: translateY(-1px);
        }

        /* Full-width CMYK Stage */
        .start-stage {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 12px 0 42px;
            width: 100%;
        }

        .cmyk-hero-wrap {
            width: 100%;
            padding: 12px 3vw;
            user-select: none;
            cursor: default;
        }

        .cmyk-wordmark {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            direction: ltr;
            font-family: 'Montserrat', 'Cairo', Arial, sans-serif;
            font-weight: 900;
            line-height: 0.9;
            padding: 14px 0;
            position: relative;
        }

        .cmyk-letter {
            flex: 1;
            text-align: center;
            font-size: clamp(4.5rem, 20vw, 17.5rem);
            letter-spacing: -0.04em;
            color: var(--key);
            position: relative;
            transition:
                transform 0.45s cubic-bezier(0.22, 1, 0.36, 1),
                color 0.35s ease,
                text-shadow 0.45s ease;
        }

        .cmyk-letter::before,
        .cmyk-letter::after {
            content: attr(data-char);
            position: absolute;
            inset: 0;
            display: block;
            pointer-events: none;
            opacity: 0;
            transition: transform 0.45s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.35s ease;
        }

        .cmyk-letter::before {
            color: var(--cyan);
            mix-blend-mode: multiply;
        }

        .cmyk-letter::after {
            color: var(--magenta);
            mix-blend-mode: multiply;
        }

        /* Subtitle tag under each letter revealed on hover */
        .ink-label {
            display: block;
            font-family: 'Cairo', sans-serif;
            font-size: clamp(11px, 1.1vw, 15px);
            font-weight: 800;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            margin-top: 8px;
            opacity: 0.35;
            transform: translateY(4px);
            transition: all 0.35s cubic-bezier(0.22, 1, 0.36, 1);
        }

        /* Hovering anywhere on the full-width CMYK banner activates CMYK ink registration split */
        .cmyk-wordmark:hover .cmyk-letter::before {
            opacity: 0.72;
            transform: translate(-10px, -6px);
        }

        .cmyk-wordmark:hover .cmyk-letter::after {
            opacity: 0.72;
            transform: translate(10px, 6px);
        }

        .cmyk-wordmark:hover .ink-label {
            opacity: 0.9;
            transform: translateY(0);
        }

        /* Individual letter hover emphasis */
        .cmyk-letter.l-c:hover {
            color: var(--cyan);
            transform: translateY(-16px) scale(1.06);
            text-shadow: 0 22px 40px rgba(0, 174, 239, 0.35);
        }

        .cmyk-letter.l-m:hover {
            color: var(--magenta);
            transform: translateY(-16px) scale(1.06);
            text-shadow: 0 22px 40px rgba(236, 0, 140, 0.35);
        }

        .cmyk-letter.l-y:hover {
            color: #eab308;
            transform: translateY(-16px) scale(1.06);
            text-shadow: 0 22px 40px rgba(250, 204, 21, 0.45);
        }

        .cmyk-letter.l-k:hover {
            color: #020617;
            transform: translateY(-16px) scale(1.06);
            text-shadow: 0 22px 40px rgba(15, 23, 42, 0.35);
        }

        .cmyk-wordmark:hover .l-c { color: #0284c7; }
        .cmyk-wordmark:hover .l-m { color: #db2777; }
        .cmyk-wordmark:hover .l-y { color: #d97706; }
        .cmyk-wordmark:hover .l-k { color: #0f172a; }

        .hero-subtitle {
            text-align: center;
            margin: 6px 16px 26px;
            font-size: 17px;
            font-weight: 700;
            color: var(--muted);
        }

        /* Login Card */
        .login-card {
            width: min(440px, calc(100% - 32px));
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(10px);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 28px 26px;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.08);
            position: relative;
            overflow: hidden;
        }

        .login-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(to left, var(--cyan), var(--magenta), var(--yellow), var(--key));
        }

        .login-head {
            margin-bottom: 18px;
        }

        .login-head h2 {
            margin: 0 0 4px;
            font-size: 20px;
            font-weight: 800;
        }

        .login-head p {
            margin: 0;
            font-size: 13.5px;
            color: var(--muted);
        }

        .field-group {
            margin-bottom: 14px;
        }

        .field-group label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 6px;
            color: var(--text);
        }

        .input-wrap {
            position: relative;
        }

        .form-input {
            width: 100%;
            padding: 11px 14px;
            border-radius: 11px;
            border: 1.5px solid #cbd5e1;
            background: #f8fafc;
            font-family: inherit;
            font-size: 14.5px;
            color: var(--text);
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .form-input:focus {
            outline: none;
            background: #fff;
            border-color: var(--cyan);
            box-shadow: 0 0 0 4px rgba(0, 174, 239, 0.14);
        }

        .toggle-pass {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: var(--muted);
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            padding: 4px 6px;
        }

        .login-btn {
            width: 100%;
            margin-top: 6px;
            padding: 12px 18px;
            border: none;
            border-radius: 12px;
            background: var(--key);
            color: #fff;
            font-family: inherit;
            font-size: 15.5px;
            font-weight: 800;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            transition: transform 0.2s ease, box-shadow 0.25s ease, background 0.25s ease;
        }

        .login-btn::after {
            content: "";
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(to left, var(--cyan), var(--magenta), var(--yellow));
            transform: scaleX(0.35);
            transition: transform 0.3s ease;
        }

        .login-btn:hover {
            background: #1e293b;
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(15, 23, 42, 0.22);
        }

        .login-btn:hover::after {
            transform: scaleX(1);
        }

        .login-feedback {
            margin-top: 12px;
            padding: 10px 12px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            display: none;
        }

        .login-feedback.error {
            display: block;
            background: #ffe4e6;
            color: #9f1239;
            border: 1px solid #fecdd3;
        }

        .login-feedback.success {
            display: block;
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        @media (max-width: 640px) {
            .cmyk-wordmark:hover .cmyk-letter::before { transform: translate(-4px, -3px); }
            .cmyk-wordmark:hover .cmyk-letter::after { transform: translate(4px, 3px); }
            .hero-subtitle { font-size: 14.5px; }
        }
    </style>
</head>
<body>
    <div class="cmyk-strip" aria-hidden="true"></div>

    <header class="top-bar">
        <div class="top-tag">
            <span class="reg-dots" aria-hidden="true">
                <span style="background: var(--cyan)"></span>
                <span style="background: var(--magenta)"></span>
                <span style="background: var(--yellow)"></span>
                <span style="background: var(--key)"></span>
            </span>
            <span>نظام إدارة المطبعة وبوابة العملاء</span>
        </div>
        <nav class="doc-links" aria-label="وثائق المشروع">
            <a href="{{ url('/workflow') }}" class="doc-link">عرض الشاشات (Workflow)</a>
            <a href="{{ url('/prd') }}" class="doc-link">PRD</a>
            <a href="{{ url('/srs') }}" class="doc-link">SRS</a>
        </nav>
    </header>

    <main class="start-stage">
        <div class="cmyk-hero-wrap" title="مرّر المؤشر على اسم النظام CMYK">
            <div class="cmyk-wordmark" aria-label="CMYK">
                <div class="cmyk-letter l-c" data-char="C">
                    C
                    <span class="ink-label">Cyan</span>
                </div>
                <div class="cmyk-letter l-m" data-char="M">
                    M
                    <span class="ink-label">Magenta</span>
                </div>
                <div class="cmyk-letter l-y" data-char="Y">
                    Y
                    <span class="ink-label">Yellow</span>
                </div>
                <div class="cmyk-letter l-k" data-char="K">
                    K
                    <span class="ink-label">Key</span>
                </div>
            </div>
        </div>

        <p class="hero-subtitle">نظام ERP متكامل لإدارة المطبعة وبوابة العملاء — أوفست · سلك سكرين · يفط ولافتات · ديجيتال</p>

        <section class="login-card" aria-label="تسجيل الدخول">
            <div class="login-head">
                <h2>تسجيل الدخول</h2>
                <p>أدخل اسم المستخدم وكلمة المرور للدخول إلى النظام</p>
            </div>

            <form method="POST" action="{{ route('login.attempt') }}" id="cmykLoginForm">
                @csrf
                <div class="field-group">
                    <label for="username">اسم المستخدم</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="form-input"
                        value="{{ old('username') }}"
                        placeholder="أدخل اسم المستخدم (مثل: admin أو alnoor)"
                        autocomplete="username"
                        required
                    >
                </div>

                <div class="field-group">
                    <label for="password">كلمة المرور</label>
                    <div class="input-wrap">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-input"
                            placeholder="••••••••"
                            autocomplete="current-password"
                            required
                        >
                        <button type="button" class="toggle-pass" id="togglePassBtn">إظهار</button>
                    </div>
                </div>

                <button type="submit" class="login-btn">دخول</button>

                @if ($errors->any())
                    <div class="login-feedback error" style="display:block;" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div style="margin-top:14px; padding-top:12px; border-top:1px dashed #cbd5e1; font-size:12px; color:#64748b;">
                    <div style="font-weight:800; margin-bottom:6px; color:#334155;">دخول سريع للتجربة (كلمة المرور للجميع: <code>password</code>):</div>
                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                        <button type="button" class="doc-link" style="font-size:11.5px; padding:4px 9px; cursor:pointer;" onclick="fillCreds('admin')">أدمن: admin</button>
                        <button type="button" class="doc-link" style="font-size:11.5px; padding:4px 9px; cursor:pointer;" onclick="fillCreds('alnoor')">عميل: alnoor</button>
                        <button type="button" class="doc-link" style="font-size:11.5px; padding:4px 9px; cursor:pointer;" onclick="fillCreds('alwadi')">عميل متجاوز للحد: alwadi</button>
                    </div>
                </div>
            </form>
        </section>
    </main>

    <script>
        const passwordInput = document.getElementById('password');
        const togglePassBtn = document.getElementById('togglePassBtn');

        togglePassBtn.addEventListener('click', () => {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            togglePassBtn.textContent = isHidden ? 'إخفاء' : 'إظهار';
        });

        function fillCreds(user) {
            document.getElementById('username').value = user;
            passwordInput.value = 'password';
        }
    </script>
</body>
</html>
