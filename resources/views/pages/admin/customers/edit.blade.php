@extends('layouts.app')

@section('title', 'تعديل عميل')

@section('content')
    <div class="page-head">
        <div>
            <h1>تعديل عميل</h1>
            <p>{{ $customer->name }} @if($customer->account)<span style="color:var(--cyan);">({{ $customer->account->code }})</span>@endif</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.customers.show', $customer) }}" class="btn">كشف الحساب</a>
            <a href="{{ route('admin.customers.index') }}" class="btn">رجوع للقائمة</a>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.customers.update', $customer) }}">
            @csrf
            @method('PUT')
            <div class="form-toolbar">
                <h2>بيانات العميل</h2>
                <div class="form-toolbar-actions">
                    <a href="{{ route('admin.customers.index') }}" class="btn">إلغاء</a>
                    <button type="submit" class="btn-main">حفظ</button>
                </div>
            </div>
            <x-admin.customers.form :customer="$customer" :categories="$categories" />
        </form>
    </div>
@endsection
