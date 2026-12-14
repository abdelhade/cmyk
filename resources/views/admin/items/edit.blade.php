@extends('layouts.app')

@section('title', 'تعديل صنف')

@section('content')
    <div class="page-head">
        <div>
            <h1>تعديل صنف</h1>
            <p>{{ $item->name }}</p>
        </div>
        <div class="page-head-actions">
            @if($item->activity_type_id)
                <a href="{{ route('admin.activities.show', $item->activity_type_id) }}" class="btn">رجوع للنشاط</a>
            @else
                <a href="{{ route('admin.activities.index') }}" class="btn">رجوع للمخزون</a>
            @endif
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.items.update', $item) }}">
            @csrf
            @method('PUT')
            <div class="form-toolbar">
                <h2>بيانات الصنف</h2>
                <div class="form-toolbar-actions">
                    @if($item->activity_type_id)
                        <a href="{{ route('admin.activities.show', $item->activity_type_id) }}" class="btn">إلغاء</a>
                    @else
                        <a href="{{ route('admin.activities.index') }}" class="btn">إلغاء</a>
                    @endif
                    <button type="submit" class="btn-main">حفظ</button>
                </div>
            </div>
            @include('admin.items._form', ['item' => $item, 'groups' => $groups])
        </form>
    </div>
@endsection
