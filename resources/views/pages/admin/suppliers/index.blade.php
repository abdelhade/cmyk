@extends('layouts.app')

@section('title', 'الموردين')

@section('content')
    <div class="page-head">
        <div>
            <h1>الموردين</h1>
            <p>خامات وتشغيل خارجي</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.suppliers.create') }}" class="btn-add" title="إضافة مورد" aria-label="إضافة مورد">+</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.suppliers.index') }}" class="filters-bar">
        <div class="field field-grow">
            <label for="q">بحث</label>
            <input type="search" id="q" name="q" class="input" value="{{ $filters['q'] }}" placeholder="الاسم / الهاتف / التخصص">
        </div>
        <div class="field">
            <label for="type">النوع</label>
            <select id="type" name="type" class="input">
                <option value="">الكل</option>
                <option value="material" @selected($filters['type'] === 'material')>خامات</option>
                <option value="outsource" @selected($filters['type'] === 'outsource')>تشغيل خارجي</option>
            </select>
        </div>
        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
        <input type="hidden" name="dir" value="{{ $filters['dir'] }}">
        <div class="filters-actions">
            <button type="submit" class="btn btn-primary">تطبيق</button>
            <a href="{{ route('admin.suppliers.index') }}" class="btn">مسح</a>
        </div>
    </form>

    <div class="card" style="padding-top: var(--space-3); padding-bottom: var(--space-2);">
        <h3 style="margin:0 0 var(--space-3);">القائمة ({{ $suppliers->total() }})</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>حساب الشجرة</th>
                        <th class="{{ $isSorted('name') ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('name') }}">المورد <span class="sort-ind">{{ $sortIndicator('name') }}</span></a>
                        </th>
                        <th class="{{ $isSorted('type') ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('type') }}">النوع <span class="sort-ind">{{ $sortIndicator('type') }}</span></a>
                        </th>
                        <th>التخصص</th>
                        <th>الرصيد المستحق</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($suppliers as $sup)
                        <tr>
                            <td data-label="حساب الشجرة"><code>{{ $sup->account?->code ?? '—' }}</code></td>
                            <td data-label="المورد"><a href="{{ route('admin.suppliers.edit', $sup) }}" class="row-link">{{ $sup->name }}</a></td>
                            <td data-label="النوع"><span class="badge {{ $sup->type === 'outsource' ? 'b-m' : 'b-c' }}">{{ $sup->typeLabel() }}</span></td>
                            <td data-label="التخصص">{{ $sup->specialty ?? '—' }}</td>
                            <td data-label="الرصيد المستحق"><strong>{{ number_format($balances[$sup->id] ?? 0, 2) }} ج.م</strong></td>
                            <td class="td-actions" data-label="">
                                <a href="{{ route('admin.suppliers.edit', $sup) }}" class="btn btn-icon btn-primary" title="تعديل" aria-label="تعديل">
                                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="text-align:center;padding:28px;color:var(--muted);">لا توجد نتائج مطابقة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:var(--space-3);">{{ $suppliers->links() }}</div>
    </div>
@endsection
