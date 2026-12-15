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
