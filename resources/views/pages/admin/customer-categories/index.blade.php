@extends('layouts.app')

@section('title', 'فئات العملاء')

@section('content')
    <div class="page-head">
        <div>
            <h1>فئات العملاء</h1>
            <p>تصنيف العملاء عند الإضافة والتعديل</p>
        </div>
        <div class="page-head-actions">
            @if ($canCreate())
                <a href="{{ route('admin.customer-categories.create') }}" class="btn-add" title="إضافة فئة" aria-label="إضافة فئة">+</a>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('admin.customer-categories.index') }}" class="filters-bar">
        <div class="field field-grow">
            <label for="q">بحث</label>
            <input type="search" id="q" name="q" class="input" value="{{ $filters['q'] }}" placeholder="اسم الفئة">
        </div>
        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
        <input type="hidden" name="dir" value="{{ $filters['dir'] }}">
        <div class="filters-actions">
            <button type="submit" class="btn btn-primary">تطبيق</button>
            <a href="{{ route('admin.customer-categories.index') }}" class="btn">مسح</a>
        </div>
    </form>

    <div class="card" style="padding-top: var(--space-3); padding-bottom: var(--space-2);">
        <h3 style="margin:0 0 var(--space-3);">القائمة ({{ $categories->count() }})</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="{{ $isSorted('name') ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('name') }}">الفئة <span class="sort-ind">{{ $sortIndicator('name') }}</span></a>
                        </th>
                        <th class="{{ $isSorted('customers_count') ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('customers_count') }}">عدد العملاء <span class="sort-ind">{{ $sortIndicator('customers_count') }}</span></a>
                        </th>
                        <th class="{{ $isSorted('created_at') ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('created_at') }}">تاريخ الإضافة <span class="sort-ind">{{ $sortIndicator('created_at') }}</span></a>
                        </th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td data-label="الفئة">
                                @if ($canCreate())
                                    <a href="{{ route('admin.customer-categories.edit', $category) }}" class="row-link">{{ $category->name }}</a>
                                @else
                                    {{ $category->name }}
                                @endif
                            </td>
                            <td data-label="عدد العملاء">{{ $category->customers_count }}</td>
                            <td data-label="تاريخ الإضافة">{{ $category->created_at?->format('Y-m-d') }}</td>
                            <td class="td-actions" data-label="">
                                @if ($canCreate())
                                    <a href="{{ route('admin.customer-categories.edit', $category) }}" class="btn btn-icon btn-primary" title="تعديل" aria-label="تعديل">
                                        <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="text-align:center;padding:28px;color:var(--muted);">لا توجد فئات بعد.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
