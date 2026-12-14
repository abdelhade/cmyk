@extends('layouts.app')

@section('title', 'متابعة الطلب')

@section('content')
    <div class="portal-lookup-wrap">
        <div class="portal-lookup-box">
            <div class="portal-lookup-brand">
                <span class="portal-cmyk-bar"></span>
                <h1>متابعة الطلب</h1>
                <p>أدخل رقم الأمر ورقم الهاتف المسجل لدى المطبعة<br>لعرض حالة الطلب واعتماد البروفة</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-error" style="margin-bottom:var(--space-3);">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('portal.track') }}" class="portal-lookup-form">
                @csrf
                <div class="field">
                    <label for="order_number">رقم الطلب</label>
                    <input type="text" id="order_number" name="order_number" class="input"
                           value="{{ old('order_number') }}" required autofocus
                           placeholder="ORD-2084" autocomplete="off" data-no-search>
                </div>
                <div class="field">
                    <label for="phone">رقم الهاتف</label>
                    <input type="tel" id="phone" name="phone" class="input"
                           value="{{ old('phone') }}" required
                           placeholder="01012345678" autocomplete="tel" data-no-search>
                </div>
                <button type="submit" class="btn-main" style="width:100%;margin-top:var(--space-2);">
                    عرض حالة الطلب
                </button>
            </form>
        </div>

        @if ($verifiedOrders->isNotEmpty())
            <div class="portal-tracked-list">
                <h3>طلبات تم التحقق منها</h3>
                @foreach ($verifiedOrders as $tracked)
                    <a href="{{ route('portal.orders.show', $tracked) }}" class="portal-tracked-card">
                        <div>
                            <div class="portal-tracked-num">{{ $tracked->order_number }}</div>
                            <div class="portal-tracked-title">{{ $tracked->title }}</div>
                        </div>
                        <span class="badge b-c">{{ $tracked->stageName() }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    <style>
        .portal-lookup-wrap {
            min-height: calc(100vh - 120px);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 24px;
            padding: 32px 16px;
        }
        .portal-lookup-box {
            width: 100%;
            max-width: 440px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 36px 32px;
            box-shadow: 0 4px 24px rgba(15,23,42,0.08);
        }
        .portal-lookup-brand {
            text-align: center;
            margin-bottom: 28px;
        }
        .portal-cmyk-bar {
            display: block;
            width: 48px;
            height: 5px;
            border-radius: 999px;
            background: linear-gradient(to left, #00aeef 0% 25%, #ec008c 25% 50%, #facc15 50% 75%, #0f172a 75% 100%);
            margin: 0 auto 16px;
        }
        .portal-lookup-brand h1 {
            font-size: 22px;
            font-weight: 800;
            margin: 0 0 8px;
        }
        .portal-lookup-brand p {
            font-size: 13px;
            color: var(--muted);
            margin: 0;
            line-height: 1.7;
        }
        .portal-lookup-form .field { margin-bottom: 16px; }
        .portal-lookup-form .field label {
            display: block;
            font-size: 12.5px;
            font-weight: 700;
            margin-bottom: 6px;
            color: #334155;
        }
        .portal-tracked-list {
            width: 100%;
            max-width: 440px;
        }
        .portal-tracked-list h3 {
            font-size: 13px;
            font-weight: 700;
            color: var(--muted);
            margin: 0 0 10px;
            text-align: center;
        }
        .portal-tracked-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 14px 16px;
            text-decoration: none;
            color: var(--text);
            margin-bottom: 8px;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .portal-tracked-card:hover {
            border-color: var(--cyan);
            box-shadow: 0 4px 14px rgba(2,132,199,0.1);
        }
        .portal-tracked-num { font-size: 12px; color: var(--muted); font-weight: 700; margin-bottom: 3px; }
        .portal-tracked-title { font-size: 14px; font-weight: 800; }
    </style>
@endsection
