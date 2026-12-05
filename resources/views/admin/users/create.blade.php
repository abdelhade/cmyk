@extends('layouts.app')

@section('title', 'إضافة مستخدم')

@section('content')
    <div class="page-head">
        <div>
            <h1>إضافة مستخدم</h1>
            <p>إنشاء حساب موظف أو عميل بوابة</p>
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
                    <button type="submit" class="btn btn-primary">حفظ</button>
                </div>
            </div>

            @include('admin.users._form', ['user' => null, 'roles' => $roles])
        </form>
    </div>
@endsection
