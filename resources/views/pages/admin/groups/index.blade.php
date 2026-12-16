@extends('layouts.app')

@section('title', 'مجموعات الأصناف')

@section('content')
    <div class="page-head">
        <div>
            <h1>مجموعات الأصناف</h1>
            <p>التقسيم الشجري للكتالوج</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.groups.create') }}" class="btn-add" title="إضافة مجموعة" aria-label="إضافة مجموعة">+</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.groups.index') }}" class="filters-bar">
        <div class="field field-grow">
            <label for="q">بحث</label>
            <input type="search" id="q" name="q" class="input" value="{{ $filters['q'] }}" placeholder="اسم المجموعة">
        </div>
        <div class="field">
            <label for="activity_type">النشاط</label>
            <select id="activity_type" name="activity_type" class="input">
                <option value="">الكل</option>
                @foreach (['offset' => 'أوفست', 'screen' => 'سكرين', 'signage' => 'يفط', 'digital' => 'ديجيتال', 'raw_material' => 'خامات'] as $value => $label)
                    <option value="{{ $value }}" @selected($filters['activity_type'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="filters-actions">
            <button type="submit" class="btn btn-primary">تطبيق</button>
            <a href="{{ route('admin.groups.index') }}" class="btn">مسح</a>
        </div>
    </form>

    <div class="card" style="padding-top: var(--space-3);">
        <h3 style="margin:0 0 var(--space-3);">القائمة ({{ $groups->count() }})</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>المجموعة</th><th>الأب</th><th>النشاط</th><th>عدد الأصناف</th><th></th></tr></thead>
                <tbody>
                    @forelse ($groups as $group)
                        <tr>
                            <td data-label="المجموعة"><a href="{{ route('admin.groups.edit', $group) }}" class="row-link">{{ $group->name }}</a></td>
                            <td data-label="الأب">{{ $group->parent?->name ?? '—' }}</td>
                            <td data-label="النشاط"><span class="badge b-c">{{ $group->activity_type }}</span></td>
                            <td data-label="عدد الأصناف">{{ $group->items_count }}</td>
                            <td class="td-actions" data-label="">
                                <a href="{{ route('admin.groups.edit', $group) }}" class="btn btn-icon btn-primary" title="تعديل" aria-label="تعديل">
                                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="text-align:center;padding:28px;color:var(--muted);">لا توجد مجموعات.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
