@extends('layouts.app')

@section('title', 'العملاء')

@section('content')
    @php
        $sortUrl = function (string $column) use ($filters) {
            $nextDir = ($filters['sort'] === $column && $filters['dir'] === 'asc') ? 'desc' : 'asc';

            return route('admin.customers.index', array_filter([
                'q' => $filters['q'] ?: null,
                'price_list' => $filters['price_list'] ?: null,
                'portal' => $filters['portal'] ?: null,
                'sort' => $column,
                'dir' => $nextDir,
            ]));
        };
    @endphp

    <div class="page-head">
        <div>
            <h1>العملاء</h1>
            <p>الحدود الائتمانية وكشوف الحساب وبوابة العميل</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.customers.create') }}" class="btn-add" title="إضافة عميل" aria-label="إضافة عميل">+</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.customers.index') }}" class="filters-bar">
        <div class="field field-grow">
            <label for="q">بحث</label>
            <input type="search" id="q" name="q" class="input" value="{{ $filters['q'] }}" placeholder="الاسم / الهاتف / الرقم الضريبي / يوزر البوابة">
        </div>
        <div class="field">
            <label for="price_list">قائمة الأسعار</label>
            <select id="price_list" name="price_list" class="input">
                <option value="">الكل</option>
                @foreach ($priceLists as $list)
                    <option value="{{ $list }}" @selected($filters['price_list'] === $list)>{{ $list }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="portal">بوابة العميل</label>
            <select id="portal" name="portal" class="input">
                <option value="">الكل</option>
                <option value="yes" @selected($filters['portal'] === 'yes')>لديه حساب</option>
                <option value="no" @selected($filters['portal'] === 'no')>بدون حساب</option>
            </select>
        </div>
        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
        <input type="hidden" name="dir" value="{{ $filters['dir'] }}">
        <div class="filters-actions">
            <button type="submit" class="btn btn-primary">تطبيق</button>
            <a href="{{ route('admin.customers.index') }}" class="btn">مسح</a>
        </div>
    </form>

    <div class="card" style="padding-top: var(--space-3); padding-bottom: var(--space-2);">
        <h3 style="margin:0 0 var(--space-3);">القائمة ({{ $customers->count() }})</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>حساب الشجرة</th>
                        <th class="{{ $filters['sort'] === 'name' ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('name') }}">العميل <span class="sort-ind">{{ $filters['sort'] === 'name' ? ($filters['dir'] === 'asc' ? '▲' : '▼') : '↕' }}</span></a>
                        </th>
                        <th>حساب البوابة</th>
                        <th class="{{ $filters['sort'] === 'payment_terms' ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('payment_terms') }}">شروط الدفع <span class="sort-ind">{{ $filters['sort'] === 'payment_terms' ? ($filters['dir'] === 'asc' ? '▲' : '▼') : '↕' }}</span></a>
                        </th>
                        <th class="{{ $filters['sort'] === 'price_list_name' ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('price_list_name') }}">قائمة الأسعار <span class="sort-ind">{{ $filters['sort'] === 'price_list_name' ? ($filters['dir'] === 'asc' ? '▲' : '▼') : '↕' }}</span></a>
                        </th>
                        <th class="{{ $filters['sort'] === 'credit_limit' ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('credit_limit') }}">الحد الائتماني <span class="sort-ind">{{ $filters['sort'] === 'credit_limit' ? ($filters['dir'] === 'asc' ? '▲' : '▼') : '↕' }}</span></a>
                        </th>
                        <th>الرصيد الحالي</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $c)
                        @php $bal = $c->currentBalance(); @endphp
                        <tr>
                            <td data-label="حساب الشجرة"><code>{{ $c->account?->code ?? '—' }}</code></td>
                            <td data-label="العميل">
                                <a href="{{ route('admin.customers.edit', $c) }}" class="row-link">{{ $c->name }}</a>
                            </td>
                            <td data-label="حساب البوابة">{{ $c->user?->username ?? '—' }}</td>
                            <td data-label="شروط الدفع">{{ $c->payment_terms }}</td>
                            <td data-label="قائمة الأسعار">{{ $c->price_list_name }}</td>
                            <td data-label="الحد الائتماني">{{ number_format($c->credit_limit, 2) }} ج.م</td>
                            <td data-label="الرصيد الحالي">
                                <strong style="color:{{ $bal > $c->credit_limit ? 'var(--rose)' : 'var(--ink)' }};">{{ number_format($bal, 2) }} ج.م</strong>
                            </td>
                            <td class="td-actions" data-label="">
                                <a href="{{ route('admin.customers.show', $c) }}" class="btn">كشف الحساب</a>
                                <a href="{{ route('admin.customers.edit', $c) }}" class="btn">تعديل</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" style="text-align:center;padding:28px;color:var(--muted);">لا توجد نتائج مطابقة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
