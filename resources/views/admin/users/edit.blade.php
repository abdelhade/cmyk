@extends('layouts.app')

@section('title', 'تعديل مستخدم')

@section('content')
    <div class="page-head">
        <div>
            <h1>تعديل مستخدم</h1>
            <p>{{ $user->name }} — {{ $user->username }}</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.users.index') }}" class="btn">رجوع للقائمة</a>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.users.update', $user) }}">
            @csrf
            @method('PUT')

            <div class="form-toolbar">
                <h2>بيانات المستخدم</h2>
                <div class="form-toolbar-actions">
                    <a href="{{ route('admin.users.index') }}" class="btn">إلغاء</a>
                    <button type="submit" class="btn btn-primary">حفظ</button>
                </div>
            </div>

            @include('admin.users._form', ['user' => $user, 'roles' => $roles])
        </form>
    </div>
@endsection
