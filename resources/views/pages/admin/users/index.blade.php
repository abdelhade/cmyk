@extends('layouts.app')

@section('title', 'المستخدمون')

@section('content')
    <div class="page-head">
        <div>
            <h1>المستخدمون</h1>
            <p>حسابات الموظفين وصلاحيات الشاشات</p>
        </div>
        <div class="page-head-actions">
            @if (auth()->user()->hasPermission('users.create'))
                <a href="{{ route('admin.users.create') }}" class="btn-add" title="إضافة مستخدم" aria-label="إضافة مستخدم">+</a>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}" class="filters-bar">
        <div class="field field-grow">
            <label for="q">بحث</label>
            <input type="search" id="q" name="q" class="input" value="{{ $filters['q'] }}" placeholder="الاسم / اسم المستخدم">
        </div>
        <div class="field">
            <label for="status">الحالة</label>
            <select id="status" name="status" class="input">
                <option value="">الكل</option>
                <option value="active" @selected($filters['status'] === 'active')>نشط</option>
                <option value="inactive" @selected($filters['status'] === 'inactive')>معطّل</option>
            </select>
        </div>
        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
        <input type="hidden" name="dir" value="{{ $filters['dir'] }}">
        <div class="filters-actions">
            <button type="submit" class="btn btn-primary">تطبيق</button>
            <a href="{{ route('admin.users.index') }}" class="btn">مسح</a>
        </div>
    </form>

    <div class="card" style="padding-top: var(--space-3); padding-bottom: var(--space-2);">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:var(--space-3);flex-wrap:wrap;">
            <h3 style="margin:0;">القائمة ({{ $users->total() }})</h3>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="{{ $isSorted('name') ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('name') }}">الاسم <span class="sort-ind">{{ $sortIndicator('name') }}</span></a>
                        </th>
                        <th class="{{ $isSorted('username') ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('username') }}">اسم المستخدم <span class="sort-ind">{{ $sortIndicator('username') }}</span></a>
                        </th>
                        <th class="{{ $isSorted('role') ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('role') }}">الدور <span class="sort-ind">{{ $sortIndicator('role') }}</span></a>
                        </th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td data-label="الاسم">
                                @if (auth()->user()->hasPermission('users.create'))
                                    <a href="{{ route('admin.users.edit', $user) }}" class="row-link">{{ $user->name }}</a>
                                @else
                                    {{ $user->name }}
                                @endif
                            </td>
                            <td data-label="اسم المستخدم"><code>{{ $user->username }}</code></td>
                            <td data-label="الدور"><span class="badge b-c">{{ $user->roleLabel() }}</span></td>
                            <td class="td-actions" data-label="">
                                @if (auth()->user()->hasPermission('users.create'))
                                    <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-icon btn-primary" title="تعديل" aria-label="تعديل">
                                        <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                    </a>
                                @endif
                                @if (auth()->user()->hasPermission('users.delete') && $user->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" style="display:inline;" onsubmit="return confirm('حذف المستخدم «{{ $user->name }}»؟');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-icon btn-rose" title="حذف" aria-label="حذف">
                                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align:center;padding:28px;color:var(--muted);">لا توجد نتائج مطابقة.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:var(--space-3);">{{ $users->links() }}</div>
    </div>
@endsection
