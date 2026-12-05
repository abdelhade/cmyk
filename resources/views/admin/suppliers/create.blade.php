@extends('layouts.app')

@section('title', 'إضافة مورد')

@section('content')
    <div class="page-head">
        <div>
            <h1>إضافة مورد</h1>
            <p>مورد خامات أو تشغيل خارجي</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.suppliers.index') }}" class="btn">رجوع للقائمة</a>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.suppliers.store') }}">
            @csrf
            <div class="form-toolbar">
                <h2>بيانات المورد</h2>
                <div class="form-toolbar-actions">
                    <a href="{{ route('admin.suppliers.index') }}" class="btn">إلغاء</a>
                    <button type="submit" class="btn-main">حفظ</button>
                </div>
            </div>
            @include('admin.suppliers._form', ['supplier' => null])
        </form>
    </div>
@endsection
