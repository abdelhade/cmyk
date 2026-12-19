@extends('layouts.app')

@section('title', 'تعديل مجموعة أصناف')

@section('content')
    <div class="page-head">
        <div>
            <h1>تعديل مجموعة أصناف</h1>
            <p>{{ $group->name }}</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.groups.index') }}" class="btn">رجوع للمجموعات</a>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.groups.update', $group) }}">
            @csrf
            @method('PUT')
            <div class="form-toolbar">
                <h2>بيانات المجموعة</h2>
                <div class="form-toolbar-actions">
                    <a href="{{ route('admin.groups.index') }}" class="btn">إلغاء</a>
                    <button type="submit" class="btn-main">حفظ</button>
                </div>
            </div>
            <x-admin.items.group-form :group="$group" :groups="$groups" :activity-types="$activityTypes" />
        </form>
    </div>
@endsection