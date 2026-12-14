@extends('layouts.app')

@section('title', 'تعديل حساب — ' . $account->name)

@section('content')
    <div class="page-head">
        <div>
            <h1>تعديل الحساب</h1>
            <p><code>{{ $account->code }}</code> — {{ $account->name }}</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.accounts.show', $account) }}" class="btn">عرض الحساب</a>
            <a href="{{ route('admin.accounts.index', ['type' => $type]) }}" class="btn">رجوع للحسابات</a>
        </div>
    </div>

    @if ($isSystemAccount())
        <div class="alert alert-warning" style="margin-bottom: var(--space-4); padding: var(--space-3); background: #fef9c3; border: 1px solid #fde047; border-radius: 6px; color: #713f12;">
            ⚠️ هذا حساب نظام رئيسي — يمكن تعديل الاسم فقط.
        </div>
    @endif

    <div class="card">
        <form method="POST" action="{{ route('admin.accounts.update', $account) }}">
            @csrf
            @method('PUT')

            <div class="form-toolbar">
                <h2>بيانات الحساب</h2>
                <div class="form-toolbar-actions">
                    <a href="{{ route('admin.accounts.show', $account) }}" class="btn">إلغاء</a>
                    <button type="submit" class="btn-main">حفظ التغييرات</button>
                </div>
            </div>

            <div class="form-section">
                <div class="grid-2">
                    <div class="field">
                        <label for="name">اسم الحساب *</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            class="input @error('name') is-invalid @enderror"
                            value="{{ old('name', $account->name) }}"
                            required
                            autofocus
                        >
                        @error('name')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label>الكود</label>
                        <input type="text" class="input" value="{{ $account->code }}" readonly>
                    </div>

                    <div class="field">
                        <label>التصنيف</label>
                        <input type="text" class="input" value="{{ $categoryLabel }}" readonly>
                    </div>

                    <div class="field">
                        <label>النوع</label>
                        <input type="text" class="input" value="{{ $account->typeLabel() }}" readonly>
                    </div>

                    @if ($account->parent)
                        <div class="field">
                            <label>الحساب الرئيسي</label>
                            <input type="text" class="input" value="{{ $account->parent->code }} — {{ $account->parent->name }}" readonly>
                        </div>
                    @endif

                    @if (! $isSystemAccount())
                        <div class="field">
                            <label>الحالة</label>
                            <label class="toggle-label" style="display:flex;align-items:center;gap:8px;cursor:pointer;margin-top:8px;">
                                <input
                                    type="checkbox"
                                    name="is_active"
                                    value="1"
                                    @checked(old('is_active', $account->is_active))
                                    style="width:18px;height:18px;accent-color:var(--cyan,#00aeef);"
                                >
                                <span>الحساب نشط</span>
                            </label>
                        </div>
                    @endif
                </div>
            </div>
        </form>
    </div>
@endsection
