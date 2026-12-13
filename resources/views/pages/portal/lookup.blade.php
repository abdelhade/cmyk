@extends('layouts.app')

@section('title', 'متابعة الطلب')

@section('content')
    <div class="page-head">
        <div>
            <h1>متابعة الطلب</h1>
            <p>أدخل رقم الأمر ورقم الهاتف المسجل لدى المطبعة لعرض حالة الطلب واعتماد البروفة.</p>
        </div>
    </div>

    <div class="card" style="max-width: 520px;">
        <form method="POST" action="{{ route('portal.track') }}">
            @csrf
            <div class="form-toolbar">
                <h2>بيانات المتابعة</h2>
                <div class="form-toolbar-actions">
                    <button type="submit" class="btn-main">عرض حالة الطلب</button>
                </div>
            </div>
            <div class="field">
                <label for="order_number">رقم الطلب *</label>
                <input type="text" id="order_number" name="order_number" class="input" value="{{ old('order_number') }}" required autofocus placeholder="ORD-2084" autocomplete="off">
            </div>
            <div class="field">
                <label for="phone">رقم الهاتف *</label>
                <input type="tel" id="phone" name="phone" class="input" value="{{ old('phone') }}" required placeholder="01012345678" autocomplete="tel">
            </div>
        </form>
    </div>

    @if ($verifiedOrders->isNotEmpty())
        <div class="card">
            <h3 style="margin:0 0 var(--space-3);">طلبات تم التحقق منها في هذه الجلسة</h3>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>رقم الطلب</th>
                            <th>العنوان</th>
                            <th>المرحلة</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($verifiedOrders as $tracked)
                            <tr>
                                <td data-label="رقم الطلب"><code>{{ $tracked->order_number }}</code></td>
                                <td data-label="العنوان">
                                    <a href="{{ route('portal.orders.show', $tracked) }}" class="row-link">{{ $tracked->title }}</a>
                                </td>
                                <td data-label="المرحلة">{{ $tracked->stage }}. {{ $tracked->stageName() }}</td>
                                <td class="td-actions" data-label="">
                                    <a href="{{ route('portal.orders.show', $tracked) }}" class="btn">فتح</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
