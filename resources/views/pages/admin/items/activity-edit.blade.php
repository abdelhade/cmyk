@extends('layouts.app')

@section('title', 'تعديل النشاط — ' . $activity->name)

@section('content')
    <div class="page-head">
        <div>
            <h1>تعديل النشاط</h1>
            <p><a href="{{ route('admin.activities.index') }}" style="color:var(--muted);text-decoration:none;">المخزون</a> ← {{ $activity->name }}</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.activities.show', $activity) }}" class="btn">عرض الأصناف</a>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.activities.update', $activity) }}">
            @csrf
            @method('PUT')
            <div class="form-toolbar">
                <h2>بيانات النشاط</h2>
                <div class="form-toolbar-actions">
                    <a href="{{ route('admin.activities.index') }}" class="btn">إلغاء</a>
                    <button type="submit" class="btn-main">حفظ</button>
                </div>
            </div>
            @include('pages.admin.items._activity-form', ['activity' => $activity])
        </form>
    </div>
@endsection
