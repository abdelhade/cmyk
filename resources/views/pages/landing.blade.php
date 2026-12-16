<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="نظام إدارة المطبعة وبوابة متابعة الطلبات — CMYK ERP">
    <title>CMYK | نظام إدارة المطبعة وبوابة المتابعة</title>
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
            --surface: rgba(255, 255, 255, 0.78);
        }

        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            min-height: 100%;
        }

        body {
            font-family: 'Cairo', 'Segoe UI', Tahoma, sans-serif;
            color: var(--key);
            background: var(--paper);
            overflow: hidden;
        }

        .stage {
            position: relative;
            min-height: 100vh;
            min-height: 100dvh;
            display: grid;
            place-items: center;
            padding: clamp(24px, 4vw, 48px);
            isolation: isolate;
        }

        #dots {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            pointer-events: none;
        }

        .veil {
            position: absolute;
            inset: 0;
            z-index: 1;
            background:
                radial-gradient(ellipse 70% 55% at 50% 42%, rgba(243, 246, 250, 0.92) 0%, rgba(243, 246, 250, 0.55) 42%, transparent 72%),
                linear-gradient(180deg, rgba(243, 246, 250, 0.35), rgba(243, 246, 250, 0.7));
            pointer-events: none;
        }

        .cmyk-strip {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            z-index: 3;
            background: linear-gradient(to left, var(--cyan) 0 25%, var(--magenta) 25% 50%, var(--yellow) 50% 75%, var(--key) 75% 100%);
        }

        .hero {
            position: relative;
            z-index: 2;
            width: min(920px, 100%);
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: clamp(18px, 3vh, 28px);
        }

        .system-title {
            margin: 0;
            font-size: clamp(1.05rem, 2.4vw, 1.45rem);
            font-weight: 800;
            letter-spacing: -0.01em;
            color: var(--key);
            line-height: 1.45;
        }

        .system-title span {
            display: inline-block;
            color: var(--muted);
            font-weight: 700;
            font-size: 0.92em;
        }

        .brand {
            margin: 0;
            font-family: 'Montserrat', 'Cairo', sans-serif;
            font-weight: 900;
            font-size: clamp(4.8rem, 22vw, 11rem);
            letter-spacing: -0.06em;
            line-height: 0.85;
            direction: ltr;
            display: flex;
            justify-content: center;
            gap: clamp(0.02em, 1.2vw, 0.08em);
            user-select: none;
        }

        .brand .ch {
            position: relative;
            display: inline-block;
            transition: transform 0.45s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .brand .ch::before,
        .brand .ch::after {
            content: attr(data-ch);
            position: absolute;
            inset: 0;
            opacity: 0;
            pointer-events: none;
            transition: transform 0.45s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.35s ease;
        }

        .brand .ch::before { color: var(--cyan); mix-blend-mode: multiply; }
        .brand .ch::after { color: var(--magenta); mix-blend-mode: multiply; }

        .brand:hover .ch::before {
            opacity: 0.7;
            transform: translate(-8px, -5px);
        }

        .brand:hover .ch::after {
            opacity: 0.7;
            transform: translate(8px, 5px);
        }

        .brand .c { color: var(--cyan); }
        .brand .m { color: var(--magenta); }
        .brand .y { color: #d4a017; }
        .brand .k { color: var(--key); }

        .brand:hover .ch {
            transform: translateY(-6px);
        }

        .tagline {
            margin: 0;
            max-width: 34rem;
            font-size: clamp(0.95rem, 1.7vw, 1.1rem);
            font-weight: 600;
            color: var(--muted);
            line-height: 1.7;
        }

        .login-cta {
            appearance: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            min-width: min(280px, 100%);
            padding: 15px 28px;
            border: none;
            border-radius: 14px;
            background: var(--key);
            color: #fff;
            font-family: inherit;
            font-size: 1.05rem;
            font-weight: 800;
            text-decoration: none;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            box-shadow: 0 16px 36px rgba(11, 18, 32, 0.18);
            transition: transform 0.22s ease, box-shadow 0.22s ease, background 0.22s ease;
        }

        .login-cta::after {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 3px;
            background: linear-gradient(to left, var(--cyan), var(--magenta), var(--yellow));
            transform: scaleX(0.4);
            transform-origin: center;
            transition: transform 0.28s ease;
        }

        .login-cta:hover {
            transform: translateY(-2px);
            background: #152033;
            box-shadow: 0 20px 40px rgba(11, 18, 32, 0.24);
        }

        .login-cta:hover::after {
            transform: scaleX(1);
        }

        .login-cta:focus-visible {
            outline: 3px solid rgba(0, 174, 239, 0.45);
            outline-offset: 3px;
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: center;
        }

        .track-cta {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 180px;
            padding: 15px 28px;
            border: 1px solid rgba(11, 18, 32, 0.16);
            border-radius: 14px;
            background: #fff;
            color: var(--key);
            font-family: inherit;
            font-size: 1.05rem;
            font-weight: 800;
            text-decoration: none;
        }

        .track-cta:hover,
        .track-cta:focus-visible {
            border-color: var(--cyan);
            outline: 3px solid rgba(0, 174, 239, 0.25);
            outline-offset: 3px;
        }

        .reg-marks {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-bottom: 2px;
        }

        .reg-marks i {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            display: block;
            animation: pulse-dot 2.4s ease-in-out infinite;
        }

        .reg-marks i:nth-child(1) { background: var(--cyan); animation-delay: 0s; }
        .reg-marks i:nth-child(2) { background: var(--magenta); animation-delay: 0.2s; }
        .reg-marks i:nth-child(3) { background: var(--yellow); animation-delay: 0.4s; }
        .reg-marks i:nth-child(4) { background: var(--key); animation-delay: 0.6s; }

        @keyframes pulse-dot {
            0%, 100% { transform: scale(1); opacity: 0.75; }
            50% { transform: scale(1.35); opacity: 1; }
        }

        @media (prefers-reduced-motion: reduce) {
            .brand .ch,
            .brand .ch::before,
            .brand .ch::after,
            .login-cta,
            .reg-marks i {
                animation: none !important;
                transition: none !important;
            }

            .brand:hover .ch,
            .brand:hover .ch::before,
            .brand:hover .ch::after {
                transform: none;
            }
        }

        @media (max-width: 480px) {
            .hero { gap: 16px; }
            .login-cta,
            .track-cta { width: 100%; }
        }
    </style>
</head>
<body>
    <div class="cmyk-strip" aria-hidden="true"></div>

    <main class="stage">
        <canvas id="dots" aria-hidden="true"></canvas>
        <div class="veil" aria-hidden="true"></div>

        <section class="hero" aria-labelledby="system-title">
            <div class="reg-marks" aria-hidden="true">
                <i></i><i></i><i></i><i></i>
            </div>

            <h1 id="system-title" class="system-title">
                نظام إدارة المطبعة
                <span>و متابعة الطلبات</span>
            </h1>

            <p class="brand" aria-label="CMYK">
                <span class="ch c" data-ch="C">C</span>
                <span class="ch m" data-ch="M">M</span>
                <span class="ch y" data-ch="Y">Y</span>
                <span class="ch k" data-ch="K">K</span>
            </p>

            <p class="tagline">منصة تشغيل المطبعة وبوابة لإرسال ومتابعة طلبات العملاء برقم الهاتف.</p>

            <div class="hero-actions">
                <a href="{{ route('portal.lookup') }}" class="login-cta">متابعة الطلب</a>
                <a href="{{ route('login') }}" class="track-cta">دخول الموظفين</a>
            </div>
        </section>
    </main>

    <script>
        (function () {
            const canvas = document.getElementById('dots');
            if (!canvas) return;

            const ctx = canvas.getContext('2d');
            const colors = ['#00aeef', '#ec008c', '#f5c518', '#0b1220'];
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            let dots = [];
            let width = 0;
            let height = 0;
            let raf = 0;
            let last = 0;

            function resize() {
                const dpr = Math.min(window.devicePixelRatio || 1, 2);
                width = window.innerWidth;
                height = window.innerHeight;
                canvas.width = Math.floor(width * dpr);
                canvas.height = Math.floor(height * dpr);
                canvas.style.width = width + 'px';
                canvas.style.height = height + 'px';
                ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                seed();
            }

            function seed() {
                const count = Math.round(Math.min(120, Math.max(48, (width * height) / 14000)));
                dots = Array.from({ length: count }, (_, i) => {
                    const size = 1.6 + Math.random() * 3.8;
                    return {
                        x: Math.random() * width,
                        y: Math.random() * height,
                        r: size,
                        base: size,
                        color: colors[i % colors.length],
                        vx: (Math.random() - 0.5) * 0.28,
                        vy: -0.12 - Math.random() * 0.35,
                        phase: Math.random() * Math.PI * 2,
                        speed: 0.6 + Math.random() * 1.1,
                    };
                });
            }

            function draw(now) {
                const t = now * 0.001;
                ctx.clearRect(0, 0, width, height);

                for (const d of dots) {
                    if (!reduceMotion) {
                        d.x += d.vx + Math.sin(t * d.speed + d.phase) * 0.18;
                        d.y += d.vy;
                        d.r = d.base * (0.75 + 0.35 * (0.5 + 0.5 * Math.sin(t * d.speed + d.phase)));

                        if (d.y < -12) {
                            d.y = height + 12;
                            d.x = Math.random() * width;
                        }
                        if (d.x < -12) d.x = width + 12;
                        if (d.x > width + 12) d.x = -12;
                    }

                    ctx.beginPath();
                    ctx.fillStyle = d.color;
                    ctx.globalAlpha = d.color === '#0b1220' ? 0.28 : 0.42;
                    ctx.arc(d.x, d.y, d.r, 0, Math.PI * 2);
                    ctx.fill();
                }

                ctx.globalAlpha = 1;

                if (!reduceMotion) {
                    raf = requestAnimationFrame(draw);
                }
            }

            function start() {
                cancelAnimationFrame(raf);
                resize();
                last = performance.now();
                if (reduceMotion) {
                    draw(last);
                } else {
                    raf = requestAnimationFrame(draw);
                }
            }

            window.addEventListener('resize', () => {
                cancelAnimationFrame(raf);
                start();
            }, { passive: true });

            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    cancelAnimationFrame(raf);
                } else {
                    start();
                }
            });

            start();
        })();
    </script>
</body>
</html>
