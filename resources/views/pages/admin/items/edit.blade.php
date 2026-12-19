@extends('layouts.app')

@section('title', 'تعديل صنف')

@section('content')
    <div class="page-head">
        <div>
            <h1>تعديل صنف</h1>
            <p>{{ $item->name }}</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.items.index') }}" class="btn">رجوع للقائمة</a>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.items.update', $item) }}">
            @csrf
            @method('PUT')
            <div class="form-toolbar">
                <h2>بيانات الصنف</h2>
                <div class="form-toolbar-actions">
                    <a href="{{ route('admin.items.index') }}" class="btn">إلغاء</a>
                    <button type="submit" class="btn-main">حفظ</button>
                </div>
            </div>
            <x-admin.items.form :item="$item" :groups="$groups" :activity-types="$activityTypes" />
        </form>
    </div>
@endsection
