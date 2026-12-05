@extends('layouts.app')

@section('title', 'إضافة مستخدم')

@section('content')
    <div class="page-head">
        <div>
            <h1>إضافة مستخدم</h1>
            <p>حساب موظف مع صلاحيات الشاشات مباشرة</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.users.index') }}" class="btn">رجوع للقائمة</a>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf

            <div class="form-toolbar">
                <h2>بيانات المستخدم</h2>
                <div class="form-toolbar-actions">
                    <a href="{{ route('admin.users.index') }}" class="btn">إلغاء</a>
                    <button type="submit" class="btn-main">حفظ</button>
                </div>
            </div>

            <x-admin.users.form />
        </form>
    </div>
@endsection
