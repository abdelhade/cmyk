@extends('layouts.app')

@section('title', 'إضافة نشاط جديد')

@section('content')
    <div class="page-head">
        <div>
            <h1>إضافة نشاط جديد</h1>
            <p><a href="{{ route('admin.activities.index') }}" style="color:var(--muted);text-decoration:none;">المخزون</a> ← نشاط جديد</p>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.activities.store') }}">
            @csrf
            <div class="form-toolbar">
                <h2>بيانات النشاط</h2>
                <div class="form-toolbar-actions">
                    <a href="{{ route('admin.activities.index') }}" class="btn">إلغاء</a>
                    <button type="submit" class="btn-main">حفظ</button>
                </div>
            </div>
            @include('pages.admin.items._activity-form', ['activity' => null])
        </form>
    </div>
@endsection
