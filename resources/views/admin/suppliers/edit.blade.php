@extends('layouts.app')

@section('title', 'تعديل مورد')

@section('content')
    <div class="page-head">
        <div>
            <h1>تعديل مورد</h1>
            <p>{{ $supplier->name }} @if($supplier->account)<span style="color:var(--cyan);">({{ $supplier->account->code }})</span>@endif</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.suppliers.index') }}" class="btn">رجوع للقائمة</a>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.suppliers.update', $supplier) }}">
            @csrf
            @method('PUT')
            <div class="form-toolbar">
                <h2>بيانات المورد</h2>
                <div class="form-toolbar-actions">
                    <a href="{{ route('admin.suppliers.index') }}" class="btn">إلغاء</a>
                    <button type="submit" class="btn-main">حفظ</button>
                </div>
            </div>
            @include('admin.suppliers._form', ['supplier' => $supplier])
        </form>
    </div>
@endsection
