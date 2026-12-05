@extends('layouts.app')

@section('title', 'المستخدمون')

@section('content')
    <div class="page-head">
        <div>
            <h1>إدارة المستخدمين</h1>
            <p>حسابات الموظفين وبوابة العملاء — الأدوار، التفعيل، وكلمات المرور</p>
        </div>
    </div>

    <div class="card">
        <h3>إضافة مستخدم جديد</h3>
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf
            <div class="grid-3">
                <div class="field">
                    <label>الاسم *</label>
                    <input type="text" name="name" class="input" value="{{ old('name') }}" required>
                </div>
                <div class="field">
                    <label>اسم المستخدم *</label>
                    <input type="text" name="username" class="input" value="{{ old('username') }}" required autocomplete="off">
                </div>
                <div class="field">
                    <label>البريد الإلكتروني *</label>
                    <input type="email" name="email" class="input" value="{{ old('email') }}" required>
                </div>
                <div class="field">
                    <label>الدور *</label>
                    <select name="role" class="input" required>
                        @foreach ($roles as $value => $label)
                            <option value="{{ $value }}" @selected(old('role', 'sales') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>كلمة المرور *</label>
                    <input type="password" name="password" class="input" required minlength="6" autocomplete="new-password">
                </div>
                <div class="field">
                    <label>الحالة</label>
                    <label style="display:inline-flex;align-items:center;gap:8px;margin-top:8px;font-weight:700;">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', '1') == '1')>
                        نشط
                    </label>
                </div>
            </div>
            <button type="submit" class="btn btn-cyan">حفظ المستخدم</button>
        </form>
    </div>

    <div class="card">
        <h3>قائمة المستخدمين ({{ $users->count() }})</h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>الاسم</th>
                        <th>اسم المستخدم</th>
                        <th>البريد</th>
                        <th>الدور</th>
                        <th>مرتبط بعميل</th>
                        <th>الحالة</th>
                        <th>تحديث</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td colspan="7" style="padding:0;border:none;">
                                <form method="POST" action="{{ route('admin.users.update', $user) }}" style="display:block;padding:10px 12px;border-bottom:1px solid var(--border);">
                                    @csrf
                                    @method('PUT')
                                    <div class="grid-3" style="align-items:end;margin:0;">
                                        <div class="field" style="margin:0;">
                                            <label>الاسم</label>
                                            <input type="text" name="name" class="input" value="{{ $user->name }}" required>
                                        </div>
                                        <div class="field" style="margin:0;">
                                            <label>اسم المستخدم</label>
                                            <input type="text" name="username" class="input" value="{{ $user->username }}" required>
                                        </div>
                                        <div class="field" style="margin:0;">
                                            <label>البريد</label>
                                            <input type="email" name="email" class="input" value="{{ $user->email }}" required>
                                        </div>
                                        <div class="field" style="margin:0;">
                                            <label>الدور</label>
                                            <select name="role" class="input" required>
                                                @foreach ($roles as $value => $label)
                                                    <option value="{{ $value }}" @selected($user->role === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field" style="margin:0;">
                                            <label>كلمة مرور جديدة (اختياري)</label>
                                            <input type="password" name="password" class="input" minlength="6" placeholder="اتركها فارغة للإبقاء" autocomplete="new-password">
                                        </div>
                                        <div class="field" style="margin:0;">
                                            <label>الحالة / العميل</label>
                                            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;min-height:38px;">
                                                <label style="display:inline-flex;align-items:center;gap:6px;font-weight:700;margin:0;">
                                                    <input type="hidden" name="is_active" value="0">
                                                    <input type="checkbox" name="is_active" value="1" @checked($user->is_active)>
                                                    {{ $user->is_active ? 'نشط' : 'معطّل' }}
                                                </label>
                                                <span class="badge {{ $user->role === 'customer' ? 'b-m' : 'b-c' }}">
                                                    {{ $user->customer?->name ?? ($user->isStaff() ? 'موظف' : '—') }}
                                                </span>
                                                <button type="submit" class="btn btn-primary">حفظ</button>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">لا يوجد مستخدمون بعد.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
