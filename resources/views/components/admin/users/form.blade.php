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
            <label for="role">الدور *</label>
            <select id="role" name="role" class="input" required>
                @foreach ($roles as $roleKey => $roleLabel)
                    <option value="{{ $roleKey }}" @selected($selectedRole === $roleKey)>{{ $roleLabel }}</option>
                @endforeach
            </select>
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

@if (! $isEdit || $user->role !== 'customer')
    <div class="form-section">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:var(--space-3);">
            <div>
                <h3 style="margin:0 0 4px;">صلاحيات الشاشات</h3>
                <p style="margin:0;color:var(--muted);font-size:13px;">عرض · إضافة · حذف — مباشرة على المستخدم بدون دور وسيط</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <button type="button" class="btn" data-perm-all>تحديد الكل</button>
                <button type="button" class="btn" data-perm-none>إلغاء الكل</button>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table" id="permissions-matrix">
                <thead>
                    <tr>
                        <th>الشاشة</th>
                        @foreach ($actions as $action => $label)
                            <th style="text-align:center;width:88px;">{{ $label }}</th>
                        @endforeach
                        <th style="text-align:center;width:100px;">الكل</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($screens as $screen => $screenLabel)
                        <tr data-perm-row="{{ $screen }}">
                            <td>
                                <strong>{{ $screenLabel }}</strong>
                                @foreach (($customs[$screen] ?? []) as $customKey => $customLabel)
                                    <div style="margin-top:8px;">
                                        <label style="display:inline-flex;align-items:center;gap:6px;font-weight:600;margin:0;font-size:13px;">
                                            <input
                                                type="checkbox"
                                                name="permissions[]"
                                                value="{{ $customKey }}"
                                                class="perm-check"
                                                data-screen="{{ $screen }}"
                                                @checked($isChecked($customKey))
                                            >
                                            {{ $customLabel }}
                                        </label>
                                    </div>
                                @endforeach
                            </td>
                            @foreach ($actions as $action => $label)
                                @php $key = $screen.'.'.$action; @endphp
                                <td style="text-align:center;">
                                    <input
                                        type="checkbox"
                                        name="permissions[]"
                                        value="{{ $key }}"
                                        class="perm-check"
                                        data-screen="{{ $screen }}"
                                        data-action="{{ $action }}"
                                        @checked($isChecked($key))
                                        aria-label="{{ $screenLabel }} — {{ $label }}"
                                    >
                                </td>
                            @endforeach
                            <td style="text-align:center;">
                                <input type="checkbox" class="perm-row-all" data-screen="{{ $screen }}" aria-label="كل صلاحيات {{ $screenLabel }}">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <script>
        (function () {
            const matrix = document.getElementById('permissions-matrix');
            if (!matrix) return;

            const syncRow = (screen) => {
                const checks = matrix.querySelectorAll('.perm-check[data-screen="' + screen + '"]');
                const rowAll = matrix.querySelector('.perm-row-all[data-screen="' + screen + '"]');
                if (!rowAll) return;
                const total = checks.length;
                const checked = [...checks].filter((el) => el.checked).length;
                rowAll.checked = total > 0 && checked === total;
                rowAll.indeterminate = checked > 0 && checked < total;
            };

            matrix.querySelectorAll('[data-perm-row]').forEach((row) => syncRow(row.getAttribute('data-perm-row')));

            matrix.addEventListener('change', (e) => {
                const t = e.target;
                if (t.classList.contains('perm-row-all')) {
                    matrix.querySelectorAll('.perm-check[data-screen="' + t.dataset.screen + '"]').forEach((el) => {
                        el.checked = t.checked;
                    });
                    syncRow(t.dataset.screen);
                    return;
                }
                if (t.classList.contains('perm-check')) {
                    syncRow(t.dataset.screen);
                }
            });

            document.querySelector('[data-perm-all]')?.addEventListener('click', () => {
                matrix.querySelectorAll('.perm-check').forEach((el) => { el.checked = true; });
                matrix.querySelectorAll('[data-perm-row]').forEach((row) => syncRow(row.getAttribute('data-perm-row')));
            });

            document.querySelector('[data-perm-none]')?.addEventListener('click', () => {
                matrix.querySelectorAll('.perm-check').forEach((el) => { el.checked = false; });
                matrix.querySelectorAll('[data-perm-row]').forEach((row) => syncRow(row.getAttribute('data-perm-row')));
            });
        })();
    </script>
@endif
