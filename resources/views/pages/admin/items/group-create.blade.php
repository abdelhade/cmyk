@extends('layouts.app')

@section('title', 'إضافة مجموعة أصناف')

@section('content')
    <div class="page-head">
        <div>
            <h1>إضافة مجموعة أصناف</h1>
            <p>مجموعة رئيسية أو فرعية للكتالوج</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.groups.index') }}" class="btn">رجوع للمجموعات</a>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.groups.store') }}">
            @csrf
            <div class="form-toolbar">
                <h2>بيانات المجموعة</h2>
                <div class="form-toolbar-actions">
                    <a href="{{ route('admin.groups.index') }}" class="btn">إلغاء</a>
                    <button type="submit" class="btn-main">حفظ</button>
                </div>
            </div>
            <x-admin.items.group-form :groups="$groups" :activity-types="$activityTypes" />
        </form>
    </div>
@endsection
