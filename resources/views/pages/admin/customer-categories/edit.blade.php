@extends('layouts.app')

@section('title', 'تعديل فئة عملاء')

@section('content')
    <div class="page-head">
        <div>
            <h1>تعديل فئة عملاء</h1>
            <p>{{ $category->name }}</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.customer-categories.index') }}" class="btn">رجوع للفئات</a>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.customer-categories.update', $category) }}">
            @csrf
            @method('PUT')
            <div class="form-toolbar">
                <h2>بيانات الفئة</h2>
                <div class="form-toolbar-actions">
                    <a href="{{ route('admin.customer-categories.index') }}" class="btn">إلغاء</a>
                    <button type="submit" class="btn-main">حفظ</button>
                </div>
            </div>
            <x-admin.customer-categories.form :category="$category" />
        </form>
    </div>
@endsection
