<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="تسجيل دخول موظفي نظام CMYK لإدارة المطبعة">
    <title>تسجيل الدخول | CMYK</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@500;700;800;900&family=Montserrat:wght@800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --cyan: #00aeef;
            --magenta: #ec008c;
            --yellow: #f5c518;
            --key: #0b1220;
            --paper: #f3f6fa;
            --muted: #5b6b7c;
            --border: #d7dee8;
            --surface: #ffffff;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            font-family: 'Cairo', 'Segoe UI', Tahoma, sans-serif;
            color: var(--key);
            background:
                radial-gradient(circle at 12% 18%, rgba(0, 174, 239, 0.10), transparent 36%),
                radial-gradient(circle at 88% 22%, rgba(236, 0, 140, 0.08), transparent 36%),
                radial-gradient(circle at 50% 95%, rgba(245, 197, 24, 0.10), transparent 42%),
                var(--paper);
            display: flex;
            flex-direction: column;
        }

        .cmyk-strip {
            height: 5px;
            background: linear-gradient(to left, var(--cyan) 0 25%, var(--magenta) 25% 50%, var(--yellow) 50% 75%, var(--key) 75% 100%);
        }

        .top {
            padding: 18px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .back {
            color: var(--muted);
            text-decoration: none;
            font-weight: 700;
            font-size: 0.92rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .back:hover { color: var(--key); }

        .mark {
            font-family: 'Montserrat', sans-serif;
            font-weight: 900;
            letter-spacing: -0.04em;
            font-size: 1.15rem;
            text-decoration: none;
            color: var(--key);
            direction: ltr;
        }

        .mark .c { color: var(--cyan); }
        .mark .m { color: var(--magenta); }
        .mark .y { color: #d4a017; }

        .wrap {
            flex: 1;
            display: grid;
            place-items: center;
            padding: 12px 20px 40px;
        }

        .panel {
            width: min(420px, 100%);
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 28px 26px 24px;
            box-shadow: 0 18px 40px rgba(11, 18, 32, 0.08);
            position: relative;
            overflow: hidden;
        }

        .panel::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(to left, var(--cyan), var(--magenta), var(--yellow), var(--key));
        }

        .panel h1 {
            margin: 0 0 6px;
            font-size: 1.35rem;
            font-weight: 900;
        }

        .panel p {
            margin: 0 0 22px;
            color: var(--muted);
            font-size: 0.92rem;
            font-weight: 600;
            line-height: 1.6;
        }

        .field {
            margin-bottom: 14px;
        }

        .field label {
            display: block;
            font-size: 0.86rem;
            font-weight: 800;
            margin-bottom: 6px;
        }

        .input-wrap {
            position: relative;
        }

        .input {
            width: 100%;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1.5px solid #c9d3e0;
            background: #f8fafc;
            font-family: inherit;
            font-size: 0.98rem;
            color: var(--key);
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .input:focus {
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
            font-size: 0.78rem;
            font-weight: 800;
            cursor: pointer;
            padding: 4px 6px;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 4px 0 14px;
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--key);
            cursor: pointer;
            user-select: none;
        }

        .remember input {
            width: 16px;
            height: 16px;
            accent-color: var(--cyan);
            cursor: pointer;
        }

        .submit {
            width: 100%;
            margin-top: 2px;
            padding: 13px 18px;
            border: none;
            border-radius: 12px;
            background: var(--key);
            color: #fff;
            font-family: inherit;
            font-size: 1rem;
            font-weight: 800;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .submit::after {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 3px;
            background: linear-gradient(to left, var(--cyan), var(--magenta), var(--yellow));
            transform: scaleX(0.35);
            transition: transform 0.28s ease;
        }

        .submit:hover {
            background: #152033;
            transform: translateY(-1px);
            box-shadow: 0 12px 24px rgba(11, 18, 32, 0.2);
        }

        .submit:hover::after { transform: scaleX(1); }

        .submit:focus-visible {
            outline: 3px solid rgba(0, 174, 239, 0.45);
            outline-offset: 2px;
        }

        .feedback {
            margin-top: 14px;
            padding: 11px 12px;
            border-radius: 10px;
            font-size: 0.88rem;
            font-weight: 700;
            background: #ffe4e6;
            color: #9f1239;
            border: 1px solid #fecdd3;
        }

        .hint {
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px dashed #d7dee8;
            font-size: 0.78rem;
            color: var(--muted);
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <div class="cmyk-strip" aria-hidden="true"></div>

    <header class="top">
        <a href="{{ route('home') }}" class="back" aria-label="العودة للصفحة الرئيسية">← الرئيسية</a>
        <a href="{{ route('home') }}" class="mark" aria-label="CMYK">
            <span class="c">C</span><span class="m">M</span><span class="y">Y</span><span>K</span>
        </a>
    </header>

    <main class="wrap">
        <section class="panel" aria-labelledby="login-title">
            <h1 id="login-title">تسجيل الدخول</h1>
            <p>أدخل بيانات حساب الموظف للوصول إلى نظام إدارة المطبعة. لمتابعة طلب العميل استخدم <a href="{{ route('portal.lookup') }}">بوابة المتابعة</a>.</p>

            <form method="POST" action="{{ route('login.attempt') }}" novalidate>
                @csrf

                <div class="field">
                    <label for="username">اسم المستخدم</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="input"
                        value="{{ old('username') }}"
                        placeholder="اسم المستخدم أو البريد"
                        autocomplete="username"
                        required
                        autofocus
                    >
                </div>

                <div class="field">
                    <label for="password">كلمة المرور</label>
                    <div class="input-wrap">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="input"
                            placeholder="••••••••"
                            autocomplete="current-password"
                            required
                            style="padding-left: 64px;"
                        >
                        <button type="button" class="toggle-pass" id="togglePassBtn" aria-label="إظهار كلمة المرور">إظهار</button>
                    </div>
                </div>

                <label class="remember" for="remember">
                    <input
                        type="checkbox"
                        id="remember"
                        name="remember"
                        value="1"
                        @checked(old('remember'))
                    >
                    تذكرني
                </label>

                <button type="submit" class="submit">دخول</button>

                @if ($errors->any())
                    <div class="feedback" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif
            </form>

            @if (config('app.debug'))
                <div class="hint">
                    بيئة التطوير: كلمة المرور التجريبية <code>password</code>
                    — موظف: <code>admin</code>
                    — متابعة طلب: <code>ORD-2084</code> / <code>01012345678</code>
                </div>
            @endif
        </section>
    </main>

    <script>
        const passwordInput = document.getElementById('password');
        const togglePassBtn = document.getElementById('togglePassBtn');

        togglePassBtn?.addEventListener('click', () => {
            const show = passwordInput.type === 'password';
            passwordInput.type = show ? 'text' : 'password';
            togglePassBtn.textContent = show ? 'إخفاء' : 'إظهار';
            togglePassBtn.setAttribute('aria-label', show ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور');
        });
    </script>
</body>
</html>
