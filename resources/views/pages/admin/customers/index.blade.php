@extends('layouts.app')

@section('title', 'العملاء')

@section('content')
    <div class="page-head">
        <div>
            <h1>العملاء</h1>
            <p>الحدود الائتمانية وكشوف الحساب ورقم الهاتف لمتابعة الطلب</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.customers.create') }}" class="btn-add" title="إضافة عميل" aria-label="إضافة عميل">+</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.customers.index') }}" class="filters-bar">
        <div class="field field-grow">
            <label for="q">بحث</label>
            <input type="search" id="q" name="q" class="input" value="{{ $filters['q'] }}" placeholder="الاسم / الهاتف / الرقم الضريبي">
        </div>
        <div class="field">
            <label for="customer_category_id">الفئة</label>
            <select id="customer_category_id" name="customer_category_id" class="input" data-no-quick-create>
                <option value="">الكل</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($filters['customer_category_id'] === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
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
        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
        <input type="hidden" name="dir" value="{{ $filters['dir'] }}">
        <div class="filters-actions">
            <button type="submit" class="btn btn-primary">تطبيق</button>
            <a href="{{ route('admin.customers.index') }}" class="btn">مسح</a>
        </div>
    </form>

    <div class="card" style="padding-top: var(--space-3); padding-bottom: var(--space-2);">
        <h3 style="margin:0 0 var(--space-3);">القائمة ({{ $customers->total() }})</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>حساب الشجرة</th>
                        <th class="{{ $isSorted('name') ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('name') }}">العميل <span class="sort-ind">{{ $sortIndicator('name') }}</span></a>
                        </th>
                        <th>الهاتف</th>
                        <th>الفئة</th>
                        <th class="{{ $isSorted('payment_terms') ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('payment_terms') }}">شروط الدفع <span class="sort-ind">{{ $sortIndicator('payment_terms') }}</span></a>
                        </th>
                        <th class="{{ $isSorted('price_list_name') ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('price_list_name') }}">قائمة الأسعار <span class="sort-ind">{{ $sortIndicator('price_list_name') }}</span></a>
                        </th>
                        <th class="{{ $isSorted('credit_limit') ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('credit_limit') }}">الحد الائتماني <span class="sort-ind">{{ $sortIndicator('credit_limit') }}</span></a>
                        </th>
                        <th>الرصيد الحالي</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $c)
                        <tr>
                            <td data-label="حساب الشجرة"><code>{{ $c->account?->code ?? '—' }}</code></td>
                            <td data-label="العميل">
                                <a href="{{ route('admin.customers.edit', $c) }}" class="row-link">{{ $c->name }}</a>
                            </td>
                            <td data-label="الهاتف">{{ $c->phone ?: '—' }}</td>
                            <td data-label="الفئة">{{ $c->category?->name ?? ($c->classification ?: '—') }}</td>
                            <td data-label="شروط الدفع">{{ $c->payment_terms }}</td>
                            <td data-label="قائمة الأسعار">{{ $c->price_list_name }}</td>
                            <td data-label="الحد الائتماني">{{ number_format($c->credit_limit, 2) }} ج.م</td>
                            <td data-label="الرصيد الحالي">
                                <strong style="color:{{ $balances[$c->id] > $c->credit_limit ? 'var(--rose)' : 'var(--ink)' }};">{{ number_format($balances[$c->id], 2) }} ج.م</strong>
                            </td>
                            <td class="td-actions" data-label="">
                                <a href="{{ route('admin.customers.show', $c) }}" class="btn btn-icon" title="عرض كشف الحساب" aria-label="عرض كشف الحساب">
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                </a>
                                <a href="{{ route('admin.customers.edit', $c) }}" class="btn btn-icon btn-primary" title="تعديل" aria-label="تعديل">
                                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" style="text-align:center;padding:28px;color:var(--muted);">لا توجد نتائج مطابقة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:var(--space-3);">{{ $customers->links() }}</div>
    </div>
@endsection
