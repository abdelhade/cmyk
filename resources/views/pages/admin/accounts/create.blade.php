@extends('layouts.app')

@section('title', 'إضافة حساب — '.$typeLabel)

@section('content')
    <div class="page-head">
        <div>
            <h1>إضافة {{ $categoryLabel }}</h1>
            <p>يُضاف تلقائياً تحت: <strong>{{ $parentAccount->code }} — {{ $parentAccount->name }}</strong></p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.accounts.index', ['type' => $type]) }}" class="btn">رجوع للحسابات</a>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.accounts.store') }}">
            @csrf
            <input type="hidden" name="type" value="{{ $type }}">

            <div class="form-toolbar">
                <h2>بيانات الحساب</h2>
                <div class="form-toolbar-actions">
                    <a href="{{ route('admin.accounts.index', ['type' => $type]) }}" class="btn">إلغاء</a>
                    <button type="submit" class="btn-main">حفظ</button>
                </div>
            </div>

            <div class="form-section">
                <div class="grid-2">
                    <div class="field">
                        <label for="name">اسم الحساب *</label>
                        <input type="text" id="name" name="name" class="input" value="{{ old('name') }}" required autofocus>
                    </div>

                    <div class="field">
                        <label>التصنيف</label>
                        <input type="text" class="input" value="{{ $categoryLabel }}" readonly>
                    </div>

                    <div class="field">
                        <label for="phone">تليفون</label>
                        <input type="text" id="phone" name="phone" class="input" value="{{ old('phone') }}" placeholder="01xxxxxxxxx">
                    </div>

                    <div class="field">
                        <label for="address">عنوان</label>
                        <input type="text" id="address" name="address" class="input" value="{{ old('address') }}">
                    </div>

                    @if ($showsCreditLimit())
                        <div class="field">
                            <label for="credit_limit">حد ائتمان (ج.م) *</label>
                            <input type="number" step="0.01" min="0" id="credit_limit" name="credit_limit" class="input" value="{{ old('credit_limit', 20000) }}" required>
                        </div>
                    @endif

                    @if ($showsCustomerCategory())
                        <div class="field">
                            <label for="customer_category_id">فئة العميل</label>
                            <select id="customer_category_id" name="customer_category_id" class="input" data-placeholder="ابحث عن فئة…">
                                <option value="">— اختر الفئة —</option>
                                @foreach ($customerCategories as $category)
                                    <option value="{{ $category->id }}" @selected((string) old('customer_category_id') === (string) $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @if ($customerCategories->isEmpty())
                                <p style="margin:6px 0 0;color:var(--muted);font-size:13px;">
                                    لا توجد فئات بعد.
                                    @if ($canCreateCustomerCategory())
                                        <a href="{{ route('admin.customer-categories.create') }}">أضف فئة عملاء</a>
                                    @endif
                                </p>
                            @endif
                        </div>
                    @else
                        <div class="field">
                            <label for="classification">تصنيف</label>
                            <input type="text" id="classification" name="classification" class="input" value="{{ old('classification') }}" placeholder="اختياري">
                        </div>
                    @endif
                </div>
            </div>
        </form>
    </div>
@endsection
