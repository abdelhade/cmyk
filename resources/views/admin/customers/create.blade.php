@extends('layouts.app')

@section('title', 'إضافة عميل')

@section('content')
    <div class="page-head">
        <div>
            <h1>إضافة عميل</h1>
            <p>بيانات العميل والحد الائتماني وحساب البوابة</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.customers.index') }}" class="btn">رجوع للقائمة</a>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.customers.store') }}">
            @csrf
            <div class="form-toolbar">
                <h2>بيانات العميل</h2>
                <div class="form-toolbar-actions">
                    <a href="{{ route('admin.customers.index') }}" class="btn">إلغاء</a>
                    <button type="submit" class="btn-main">حفظ</button>
                </div>
            </div>
            @include('admin.customers._form', ['customer' => null])
        </form>
    </div>
@endsection
