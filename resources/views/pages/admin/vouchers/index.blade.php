@extends('layouts.app')

@section('title', 'السندات')

@section('content')
    <div class="page-head">
        <div>
            <h1>السندات</h1>
            <p>سندات القبض والدفع</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.vouchers.create', ['mode' => 'receipt']) }}" class="btn">سند قبض</a>
            <a href="{{ route('admin.vouchers.create', ['mode' => 'payment']) }}" class="btn">سند دفع</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.vouchers.index') }}" class="filters-bar">
        <div class="field">
            <label for="type">النوع</label>
            <select id="type" name="type" class="input">
                <option value="">الكل</option>
                <option value="receipt" @selected($filters['type'] === 'receipt')>قبض</option>
                <option value="payment" @selected($filters['type'] === 'payment')>دفع</option>
            </select>
        </div>
        <div class="field field-grow">
            <label for="q">بحث</label>
            <input type="search" id="q" name="q" class="input" value="{{ $filters['q'] }}" placeholder="رقم / مرجع / بيان">
        </div>
        <div class="filters-actions">
            <button type="submit" class="btn btn-primary">تطبيق</button>
            <a href="{{ route('admin.vouchers.index') }}" class="btn">مسح</a>
        </div>
    </form>

    <div class="card" style="padding-top: var(--space-3);">
        <h3 style="margin:0 0 var(--space-3);">القائمة ({{ $entries->total() }})</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>النوع</th>
                        <th>الرقم</th>
                        <th>التاريخ</th>
                        <th>المبلغ</th>
                        <th>الصندوق / البنك</th>
                        <th>الحساب المقابل</th>
                        <th>البيان</th>
                        <th>المرجع</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($entries as $je)
                        <tr>
                            <td>
                                <span class="badge {{ $voucherKindBadge($je) }}">{{ $voucherKindLabel($je) }}</span>
                            </td>
                            <td><strong>{{ $je->entry_number }}</strong></td>
                            <td>{{ $je->entry_date->format('Y-m-d') }}</td>
                            <td><strong>{{ number_format($voucherAmount($je), 2) }} ج.م</strong></td>
                            <td>{{ $cashSideLabel($je) }}</td>
                            <td>{{ $counterSideLabel($je) }}</td>
                            <td>{{ $je->description }}</td>
                            <td>{{ $je->reference ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align:center;padding:28px;color:var(--muted);">لا توجد سندات.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:var(--space-3);">{{ $entries->links() }}</div>
    </div>
@endsection
