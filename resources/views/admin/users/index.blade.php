@extends('layouts.app')

@section('title', 'المستخدمون')

@section('content')
    @php
        $sortUrl = function (string $column) use ($filters) {
            $nextDir = ($filters['sort'] === $column && $filters['dir'] === 'asc') ? 'desc' : 'asc';

            return route('admin.users.index', array_filter([
                'q' => $filters['q'] ?: null,
                'role' => $filters['role'] ?: null,
                'status' => $filters['status'] ?: null,
                'sort' => $column,
                'dir' => $nextDir,
            ]));
        };
    @endphp

    <div class="page-head">
        <div>
            <h1>المستخدمون</h1>
            <p>حسابات الموظفين وبوابة العملاء</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.users.create') }}" class="btn-add" title="إضافة مستخدم" aria-label="إضافة مستخدم">+</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}" class="filters-bar">
        <div class="field field-grow">
            <label for="q">بحث</label>
            <input type="search" id="q" name="q" class="input" value="{{ $filters['q'] }}" placeholder="الاسم / اسم المستخدم / البريد">
        </div>
        <div class="field">
            <label for="role">الدور</label>
            <select id="role" name="role" class="input">
                <option value="">الكل</option>
                @foreach ($roles as $value => $label)
                    <option value="{{ $value }}" @selected($filters['role'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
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
            <h3 style="margin:0;">القائمة ({{ $users->count() }})</h3>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="{{ $filters['sort'] === 'name' ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('name') }}">الاسم <span class="sort-ind">{{ $filters['sort'] === 'name' ? ($filters['dir'] === 'asc' ? '▲' : '▼') : '↕' }}</span></a>
                        </th>
                        <th class="{{ $filters['sort'] === 'username' ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('username') }}">اسم المستخدم <span class="sort-ind">{{ $filters['sort'] === 'username' ? ($filters['dir'] === 'asc' ? '▲' : '▼') : '↕' }}</span></a>
                        </th>
                        <th class="{{ $filters['sort'] === 'email' ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('email') }}">البريد <span class="sort-ind">{{ $filters['sort'] === 'email' ? ($filters['dir'] === 'asc' ? '▲' : '▼') : '↕' }}</span></a>
                        </th>
                        <th class="{{ $filters['sort'] === 'role' ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('role') }}">الدور <span class="sort-ind">{{ $filters['sort'] === 'role' ? ($filters['dir'] === 'asc' ? '▲' : '▼') : '↕' }}</span></a>
                        </th>
                        <th>مرتبط بعميل</th>
                        <th class="{{ $filters['sort'] === 'is_active' ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('is_active') }}">الحالة <span class="sort-ind">{{ $filters['sort'] === 'is_active' ? ($filters['dir'] === 'asc' ? '▲' : '▼') : '↕' }}</span></a>
                        </th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td data-label="الاسم">
                                <a href="{{ route('admin.users.edit', $user) }}" class="row-link">{{ $user->name }}</a>
                            </td>
                            <td data-label="اسم المستخدم"><code>{{ $user->username }}</code></td>
                            <td data-label="البريد">{{ $user->email }}</td>
                            <td data-label="الدور">
                                <span class="badge {{ $user->role === 'customer' ? 'b-m' : 'b-c' }}">{{ $user->roleLabel() }}</span>
                            </td>
                            <td data-label="مرتبط بعميل">{{ $user->customer?->name ?? '—' }}</td>
                            <td data-label="الحالة">
                                @if ($user->is_active)
                                    <span class="badge b-g">نشط</span>
                                @else
                                    <span class="badge b-r">معطّل</span>
                                @endif
                            </td>
                            <td class="td-actions" data-label="">
                                <a href="{{ route('admin.users.edit', $user) }}" class="btn">تعديل</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:28px;color:var(--muted);">لا توجد نتائج مطابقة.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
