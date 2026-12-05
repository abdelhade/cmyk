@php
    /** @var \App\Models\User|null $user */
    $isEdit = isset($user) && $user;
@endphp

<div class="form-section">
    <div class="grid-2">
        <div class="field">
            <label for="name">الاسم *</label>
            <input
                type="text"
                id="name"
                name="name"
                class="input"
                value="{{ old('name', $user->name ?? '') }}"
                required
                autofocus
            >
        </div>

        <div class="field">
            <label for="username">اسم المستخدم *</label>
            <input
                type="text"
                id="username"
                name="username"
                class="input"
                value="{{ old('username', $user->username ?? '') }}"
                required
                autocomplete="off"
            >
        </div>

        <div class="field">
            <label for="email">البريد الإلكتروني *</label>
            <input
                type="email"
                id="email"
                name="email"
                class="input"
                value="{{ old('email', $user->email ?? '') }}"
                required
            >
        </div>

        <div class="field">
            <label for="role">الدور *</label>
            <select id="role" name="role" class="input" required>
                @foreach ($roles as $value => $label)
                    <option value="{{ $value }}" @selected(old('role', $user->role ?? 'sales') === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="password">
                كلمة المرور
                @if ($isEdit)
                    <span style="color:var(--muted);font-weight:600;">(اتركها فارغة للإبقاء)</span>
                @else
                    *
                @endif
            </label>
            <input
                type="password"
                id="password"
                name="password"
                class="input"
                minlength="6"
                autocomplete="new-password"
                @if (! $isEdit) required @endif
            >
        </div>

        <div class="field">
            <label>الحالة</label>
            <label style="display:inline-flex;align-items:center;gap:8px;min-height:38px;font-weight:700;margin:0;">
                <input type="hidden" name="is_active" value="0">
                <input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    @checked((string) old('is_active', $isEdit ? ($user->is_active ? '1' : '0') : '1') === '1')
                >
                نشط
            </label>
            @if ($isEdit && $user->customer)
                <div style="margin-top:10px;">
                    <span class="badge b-m">عميل مرتبط: {{ $user->customer->name }}</span>
                </div>
            @endif
        </div>
    </div>
</div>
