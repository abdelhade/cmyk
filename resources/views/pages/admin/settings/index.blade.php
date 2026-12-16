@extends('layouts.app')

@section('title', 'الإعدادات')

@section('content')
    <div class="page-head">
        <div>
            <h1>الإعدادات</h1>
            <p>إعدادات عامة للنظام</p>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            @method('PUT')
            <div class="form-toolbar">
                <h2>بيانات الشركة</h2>
                <div class="form-toolbar-actions">
                    <button type="submit" class="btn-main">حفظ</button>
                </div>
            </div>
            <div class="form-section">
                <div class="grid-2">
                    <div class="field">
                        <label for="company_name">اسم الشركة / المطبعة</label>
                        <input type="text" id="company_name" name="company_name" class="input" value="{{ old('company_name', $settings['company_name'] ?? $settings['app_name']) }}">
                    </div>
                    <div class="field">
                        <label for="company_phone">الهاتف</label>
                        <input type="text" id="company_phone" name="company_phone" class="input" value="{{ old('company_phone', $settings['company_phone'] ?? '') }}">
                    </div>
                    <div class="field" style="grid-column:1/-1;">
                        <label for="company_address">العنوان</label>
                        <input type="text" id="company_address" name="company_address" class="input" value="{{ old('company_address', $settings['company_address'] ?? '') }}">
                    </div>
                </div>
            </div>
            <div class="form-section">
                <h3 style="margin:0 0 var(--space-2);font-size:15px;">إشعارات تليجرام للطلبات الجديدة (Telegram Bot)</h3>
                <p style="margin:0 0 var(--space-3);font-size:12.5px;color:var(--muted);">
                    عند تفعيل الخانتين، تصل رسالة فورية على تليجرام بكل طلب جديد يرسله العميل من بوابة المتابعة.
                    احصل على التوكن من <code>@BotFather</code> ومعرّف المحادثة أو الجروب من <code>@userinfobot</code>.
                </p>
                <div class="grid-2">
                    <div class="field">
                        <label for="telegram_bot_token">Telegram Bot Token</label>
                        <input type="text" id="telegram_bot_token" name="telegram_bot_token" class="input" dir="ltr" style="text-align:left;"
                               value="{{ old('telegram_bot_token', $settings['telegram_bot_token'] ?? '') }}"
                               placeholder="123456789:ABCdefGHIjklMNOpqrsTUVwxyz">
                    </div>
                    <div class="field">
                        <label for="telegram_chat_id">Telegram Chat ID</label>
                        <input type="text" id="telegram_chat_id" name="telegram_chat_id" class="input" dir="ltr" style="text-align:left;"
                               value="{{ old('telegram_chat_id', $settings['telegram_chat_id'] ?? '') }}"
                               placeholder="-1001234567890 أو 123456789">
                    </div>
                </div>
                <div style="margin-top:8px;">
                    <button type="submit" formaction="{{ route('admin.settings.telegram-test') }}" formmethod="POST" class="btn">
                        <i class="fa-brands fa-telegram" aria-hidden="true"></i>
                        <span>حفظ واختبار إرسال رسالة تليجرام</span>
                    </button>
                </div>
            </div>
            <div class="form-section">
                <div class="grid-2">
                    <div class="field">
                        <label>اللغة</label>
                        <input type="text" class="input" value="{{ $settings['locale'] }}" readonly>
                    </div>
                    <div class="field">
                        <label>المنطقة الزمنية</label>
                        <input type="text" class="input" value="{{ $settings['timezone'] }}" readonly>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
