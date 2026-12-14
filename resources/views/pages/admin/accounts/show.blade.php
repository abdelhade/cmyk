@extends('layouts.app')

@section('title', 'حساب — ' . $account->name)

@section('content')
    <div class="page-head">
        <div>
            <h1>
                {{ $account->name }}
                <small style="font-size: 13px; color: var(--cyan);">({{ $account->code }})</small>
            </h1>
            <p>
                {{ $typeLabel() }} ·
                التصنيف: {{ $account->categoryLabel() }} ·
                الرصيد الحالي:
                <strong style="color: {{ $balance >= 0 ? 'var(--emerald)' : 'var(--rose)' }}">
                    {{ number_format($balance, 2) }} ج.م
                </strong>
                @if (! $account->is_active)
                    · <span class="badge b-r">موقوف</span>
                @endif
            </p>
        </div>
        <div class="page-head-actions">
            @if ($isPartyAccount() && $partyRoute())
                <a href="{{ route($partyRoute()) }}" class="btn">
                    {{ $type === 'customer' ? 'إدارة العملاء' : 'إدارة الموردين' }}
                </a>
            @endif

            {{-- زر عرض بيانات الحساب (موديل بسيط) --}}
            <button type="button" class="btn" id="btnViewInfo" title="عرض بيانات الحساب">
                عرض
            </button>

            {{-- زر كشف حساب (موديل الحركات) --}}
            <button type="button" class="btn" id="btnViewLedger" title="كشف الحركات المحاسبية">
                كشف حساب
            </button>

            {{-- زر مشاركة رابط كشف الحساب --}}
            <button type="button" class="btn" id="btnShareStatement" title="نسخ رابط كشف الحساب قابل للمشاركة">
                <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true" style="flex-shrink:0;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                </svg>
                مشاركة
            </button>

            @if (auth()->user()->hasPermission('accounts.create'))
                <button type="button" class="btn btn-primary" id="btnEditAccount">تعديل</button>
            @endif

            <a href="{{ route('admin.accounts.index', ['type' => $type]) }}" class="btn">رجوع</a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    {{-- ── إشعار نسخ الرابط ── --}}
    <div id="shareToast" style="
        display:none;position:fixed;bottom:24px;left:50%;transform:translateX(-50%);
        background:#0f172a;color:#fff;padding:10px 20px;border-radius:10px;
        font-size:13px;font-weight:700;z-index:400;box-shadow:0 8px 24px rgba(0,0,0,.2);
    ">✓ تم نسخ رابط الكشف</div>


    {{-- ════════════════════════════════════════════
         موديل ١ — عرض بيانات الحساب (بطاقة سريعة)
         ════════════════════════════════════════════ --}}
    <div class="cmyk-modal" id="infoModal" hidden>
        <div class="cmyk-modal-backdrop" id="infoModalBackdrop"></div>
        <div class="cmyk-modal-panel" style="width:min(460px,100%);">
            <div class="cmyk-modal-head">
                <h2>بيانات الحساب</h2>
                <button type="button" class="btn" id="btnCloseInfo" style="padding:5px 10px;font-size:15px;">✕</button>
            </div>

            {{-- شريط الرصيد --}}
            <div style="
                background: {{ $balance >= 0 ? 'var(--emerald-soft,#d1fae5)' : 'var(--rose-soft,#ffe4e6)' }};
                border-radius: 10px;
                padding: 14px 18px;
                margin-bottom: 18px;
                display: flex;
                align-items: center;
                justify-content: space-between;
            ">
                <div>
                    <p style="margin:0;font-size:11px;font-weight:700;color:{{ $balance >= 0 ? 'var(--emerald)' : 'var(--rose)' }};opacity:.75;">الرصيد الحالي</p>
                    <p style="margin:4px 0 0;font-size:22px;font-weight:800;color:{{ $balance >= 0 ? 'var(--emerald)' : 'var(--rose)' }};">
                        {{ number_format($balance, 2) }} ج.م
                    </p>
                </div>
                <div style="text-align:left;">
                    @if ($account->is_active)
                        <span class="badge b-g">نشط</span>
                    @else
                        <span class="badge b-r">موقوف</span>
                    @endif
                </div>
            </div>

            {{-- تفاصيل --}}
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px 20px;">
                <div>
                    <p style="margin:0;font-size:11px;color:var(--muted);font-weight:700;">الكود</p>
                    <p style="margin:5px 0 0;font-weight:800;font-size:15px;"><code>{{ $account->code }}</code></p>
                </div>
                <div>
                    <p style="margin:0;font-size:11px;color:var(--muted);font-weight:700;">الاسم</p>
                    <p style="margin:5px 0 0;font-weight:700;">{{ $account->name }}</p>
                </div>
                <div>
                    <p style="margin:0;font-size:11px;color:var(--muted);font-weight:700;">التصنيف</p>
                    <p style="margin:5px 0 0;"><span class="badge b-c">{{ $account->categoryLabel() }}</span></p>
                </div>
                <div>
                    <p style="margin:0;font-size:11px;color:var(--muted);font-weight:700;">النوع المحاسبي</p>
                    <p style="margin:5px 0 0;">{{ $account->typeLabel() }}</p>
                </div>
                @if ($account->parent)
                    <div style="grid-column:1/-1;">
                        <p style="margin:0;font-size:11px;color:var(--muted);font-weight:700;">الحساب الرئيسي</p>
                        <p style="margin:5px 0 0;font-size:13px;"><code>{{ $account->parent->code }}</code> — {{ $account->parent->name }}</p>
                    </div>
                @endif
                <div>
                    <p style="margin:0;font-size:11px;color:var(--muted);font-weight:700;">عدد الحركات</p>
                    <p style="margin:5px 0 0;font-weight:700;">{{ $ledgerRows->count() }}</p>
                </div>
                <div>
                    <p style="margin:0;font-size:11px;color:var(--muted);font-weight:700;">حساب نظام</p>
                    <p style="margin:5px 0 0;">{{ $account->is_system ? 'نعم' : 'لا' }}</p>
                </div>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:20px;padding-top:14px;border-top:1px solid var(--border);">
                @if (auth()->user()->hasPermission('accounts.create'))
                    <button type="button" class="btn btn-primary" id="btnInfoToEdit">تعديل</button>
                @endif
                <button type="button" class="btn" id="btnCloseInfo2">إغلاق</button>
            </div>
        </div>
    </div>


    {{-- ════════════════════════════════════════════
         موديل ٢ — كشف حساب (جدول الحركات)
         ════════════════════════════════════════════ --}}
    <div class="cmyk-modal" id="ledgerModal" hidden>
        <div class="cmyk-modal-backdrop" id="ledgerModalBackdrop"></div>
        <div class="cmyk-modal-panel" style="width:min(900px,100%);max-height:min(88vh,760px);">
            <div class="cmyk-modal-head">
                <div>
                    <h2 style="margin:0;">كشف حساب — {{ $account->name }}</h2>
                    <p style="margin:4px 0 0;font-size:12px;color:var(--muted);">
                        <code>{{ $account->code }}</code> ·
                        الرصيد:
                        <strong style="color:{{ $balance >= 0 ? 'var(--emerald)' : 'var(--rose)' }}">
                            {{ number_format($balance, 2) }} ج.م
                        </strong>
                        · {{ $ledgerRows->count() }} حركة
                    </p>
                </div>
                <button type="button" class="btn" id="btnCloseLedger" style="padding:5px 10px;font-size:15px;flex-shrink:0;">✕</button>
            </div>

            <div class="table-wrap">
                <table class="data-table" style="font-size:13px;">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>التاريخ</th>
                            <th>رقم القيد</th>
                            <th>البيان</th>
                            <th>مرجع</th>
                            <th>مدين</th>
                            <th>دائن</th>
                            <th>الرصيد</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($ledgerRows as $i => $row)
                            @php
                                $line  = $row['line'];
                                $entry = $row['entry'];
                                $run   = $row['running'];
                            @endphp
                            <tr>
                                <td style="color:var(--muted);font-size:11px;">{{ $i + 1 }}</td>
                                <td style="white-space:nowrap;">{{ $entry?->entry_date }}</td>
                                <td><code style="font-size:11px;">{{ $entry?->entry_number }}</code></td>
                                <td>{{ $entry?->description }}</td>
                                <td style="color:var(--muted);font-size:12px;">{{ $entry?->reference ?? '—' }}</td>
                                <td style="color:{{ $line->debit > 0 ? 'var(--rose)' : 'var(--muted)' }};font-weight:{{ $line->debit > 0 ? '700' : '400' }};">
                                    {{ $line->debit > 0 ? number_format($line->debit, 2) . ' ج.م' : '—' }}
                                </td>
                                <td style="color:{{ $line->credit > 0 ? 'var(--emerald)' : 'var(--muted)' }};font-weight:{{ $line->credit > 0 ? '700' : '400' }};">
                                    {{ $line->credit > 0 ? number_format($line->credit, 2) . ' ج.م' : '—' }}
                                </td>
                                <td>
                                    <strong style="color:{{ $run >= 0 ? 'inherit' : 'var(--rose)' }}">
                                        {{ number_format($run, 2) }} ج.م
                                    </strong>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align:center;padding:32px;color:var(--muted);">
                                    لا توجد حركات مسجلة بعد.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($ledgerRows->count() > 0)
                        <tfoot>
                            <tr style="background:var(--subtle);">
                                <td colspan="5" style="font-weight:700;">الرصيد الختامي</td>
                                <td colspan="3">
                                    <strong style="font-size:14px;color:{{ $balance >= 0 ? 'var(--emerald)' : 'var(--rose)' }}">
                                        {{ number_format($balance, 2) }} ج.م
                                    </strong>
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px;padding-top:12px;border-top:1px solid var(--border);">
                <button type="button" class="btn" id="btnShareFromLedger">
                    <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                    </svg>
                    مشاركة
                </button>
                <button type="button" class="btn" id="btnCloseLedger2">إغلاق</button>
            </div>
        </div>
    </div>


    {{-- ════════════════════════════════════════════
         موديل ٣ — تعديل البيانات
         ════════════════════════════════════════════ --}}
    @if (auth()->user()->hasPermission('accounts.create'))
        <div class="cmyk-modal" id="editModal" hidden>
            <div class="cmyk-modal-backdrop" id="editModalBackdrop"></div>
            <div class="cmyk-modal-panel" style="width:min(560px,100%);">
                <div class="cmyk-modal-head">
                    <h2>تعديل الحساب</h2>
                    <button type="button" class="btn" id="btnCloseEdit" style="padding:5px 10px;font-size:15px;">✕</button>
                </div>

                {{-- بيانات للقراءة --}}
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px 18px;margin-bottom:18px;padding:12px 14px;background:var(--subtle);border-radius:9px;border:1px solid var(--border);">
                    <div>
                        <p style="margin:0;font-size:11px;color:var(--muted);font-weight:700;">الكود</p>
                        <p style="margin:4px 0 0;font-weight:800;"><code>{{ $account->code }}</code></p>
                    </div>
                    <div>
                        <p style="margin:0;font-size:11px;color:var(--muted);font-weight:700;">التصنيف</p>
                        <p style="margin:4px 0 0;"><span class="badge b-c">{{ $account->categoryLabel() }}</span></p>
                    </div>
                    <div>
                        <p style="margin:0;font-size:11px;color:var(--muted);font-weight:700;">الرصيد</p>
                        <p style="margin:4px 0 0;font-weight:800;color:{{ $balance >= 0 ? 'var(--emerald)' : 'var(--rose)' }}">
                            {{ number_format($balance, 2) }} ج.م
                        </p>
                    </div>
                    <div>
                        <p style="margin:0;font-size:11px;color:var(--muted);font-weight:700;">الحالة</p>
                        <p style="margin:4px 0 0;">
                            @if ($account->is_active)
                                <span class="badge b-g">نشط</span>
                            @else
                                <span class="badge b-r">موقوف</span>
                            @endif
                        </p>
                    </div>
                </div>

                @if ($account->is_system)
                    <div class="alert alert-warn" style="margin-bottom:14px;">⚠️ حساب نظام رئيسي — يمكن تعديل الاسم فقط.</div>
                @endif

                <form method="POST" action="{{ route('admin.accounts.update', $account) }}">
                    @csrf
                    @method('PUT')
                    <div class="field">
                        <label for="modal_name">اسم الحساب *</label>
                        <input
                            type="text"
                            id="modal_name"
                            name="name"
                            class="input @error('name') is-invalid @enderror"
                            value="{{ old('name', $account->name) }}"
                            required
                            autofocus
                        >
                        @error('name')
                            <p style="color:var(--rose);font-size:12px;margin:4px 0 0;">{{ $message }}</p>
                        @enderror
                    </div>

                    @if (! $account->is_system)
                        <div class="field" style="margin-top:10px;">
                            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                                <input
                                    type="checkbox"
                                    name="is_active"
                                    value="1"
                                    @checked(old('is_active', $account->is_active))
                                    style="width:17px;height:17px;accent-color:var(--cyan);"
                                >
                                <span>الحساب نشط</span>
                            </label>
                        </div>
                    @endif

                    <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:18px;padding-top:14px;border-top:1px solid var(--border);">
                        <button type="button" class="btn" id="btnCancelEdit">إلغاء</button>
                        <button type="submit" class="btn-main">حفظ التغييرات</button>
                    </div>
                </form>
            </div>
        </div>
    @endif


    <script>
    (function () {
        const SHARE_URL = '{{ route('admin.accounts.statement.link', $account) }}';
        const CSRF      = document.querySelector('meta[name="csrf-token"]')?.content;

        // ── helpers ──
        function openModal(el)  { if (!el) return; el.hidden = false; document.body.style.overflow = 'hidden'; }
        function closeModal(el) { if (!el) return; el.hidden = true;  document.body.style.overflow = ''; }

        function showToast(msg) {
            const t = document.getElementById('shareToast');
            if (!t) return;
            t.textContent = msg;
            t.style.display = 'block';
            setTimeout(() => { t.style.display = 'none'; }, 2800);
        }

        async function doShare(btn) {
            const orig = btn.innerHTML;
            btn.disabled = true;
            btn.textContent = '…';
            try {
                const r = await fetch(SHARE_URL, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                });
                const d = await r.json();
                if (d.url) {
                    await navigator.clipboard.writeText(d.url);
                    showToast('✓ تم نسخ رابط الكشف');
                    window.open(d.url, '_blank');
                }
            } catch {
                showToast('⚠ تعذّر إنشاء الرابط');
            } finally {
                btn.disabled = false;
                btn.innerHTML = orig;
            }
        }

        // ── موديل ١: بيانات (عرض) ──
        const infoModal = document.getElementById('infoModal');
        document.getElementById('btnViewInfo')?.addEventListener('click',    () => openModal(infoModal));
        document.getElementById('btnCloseInfo')?.addEventListener('click',   () => closeModal(infoModal));
        document.getElementById('btnCloseInfo2')?.addEventListener('click',  () => closeModal(infoModal));
        document.getElementById('infoModalBackdrop')?.addEventListener('click', () => closeModal(infoModal));

        document.getElementById('btnInfoToEdit')?.addEventListener('click', () => {
            closeModal(infoModal);
            setTimeout(() => openModal(editModal), 70);
        });

        // ── موديل ٢: كشف حساب ──
        const ledgerModal = document.getElementById('ledgerModal');
        document.getElementById('btnViewLedger')?.addEventListener('click',    () => openModal(ledgerModal));
        document.getElementById('btnCloseLedger')?.addEventListener('click',   () => closeModal(ledgerModal));
        document.getElementById('btnCloseLedger2')?.addEventListener('click',  () => closeModal(ledgerModal));
        document.getElementById('ledgerModalBackdrop')?.addEventListener('click', () => closeModal(ledgerModal));
        document.getElementById('btnShareFromLedger')?.addEventListener('click', function () { doShare(this); });

        // ── موديل ٣: تعديل ──
        const editModal = document.getElementById('editModal');
        document.getElementById('btnEditAccount')?.addEventListener('click',  () => openModal(editModal));
        document.getElementById('btnCloseEdit')?.addEventListener('click',    () => closeModal(editModal));
        document.getElementById('btnCancelEdit')?.addEventListener('click',   () => closeModal(editModal));
        document.getElementById('editModalBackdrop')?.addEventListener('click', () => closeModal(editModal));

        // ── زر مشاركة رئيسي ──
        document.getElementById('btnShareStatement')?.addEventListener('click', function () { doShare(this); });

        // ── Escape ──
        document.addEventListener('keydown', e => {
            if (e.key !== 'Escape') return;
            if (editModal   && !editModal.hidden)   closeModal(editModal);
            else if (ledgerModal && !ledgerModal.hidden) closeModal(ledgerModal);
            else if (infoModal   && !infoModal.hidden)   closeModal(infoModal);
        });

        // فتح موديل التعديل تلقائياً عند خطأ validation
        @if ($errors->any())
            openModal(editModal);
        @endif
    })();
    </script>
@endsection
