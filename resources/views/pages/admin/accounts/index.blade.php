@extends('layouts.app')

@section('title', 'الحسابات')

@section('content')
    <div class="page-head">
        <div>
            <h1>الحسابات</h1>
            <p>{{ $accountTypes[$type] ?? 'كل الحسابات' }}</p>
        </div>
        <div class="page-head-actions">
            @if ($type === 'customer')
                <a href="{{ route('admin.customers.index') }}" class="btn">إدارة العملاء</a>
                @if (auth()->user()->hasPermission('customer_categories.view'))
                    <a href="{{ route('admin.customer-categories.index') }}" class="btn">فئات العملاء</a>
                @endif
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
        <h3 style="margin:0 0 var(--space-3);">القائمة ({{ $accounts->total() }})</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="{{ $isSorted('code') ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('code') }}">الكود <span class="sort-ind">{{ $sortIndicator('code') }}</span></a>
                        </th>
                        <th class="{{ $isSorted('name') ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('name') }}">اسم الحساب <span class="sort-ind">{{ $sortIndicator('name') }}</span></a>
                        </th>
                        <th>التصنيف</th>
                        <th>الرصيد</th>
                        <th style="width: 165px;">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($accounts as $acc)
                        @php $accBalance = $accountBalance($acc); @endphp
                        <tr>
                            <td data-label="الكود"><code>{{ $acc->code }}</code></td>
                            <td data-label="اسم الحساب">{{ $acc->name }}</td>
                            <td data-label="التصنيف"><span class="badge b-c">{{ $acc->categoryLabel() }}</span></td>
                            <td data-label="الرصيد">
                                <strong style="color: {{ $accBalance >= 0 ? 'inherit' : 'var(--rose)' }}">
                                    {{ number_format($accBalance, 2) }} ج.م
                                </strong>
                            </td>
                            <td data-label="إجراءات">
                                <div style="display:flex;gap:6px;justify-content:flex-end;">
                                    <button
                                        type="button"
                                        class="btn btn-sm"
                                        data-action="view"
                                        data-id="{{ $acc->id }}"
                                        data-code="{{ $acc->code }}"
                                        data-name="{{ $acc->name }}"
                                        data-category="{{ $acc->categoryLabel() }}"
                                        data-type="{{ $acc->typeLabel() }}"
                                        data-parent="{{ $acc->parent ? $acc->parent->code . ' — ' . $acc->parent->name : '' }}"
                                        data-balance="{{ number_format($accBalance, 2) }}"
                                        data-balance-raw="{{ $accBalance }}"
                                        data-active="{{ $acc->is_active ? '1' : '0' }}"
                                        data-system="{{ $acc->is_system ? '1' : '0' }}"
                                        data-show-url="{{ route('admin.accounts.show', $acc) }}"
                                        data-share-url="{{ route('admin.accounts.statement.link', $acc) }}"
                                    >عرض</button>
                                    <button
                                        type="button"
                                        class="btn btn-sm"
                                        data-action="share"
                                        data-share-url="{{ route('admin.accounts.statement.link', $acc) }}"
                                        title="مشاركة كشف الحساب"
                                    >
                                        <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                                        </svg>
                                    </button>
                                    @if (auth()->user()->hasPermission('accounts.create'))
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-primary"
                                            data-action="edit"
                                            data-id="{{ $acc->id }}"
                                            data-code="{{ $acc->code }}"
                                            data-name="{{ $acc->name }}"
                                            data-category="{{ $acc->categoryLabel() }}"
                                            data-balance="{{ number_format($accBalance, 2) }}"
                                            data-balance-raw="{{ $accBalance }}"
                                            data-active="{{ $acc->is_active ? '1' : '0' }}"
                                            data-system="{{ $acc->is_system ? '1' : '0' }}"
                                            data-update-url="{{ route('admin.accounts.update', $acc) }}"
                                        >تعديل</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align:center;padding:28px;color:var(--muted);">لا توجد حسابات مطابقة.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:var(--space-3);">{{ $accounts->links() }}</div>
    </div>


    {{-- ══════════════════════════════════════════
         موديل العرض — بيانات الحساب
         ══════════════════════════════════════════ --}}
    <div class="cmyk-modal" id="viewModal" hidden>
        <div class="cmyk-modal-backdrop" id="viewBackdrop"></div>
        <div class="cmyk-modal-panel" style="width:min(480px,100%);">
            <div class="cmyk-modal-head">
                <h2>بيانات الحساب</h2>
                <button type="button" class="btn" id="btnCloseView" style="padding:5px 10px;font-size:15px;">✕</button>
            </div>

            {{-- شريط الرصيد --}}
            <div id="viewBalanceBar" style="border-radius:10px;padding:14px 18px;margin-bottom:18px;display:flex;align-items:center;justify-content:space-between;">
                <div>
                    <p style="margin:0;font-size:11px;font-weight:700;opacity:.7;" id="viewBalanceLabel">الرصيد الحالي</p>
                    <p style="margin:4px 0 0;font-size:22px;font-weight:800;" id="viewBalance">—</p>
                </div>
                <div id="viewStatusBadge"></div>
            </div>

            {{-- تفاصيل --}}
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px 20px;">
                <div>
                    <p style="margin:0;font-size:11px;color:var(--muted);font-weight:700;">الكود</p>
                    <p style="margin:5px 0 0;font-weight:800;font-size:15px;" id="viewCode">—</p>
                </div>
                <div>
                    <p style="margin:0;font-size:11px;color:var(--muted);font-weight:700;">الاسم</p>
                    <p style="margin:5px 0 0;font-weight:700;" id="viewName">—</p>
                </div>
                <div>
                    <p style="margin:0;font-size:11px;color:var(--muted);font-weight:700;">التصنيف</p>
                    <p style="margin:5px 0 0;" id="viewCategory">—</p>
                </div>
                <div>
                    <p style="margin:0;font-size:11px;color:var(--muted);font-weight:700;">النوع المحاسبي</p>
                    <p style="margin:5px 0 0;" id="viewType">—</p>
                </div>
                <div id="viewParentWrap" style="grid-column:1/-1;display:none;">
                    <p style="margin:0;font-size:11px;color:var(--muted);font-weight:700;">الحساب الرئيسي</p>
                    <p style="margin:5px 0 0;font-size:13px;" id="viewParent">—</p>
                </div>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:20px;padding-top:14px;border-top:1px solid var(--border);">
                <a id="viewShowLink" href="#" class="btn">فتح الصفحة الكاملة</a>
                <button type="button" id="btnViewShare" class="btn">
                    <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                    مشاركة كشف
                </button>
                @if (auth()->user()->hasPermission('accounts.create'))
                    <button type="button" class="btn btn-primary" id="btnViewToEdit">تعديل</button>
                @endif
            </div>
        </div>
    </div>


    {{-- ══════════════════════════════════════════
         موديل التعديل
         ══════════════════════════════════════════ --}}
    @if (auth()->user()->hasPermission('accounts.create'))
        <div class="cmyk-modal" id="editModal" hidden>
            <div class="cmyk-modal-backdrop" id="editBackdrop"></div>
            <div class="cmyk-modal-panel" style="width:min(520px,100%);">
                <div class="cmyk-modal-head">
                    <h2>تعديل الحساب</h2>
                    <button type="button" class="btn" id="btnCloseEdit" style="padding:5px 10px;font-size:15px;">✕</button>
                </div>

                {{-- بيانات للقراءة --}}
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px 18px;margin-bottom:18px;padding:12px 14px;background:var(--subtle);border-radius:9px;border:1px solid var(--border);">
                    <div>
                        <p style="margin:0;font-size:11px;color:var(--muted);font-weight:700;">الكود</p>
                        <p style="margin:4px 0 0;font-weight:800;" id="editCode">—</p>
                    </div>
                    <div>
                        <p style="margin:0;font-size:11px;color:var(--muted);font-weight:700;">التصنيف</p>
                        <p style="margin:4px 0 0;" id="editCategory">—</p>
                    </div>
                    <div>
                        <p style="margin:0;font-size:11px;color:var(--muted);font-weight:700;">الرصيد</p>
                        <p style="margin:4px 0 0;font-weight:800;" id="editBalance">—</p>
                    </div>
                    <div>
                        <p style="margin:0;font-size:11px;color:var(--muted);font-weight:700;">الحالة</p>
                        <p style="margin:4px 0 0;" id="editStatus">—</p>
                    </div>
                </div>

                <div id="editSystemWarn" hidden>
                    <div class="alert alert-warn" style="margin-bottom:14px;">⚠️ حساب نظام رئيسي — يمكن تعديل الاسم فقط.</div>
                </div>

                <form id="editForm" method="POST" action="#">
                    @csrf
                    @method('PUT')
                    <div class="field">
                        <label for="editName">اسم الحساب *</label>
                        <input type="text" id="editName" name="name" class="input" required>
                    </div>
                    <div class="field" id="editActiveWrap" style="margin-top:10px;">
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                            <input type="checkbox" id="editActive" name="is_active" value="1"
                                   style="width:17px;height:17px;accent-color:var(--cyan);">
                            <span>الحساب نشط</span>
                        </label>
                    </div>
                    <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:18px;padding-top:14px;border-top:1px solid var(--border);">
                        <button type="button" class="btn" id="btnCancelEdit">إلغاء</button>
                        <button type="submit" class="btn-main">حفظ التغييرات</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Toast --}}
    <div id="shareToast" style="
        display:none;position:fixed;bottom:24px;left:50%;transform:translateX(-50%);
        background:#0f172a;color:#fff;padding:10px 20px;border-radius:10px;
        font-size:13px;font-weight:700;z-index:500;box-shadow:0 8px 24px rgba(0,0,0,.2);
        white-space:nowrap;
    "></div>


    <script>
    (function () {
        const CSRF = document.querySelector('meta[name="csrf-token"]')?.content;

        // ── helpers ──────────────────────────────────
        function open(el)  { if (!el) return; el.hidden = false; document.body.style.overflow = 'hidden'; }
        function close(el) { if (!el) return; el.hidden = true;  document.body.style.overflow = ''; }

        function toast(msg, ms = 2800) {
            const t = document.getElementById('shareToast');
            t.textContent = msg; t.style.display = 'block';
            setTimeout(() => t.style.display = 'none', ms);
        }

        async function share(shareUrl, btn) {
            const orig = btn.innerHTML;
            btn.disabled = true; btn.textContent = '…';
            try {
                const r = await fetch(shareUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                });
                const d = await r.json();
                if (d.url) {
                    await navigator.clipboard.writeText(d.url);
                    window.open(d.url, '_blank');
                    toast('✓ تم نسخ رابط الكشف');
                }
            } catch { toast('⚠ تعذّر إنشاء الرابط'); }
            finally { btn.disabled = false; btn.innerHTML = orig; }
        }

        // ── الموديلَان ──────────────────────────────
        const viewModal = document.getElementById('viewModal');
        const editModal = document.getElementById('editModal');

        // إغلاق
        document.getElementById('btnCloseView')?.addEventListener('click',  () => close(viewModal));
        document.getElementById('viewBackdrop')?.addEventListener('click',  () => close(viewModal));
        document.getElementById('btnCloseEdit')?.addEventListener('click',  () => close(editModal));
        document.getElementById('editBackdrop')?.addEventListener('click',  () => close(editModal));
        document.getElementById('btnCancelEdit')?.addEventListener('click', () => close(editModal));

        // "تعديل" من داخل موديل العرض
        document.getElementById('btnViewToEdit')?.addEventListener('click', () => {
            close(viewModal);
            setTimeout(() => openEditWith(currentData), 70);
        });

        document.addEventListener('keydown', e => {
            if (e.key !== 'Escape') return;
            if (editModal && !editModal.hidden) close(editModal);
            else if (viewModal && !viewModal.hidden) close(viewModal);
        });

        // ── بيانات الصف الحالي ──────────────────────
        let currentData = {};

        function fillView(d) {
            const pos = d.balanceRaw >= 0;
            const color = pos ? 'var(--emerald)' : 'var(--rose)';
            const bg    = pos ? '#d1fae5' : '#ffe4e6';

            document.getElementById('viewBalanceBar').style.background = bg;
            document.getElementById('viewBalance').textContent = d.balance + ' ج.م';
            document.getElementById('viewBalance').style.color = color;
            document.getElementById('viewBalanceLabel').style.color = color;
            document.getElementById('viewStatusBadge').innerHTML = d.active === '1'
                ? '<span class="badge b-g">نشط</span>'
                : '<span class="badge b-r">موقوف</span>';

            document.getElementById('viewCode').innerHTML  = '<code>' + d.code + '</code>';
            document.getElementById('viewName').textContent = d.name;
            document.getElementById('viewCategory').innerHTML = '<span class="badge b-c">' + d.category + '</span>';
            document.getElementById('viewType').textContent = d.type;

            const pw = document.getElementById('viewParentWrap');
            if (d.parent) {
                pw.style.display = 'block';
                document.getElementById('viewParent').textContent = d.parent;
            } else {
                pw.style.display = 'none';
            }

            document.getElementById('viewShowLink').href = d.showUrl;
            document.getElementById('btnViewShare').onclick = function () { share(d.shareUrl, this); };
        }

        function openEditWith(d) {
            if (!editModal) return;
            const pos = d.balanceRaw >= 0;
            const color = pos ? 'var(--emerald)' : 'var(--rose)';

            document.getElementById('editCode').innerHTML   = '<code>' + d.code + '</code>';
            document.getElementById('editCategory').innerHTML = '<span class="badge b-c">' + d.category + '</span>';
            document.getElementById('editBalance').textContent = d.balance + ' ج.م';
            document.getElementById('editBalance').style.color = color;
            document.getElementById('editStatus').innerHTML = d.active === '1'
                ? '<span class="badge b-g">نشط</span>'
                : '<span class="badge b-r">موقوف</span>';

            const warn = document.getElementById('editSystemWarn');
            if (warn) warn.hidden = d.system !== '1';

            const activeWrap = document.getElementById('editActiveWrap');
            if (activeWrap) activeWrap.style.display = d.system === '1' ? 'none' : 'block';

            document.getElementById('editName').value = d.name;
            document.getElementById('editActive').checked = d.active === '1';
            document.getElementById('editForm').action = d.updateUrl;

            open(editModal);
            document.getElementById('editName').focus();
        }

        // ── ربط أزرار الجدول ──────────────────────────
        document.querySelectorAll('[data-action="share"]').forEach(btn => {
            btn.addEventListener('click', () => share(btn.dataset.shareUrl, btn));
        });

        document.querySelectorAll('[data-action="view"]').forEach(btn => {
            btn.addEventListener('click', () => {
                currentData = {
                    id:        btn.dataset.id,
                    code:      btn.dataset.code,
                    name:      btn.dataset.name,
                    category:  btn.dataset.category,
                    type:      btn.dataset.type,
                    parent:    btn.dataset.parent,
                    balance:   btn.dataset.balance,
                    balanceRaw: parseFloat(btn.dataset.balanceRaw),
                    active:    btn.dataset.active,
                    system:    btn.dataset.system,
                    showUrl:   btn.dataset.showUrl,
                    shareUrl:  btn.dataset.shareUrl,
                    updateUrl: btn.dataset.updateUrl || '',
                };
                fillView(currentData);
                open(viewModal);
            });
        });

        document.querySelectorAll('[data-action="edit"]').forEach(btn => {
            btn.addEventListener('click', () => {
                currentData = {
                    id:        btn.dataset.id,
                    code:      btn.dataset.code,
                    name:      btn.dataset.name,
                    category:  btn.dataset.category,
                    balance:   btn.dataset.balance,
                    balanceRaw: parseFloat(btn.dataset.balanceRaw),
                    active:    btn.dataset.active,
                    system:    btn.dataset.system,
                    updateUrl: btn.dataset.updateUrl,
                };
                openEditWith(currentData);
            });
        });

        // ── redirect بعد حفظ التعديل ───────────────
        document.getElementById('editForm')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            const form = this;
            const data = new FormData(form);

            const r = await fetch(form.action, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: data,
            });

            if (r.ok || r.status === 302) {
                close(editModal);
                toast('✓ تم الحفظ — سيتم تحديث الصفحة');
                setTimeout(() => location.reload(), 900);
            } else {
                const err = await r.json().catch(() => ({}));
                const msg = err?.message || Object.values(err?.errors || {})[0]?.[0] || 'حدث خطأ أثناء الحفظ.';
                toast('⚠ ' + msg, 4000);
            }
        });
    })();
    </script>
@endsection
