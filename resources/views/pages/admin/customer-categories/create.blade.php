@extends('layouts.app')

@section('title', 'إضافة فئة عملاء')

@section('content')
    <div class="page-head">
        <div>
            <h1>إضافة فئة عملاء</h1>
            <p>تظهر لاحقاً في اختيار فئة العميل</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.customer-categories.index') }}" class="btn">رجوع للفئات</a>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.customer-categories.store') }}">
            @csrf
            <div class="form-toolbar">
                <h2>بيانات الفئة</h2>
                <div class="form-toolbar-actions">
                    <a href="{{ route('admin.customer-categories.index') }}" class="btn">إلغاء</a>
                    <button type="submit" class="btn-main">حفظ</button>
                </div>
            </div>
            <x-admin.customer-categories.form />
        </form>
    </div>
@endsection
