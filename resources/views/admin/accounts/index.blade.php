@extends('layouts.app')

@section('title', 'الحسابات')

@section('content')
    @php
        $sortUrl = function (string $column) use ($filters) {
            $nextDir = ($filters['sort'] === $column && $filters['dir'] === 'asc') ? 'desc' : 'asc';

            return route('admin.accounts.index', array_filter([
                'type' => $filters['type'] ?: null,
                'q' => $filters['q'] ?: null,
                'sort' => $column,
                'dir' => $nextDir,
            ]));
        };
    @endphp

    <div class="page-head">
        <div>
            <h1>الحسابات</h1>
            <p>{{ $accountTypes[$type] ?? 'كل الحسابات' }}</p>
        </div>
        <div class="page-head-actions">
            @if ($type === 'customer')
                <a href="{{ route('admin.customers.index') }}" class="btn">إدارة العملاء</a>
            @elseif ($type === 'supplier')
                <a href="{{ route('admin.suppliers.index') }}" class="btn">إدارة الموردين</a>
            @endif
            <a href="{{ route('admin.accounts.create', array_filter(['type' => $type ?: null])) }}" class="btn-add" title="إضافة حساب" aria-label="إضافة حساب">+</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.accounts.index') }}" class="filters-bar">
        <div class="field">
            <label for="type">النوع</label>
            <select id="type" name="type" class="input">
                @foreach ($accountTypes as $key => $label)
                    <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="field field-grow">
            <label for="q">بحث</label>
            <input type="search" id="q" name="q" class="input" value="{{ $filters['q'] }}" placeholder="كود / اسم الحساب">
        </div>
        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
        <input type="hidden" name="dir" value="{{ $filters['dir'] }}">
        <div class="filters-actions">
            <button type="submit" class="btn btn-primary">تطبيق</button>
            <a href="{{ route('admin.accounts.index', ['type' => $type]) }}" class="btn">مسح</a>
        </div>
    </form>

    <div class="card" style="padding-top: var(--space-3); padding-bottom: var(--space-2);">
        <h3 style="margin:0 0 var(--space-3);">القائمة ({{ $accounts->count() }})</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="{{ $filters['sort'] === 'code' ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('code') }}">الكود <span class="sort-ind">{{ $filters['sort'] === 'code' ? ($filters['dir'] === 'asc' ? '▲' : '▼') : '↕' }}</span></a>
                        </th>
                        <th class="{{ $filters['sort'] === 'name' ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('name') }}">اسم الحساب <span class="sort-ind">{{ $filters['sort'] === 'name' ? ($filters['dir'] === 'asc' ? '▲' : '▼') : '↕' }}</span></a>
                        </th>
                        <th>التصنيف</th>
                        <th>الرصيد</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($accounts as $acc)
                        <tr>
                            <td data-label="الكود"><code>{{ $acc->code }}</code></td>
                            <td data-label="اسم الحساب">{{ $acc->name }}</td>
                            <td data-label="التصنيف"><span class="badge b-c">{{ $acc->categoryLabel() }}</span></td>
                            <td data-label="الرصيد"><strong>{{ number_format($acc->balance(), 2) }} ج.م</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="text-align:center;padding:28px;color:var(--muted);">لا توجد حسابات مطابقة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
