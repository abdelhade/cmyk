@extends('layouts.app')

@section('title', 'إنشاء أوردر جديد (المبيعات / الأدمن)')

@section('content')
    <div class="page-head">
        <div>
            <h1>تسجيل أوردر عميل جديد</h1>
            <p>إنشاء طلب مباشرة من المبيعات أو الإدارة في مرحلة ما قبل التصميم (2)</p>
        </div>
        <a href="{{ route('admin.kanban') }}" class="btn">رجوع للوحة Kanban</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.orders.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="form-toolbar">
                <h2>بيانات الأوردر</h2>
                <div class="form-toolbar-actions">
                    <a href="{{ route('admin.kanban') }}" class="btn">إلغاء</a>
                    <button type="submit" class="btn-main">حفظ</button>
                </div>
            </div>
            <div class="grid-2">
                <div class="field">
                    <label>العميل *</label>
                    <select name="customer_id" class="input" required>
                        @foreach ($customers as $c)
                            <option value="{{ $c->id }}">{{ $c->name }} (الحد: {{ number_format($c->credit_limit, 0) }} ج.م)</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>الصنف من الكتالوج (اختياري)</label>
                    <select name="item_id" class="input">
                        <option value="">— بند بمواصفات خاصة —</option>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}">{{ $item->name }} ({{ $item->activityLabel() }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>عنوان الطلب *</label>
                    <input type="text" name="title" class="input" required placeholder="مثال: بروشور شركة 3 طيات">
                </div>
                <div class="field">
                    <label>النشاط *</label>
                    <select name="activity_type" class="input" required>
                        <option value="offset">أوفست</option>
                        <option value="screen">سلك سكرين</option>
                        <option value="signage">يفط ولافتات</option>
                        <option value="digital">طباعة ديجيتال</option>
                    </select>
                </div>
                <div class="field">
                    <label>الكمية *</label>
                    <input type="number" name="quantity" class="input" min="1" value="1000" required>
                </div>
                <div class="field">
                    <label>السعر التقديري / النهائي (اختياري إذا اخترت صنفاً)</label>
                    <input type="number" step="0.01" name="estimated_price" class="input" placeholder="0.00">
                </div>
                <div class="field">
                    <label>العرض (متر — لليفط)</label>
                    <input type="number" step="0.01" name="width_m" class="input">
                </div>
                <div class="field">
                    <label>الارتفاع (متر — لليفط)</label>
                    <input type="number" step="0.01" name="height_m" class="input">
                </div>
                <div class="field">
                    <label>الدفعة المقدمة المطلوبة</label>
                    <input type="number" step="0.01" name="required_down_payment" class="input" value="0">
                </div>
                <div class="field">
                    <label>ملف التصميم (اختياري)</label>
                    <input type="file" name="design_file" class="input">
                </div>
            </div>
            <div class="field">
                <label>ملاحظات</label>
                <textarea name="notes" rows="2" class="input"></textarea>
            </div>
        </form>
    </div>
@endsection
