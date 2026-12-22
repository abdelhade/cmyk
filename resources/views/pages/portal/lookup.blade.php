@extends('layouts.app')

@section('title', 'متابعة الطلب وإضافة طلب')

@section('content')
    <div class="portal-lookup-wrap">
        <div class="portal-lookup-box {{ $activeTab === 'new' ? 'is-wide' : '' }}" id="portalBox">
            <div class="portal-lookup-brand">
                <span class="portal-cmyk-bar"></span>
                <h1>متابعة الطلب</h1>
                <p>تابع حالة طلبك برقم الأمر والهاتف أو أرسل طلب طباعة جديد مباشرة برقم هاتفك</p>
            </div>

            <div class="portal-tabs" role="tablist" aria-label="خيارات بوابة العميل">
                <button
                    type="button"
                    role="tab"
                    class="portal-tab {{ $activeTab === 'track' ? 'is-active' : '' }}"
                    aria-selected="{{ $activeTab === 'track' ? 'true' : 'false' }}"
                    data-portal-tab="track"
                >
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <span>متابعة طلب</span>
                </button>
                <button
                    type="button"
                    role="tab"
                    class="portal-tab {{ $activeTab === 'new' ? 'is-active' : '' }}"
                    aria-selected="{{ $activeTab === 'new' ? 'true' : 'false' }}"
                    data-portal-tab="new"
                >
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    <span>إضافة طلب جديد</span>
                </button>
            </div>

            @if ($errors->any())
                <div class="alert alert-error" style="margin-bottom:var(--space-3);">
                    {{ $errors->first() }}
                </div>
            @endif

            {{-- تبويب متابعة الطلب --}}
            <div id="portalPanelTrack" class="portal-panel" @if ($activeTab !== 'track') hidden @endif>
                <form method="POST" action="{{ route('portal.track') }}" class="portal-lookup-form">
                    @csrf
                    <input type="hidden" name="form_mode" value="track">
                    <div class="field">
                        <label for="track_order_number">رقم الطلب *</label>
                        <input type="text" id="track_order_number" name="order_number" class="input"
                               value="{{ old('form_mode', 'track') === 'track' ? old('order_number') : request('order_number', '') }}" required autofocus
                               placeholder="ORD-2084" autocomplete="off">
                    </div>
                    <div class="field">
                        <label for="track_phone">رقم الهاتف *</label>
                        <input type="tel" id="track_phone" name="phone" class="input"
                               value="{{ old('form_mode', 'track') === 'track' ? old('phone') : '' }}" required
                               placeholder="01012345678" autocomplete="tel" dir="ltr" style="text-align:right;">
                    </div>
                    <button type="submit" class="btn-main" style="width:100%;margin-top:var(--space-2);justify-content:center;">
                        عرض حالة الطلب
                    </button>
                </form>
            </div>

            {{-- تبويب إضافة طلب جديد برقم الهاتف --}}
            <div id="portalPanelNew" class="portal-panel" @if ($activeTab !== 'new') hidden @endif>
                <form method="POST" action="{{ route('portal.orders.store') }}" enctype="multipart/form-data" class="portal-create-form">
                    @csrf
                    <input type="hidden" name="form_mode" value="create">

                    <div class="portal-section-title">بيانات العميل</div>
                    @if ($prefillName !== '' || $prefillPhone !== '')
                        <div class="alert alert-success" style="margin-bottom:10px; font-size:12.5px;">
                            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                            تم تعبئة بياناتك تلقائياً — يمكنك تعديلها إذا أردت إرسال الطلب بحساب آخر.
                        </div>
                    @endif
                    <div class="grid-2">
                        <div class="field">
                            <label for="new_phone">رقم الهاتف *</label>
                            <input type="tel" id="new_phone" name="phone" class="input"
                                   value="{{ old('form_mode') === 'create' ? old('phone') : $prefillPhone }}"
                                   required placeholder="01012345678" autocomplete="tel" dir="ltr" style="text-align:right;">
                        </div>
                        <div class="field">
                            <label for="new_customer_name">الاسم / اسم الشركة *</label>
                            <input type="text" id="new_customer_name" name="customer_name" class="input"
                                   value="{{ old('form_mode') === 'create' ? old('customer_name') : $prefillName }}"
                                   required placeholder="مثال: شركة النور للتجارة">
                        </div>
                        <div class="field" style="grid-column: 1 / -1;">
                            <label for="new_delivery_address">عنوان التسليم أو التركيب (اختياري)</label>
                            <input type="text" id="new_delivery_address" name="delivery_address" class="input"
                                   value="{{ old('form_mode') === 'create' ? old('delivery_address') : '' }}"
                                   placeholder="العنوان بالتفصيل في حالة التوصيل أو التركيب">
                        </div>
                    </div>

                    <div class="portal-section-title">تفاصيل الطلب</div>
                    <div class="grid-2">
                        <div class="field">
                            <label for="portalItemSelect">الصنف من الكتالوج (اختياري)</label>
                            <select name="item_id" id="portalItemSelect" class="input" data-placeholder="اختر صنفاً أو اتركه لمواصفات خاصة">
                                <option value="">— طلب بمواصفات خاصة —</option>
                                @foreach ($items as $item)
                                    <option
                                        value="{{ $item->id }}"
                                        data-activity="{{ $item->activity_type }}"
                                        data-mode="{{ $item->pricing_mode }}"
                                        data-price="{{ $item->base_price }}"
                                        data-tiers='@json($item->tiers_json ?? [])'
                                        data-defaults='@json($item->default_attributes_json ?? [])'
                                        @selected(old('form_mode') === 'create' && (string) old('item_id') === (string) $item->id)
                                    >
                                        {{ $item->name }} ({{ $item->activityLabel() }} — {{ $item->pricingModeLabel() }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label for="portalActivitySelect">نوع النشاط *</label>
                            <select name="activity_type" id="portalActivitySelect" class="input" required>
                                @foreach ($activities as $slug => $label)
                                    <option
                                        value="{{ $slug }}"
                                        @selected((old('form_mode') === 'create' ? old('activity_type') : 'offset') === $slug)
                                    >
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label for="new_title">عنوان / وصف الطلب *</label>
                            <input type="text" id="new_title" name="title" class="input"
                                   value="{{ old('form_mode') === 'create' ? old('title') : '' }}"
                                   required placeholder="مثال: فلاير A4 افتتاح الفرع الجديد">
                        </div>

                        <div class="field">
                            <label for="portalQtyInput">الكمية *</label>
                            <input type="number" id="portalQtyInput" name="quantity" class="input" min="1"
                                   value="{{ old('form_mode') === 'create' ? old('quantity', 1000) : 1000 }}" required>
                        </div>
                    </div>

                    <div id="portalSignageDims" class="grid-3 portal-dims-box" style="display:none;">
                        <div class="field" style="margin:0;">
                            <label for="portalWidthInput">العرض (متر)</label>
                            <input type="number" step="0.01" min="0.01" id="portalWidthInput" name="width_m" class="input"
                                   value="{{ old('form_mode') === 'create' ? old('width_m') : '' }}" placeholder="مثال: 3.00">
                        </div>
                        <div class="field" style="margin:0;">
                            <label for="portalHeightInput">الارتفاع (متر)</label>
                            <input type="number" step="0.01" min="0.01" id="portalHeightInput" name="height_m" class="input"
                                   value="{{ old('form_mode') === 'create' ? old('height_m') : '' }}" placeholder="مثال: 2.00">
                        </div>
                        <div class="field" style="margin:0;">
                            <label for="portalAreaPreview">المساحة المحسوبة</label>
                            <input type="text" id="portalAreaPreview" class="input" readonly value="—">
                        </div>
                    </div>

                    <div class="portal-section-title">المواصفات الفنية (اختياري)</div>
                    <div class="grid-2">
                        <div class="field">
                            <label for="new_material">نوع الورق / السطح / الخامة</label>
                            <input type="text" id="new_material" name="material" class="input"
                                   value="{{ old('form_mode') === 'create' ? old('material') : '' }}"
                                   placeholder="كوشيه / قماش / فليكس / أكريليك">
                        </div>
                        <div class="field">
                            <label for="new_weight">المقاس / الجراماج / السماكة</label>
                            <input type="text" id="new_weight" name="weight" class="input"
                                   value="{{ old('form_mode') === 'create' ? old('weight') : '' }}"
                                   placeholder="150 جم / A4 / 25×30 سم">
                        </div>
                        <div class="field">
                            <label for="new_colors">الألوان / الإضاءة</label>
                            <input type="text" id="new_colors" name="colors_or_lighting" class="input"
                                   value="{{ old('form_mode') === 'create' ? old('colors_or_lighting') : '' }}"
                                   placeholder="4 لون CMYK / وجهين / LED">
                        </div>
                        <div class="field">
                            <label for="new_finishing">التشطيب / السلوفان / التركيب</label>
                            <input type="text" id="new_finishing" name="finishing" class="input"
                                   value="{{ old('form_mode') === 'create' ? old('finishing') : '' }}"
                                   placeholder="سلوفان مط / تكسير / تركيب في الموقع">
                        </div>
                    </div>

                    <div class="grid-2" style="margin-top:4px;">
                        <div class="field">
                            <label for="new_design_file">ملف التصميم / المسودة (اختياري)</label>
                            <input type="file" id="new_design_file" name="design_file" class="input"
                                   accept=".jpg,.jpeg,.png,.webp,.pdf,.ai,.eps,.svg,.psd,.zip">
                            <small class="portal-hint">PDF, AI, PSD, EPS, SVG, JPG, PNG, ZIP (حتى 100MB)</small>
                        </div>
                        <div class="field">
                            <label for="new_notes">ملاحظات إضافية</label>
                            <textarea id="new_notes" name="notes" rows="2" class="input"
                                      placeholder="أي تعليمات إضافية للتصميم أو التنفيذ أو ميعاد التسليم">{{ old('form_mode') === 'create' ? old('notes') : '' }}</textarea>
                        </div>
                    </div>

                    <div class="portal-create-foot">
                        <div id="portalEstimateBox" class="badge b-g" style="font-size:13px;padding:7px 14px;">
                            السعر التقديري: يُحدد بعد اختيار الصنف أو من فريق المبيعات
                        </div>
                        <button type="submit" class="btn-main" style="justify-content:center;">
                            <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                            <span>إرسال الطلب</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @if ($verifiedOrders->isNotEmpty())
            <div class="portal-tracked-list">
                <h3>طلبات تم التحقق منها في هذه الجلسة</h3>
                @foreach ($verifiedOrders as $tracked)
                    <a href="{{ route('portal.orders.show', $tracked) }}" class="portal-tracked-card">
                        <div>
                            <div class="portal-tracked-num">{{ $tracked->order_number }}</div>
                            <div class="portal-tracked-title">{{ $tracked->title }}</div>
                        </div>
                        <span class="badge b-c">{{ $tracked->stageName() }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    <style>
        .portal-lookup-wrap {
            min-height: calc(100vh - 120px);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 24px;
            padding: 28px 16px;
        }
        .portal-lookup-box {
            width: 100%;
            max-width: 480px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 30px 28px;
            box-shadow: 0 4px 24px rgba(15,23,42,0.08);
            transition: max-width 0.2s ease;
        }
        .portal-lookup-box.is-wide {
            max-width: 760px;
        }
        .portal-lookup-brand {
            text-align: center;
            margin-bottom: 20px;
        }
        .portal-cmyk-bar {
            display: block;
            width: 48px;
            height: 5px;
            border-radius: 999px;
            background: linear-gradient(to left, #00aeef 0% 25%, #ec008c 25% 50%, #facc15 50% 75%, #0f172a 75% 100%);
            margin: 0 auto 14px;
        }
        .portal-lookup-brand h1 {
            font-size: 22px;
            font-weight: 800;
            margin: 0 0 6px;
        }
        .portal-lookup-brand p {
            font-size: 13px;
            color: var(--muted);
            margin: 0;
            line-height: 1.7;
        }
        .portal-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px;
            padding: 5px;
            border-radius: 12px;
            background: var(--subtle);
            border: 1px solid var(--border);
            margin-bottom: 20px;
        }
        .portal-tab {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 9px 12px;
            border: 0;
            border-radius: 9px;
            background: transparent;
            color: var(--muted);
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 800;
            cursor: pointer;
            transition: background 0.15s, color 0.15s, box-shadow 0.15s;
        }
        .portal-tab.is-active {
            background: var(--surface);
            color: var(--text);
            box-shadow: 0 2px 8px rgba(15,23,42,0.08);
        }
        .portal-section-title {
            font-size: 12.5px;
            font-weight: 800;
            color: var(--cyan);
            margin: 14px 0 10px;
            padding-bottom: 6px;
            border-bottom: 1px solid var(--border);
        }
        .portal-section-title:first-of-type {
            margin-top: 4px;
        }
        .portal-lookup-form .field,
        .portal-create-form .field {
            margin-bottom: 12px;
        }
        .portal-lookup-form .field label,
        .portal-create-form .field label {
            display: block;
            font-size: 12.5px;
            font-weight: 700;
            margin-bottom: 5px;
            color: #334155;
        }
        .portal-dims-box {
            background: var(--subtle);
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 12px;
            border: 1px solid var(--border);
        }
        .portal-hint {
            display: block;
            margin-top: 4px;
            font-size: 11px;
            color: var(--muted);
        }
        .portal-create-foot {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid var(--border);
        }
        .portal-tracked-list {
            width: 100%;
            max-width: 480px;
        }
        .portal-tracked-list h3 {
            font-size: 13px;
            font-weight: 700;
            color: var(--muted);
            margin: 0 0 10px;
            text-align: center;
        }
        .portal-tracked-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 14px 16px;
            text-decoration: none;
            color: var(--text);
            margin-bottom: 8px;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .portal-tracked-card:hover {
            border-color: var(--cyan);
            box-shadow: 0 4px 14px rgba(2,132,199,0.1);
        }
        .portal-tracked-num { font-size: 12px; color: var(--muted); font-weight: 700; margin-bottom: 3px; }
        .portal-tracked-title { font-size: 14px; font-weight: 800; }
        @media (max-width: 640px) {
            .portal-lookup-box { padding: 22px 16px; }
            .portal-create-foot .btn-main { width: 100%; }
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const box = document.getElementById('portalBox');
            const tabs = Array.from(document.querySelectorAll('[data-portal-tab]'));
            const panelTrack = document.getElementById('portalPanelTrack');
            const panelNew = document.getElementById('portalPanelNew');

            function switchTab(target) {
                const isNew = target === 'new';
                tabs.forEach((btn) => {
                    const active = btn.dataset.portalTab === target;
                    btn.classList.toggle('is-active', active);
                    btn.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                panelTrack.hidden = isNew;
                panelNew.hidden = !isNew;
                box.classList.toggle('is-wide', isNew);
            }

            tabs.forEach((btn) => {
                btn.addEventListener('click', () => switchTab(btn.dataset.portalTab));
            });

            const itemSelect = document.getElementById('portalItemSelect');
            const activitySelect = document.getElementById('portalActivitySelect');
            const dimsBox = document.getElementById('portalSignageDims');
            const widthInput = document.getElementById('portalWidthInput');
            const heightInput = document.getElementById('portalHeightInput');
            const areaPreview = document.getElementById('portalAreaPreview');
            const qtyInput = document.getElementById('portalQtyInput');
            const estimateBox = document.getElementById('portalEstimateBox');

            function selectedOption(selectEl) {
                if (!selectEl) return null;
                const val = selectEl.tomselect ? selectEl.tomselect.getValue() : selectEl.value;
                return Array.from(selectEl.options).find((o) => o.value === String(val)) || null;
            }

            function setSelectVal(selectEl, val) {
                if (!selectEl || !val) return;
                if (selectEl.tomselect) {
                    selectEl.tomselect.setValue(String(val), true);
                } else {
                    selectEl.value = String(val);
                }
            }

            function toggleDims() {
                const act = activitySelect?.tomselect ? activitySelect.tomselect.getValue() : activitySelect?.value;
                const opt = selectedOption(itemSelect);
                const mode = opt?.dataset?.mode || '';
                const showDims = act === 'signage' || mode === 'per_sqm';
                if (dimsBox) dimsBox.style.display = showDims ? 'grid' : 'none';
                recalcEstimate();
            }

            function recalcEstimate() {
                const w = parseFloat(widthInput?.value || 0);
                const h = parseFloat(heightInput?.value || 0);
                const area = (w > 0 && h > 0) ? (w * h).toFixed(2) : null;
                if (areaPreview) {
                    areaPreview.value = area ? `${area} م²` : '—';
                }

                const opt = selectedOption(itemSelect);
                if (!opt || !opt.value) {
                    estimateBox.textContent = 'طلب بمواصفات خاصة: سيتم التسعير النهائي بعد مراجعة الطلب';
                    return;
                }

                const qty = Math.max(1, parseInt(qtyInput?.value || 1, 10));
                const mode = opt.dataset.mode;
                let unit = parseFloat(opt.dataset.price || 0);
                let tiers = [];
                try {
                    tiers = JSON.parse(opt.dataset.tiers || '[]');
                } catch {}

                if (mode === 'tiered' && Array.isArray(tiers) && tiers.length) {
                    tiers.sort((a, b) => Number(a.min_qty || 0) - Number(b.min_qty || 0)).forEach((t) => {
                        if (qty >= Number(t.min_qty || 0)) unit = parseFloat(t.price || unit);
                    });
                }

                const total = mode === 'per_sqm'
                    ? ((area ? parseFloat(area) : 1) * unit * qty)
                    : (unit * qty);

                estimateBox.textContent = `السعر التقديري: ${total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ج.م`;
            }

            function onItemChanged() {
                const opt = selectedOption(itemSelect);
                if (opt && opt.value) {
                    if (opt.dataset.activity) {
                        setSelectVal(activitySelect, opt.dataset.activity);
                    }
                    try {
                        const defaults = JSON.parse(opt.dataset.defaults || '{}');
                        const hintMap = {
                            new_material: defaults['نوع الورق'] || defaults['نوع السطح'] || '',
                            new_weight: defaults['المقاس'] || defaults['الجراماج'] || defaults['أبعاد الطباعة'] || '',
                            new_colors: defaults['الألوان'] || defaults['عدد ألوان الشبلونة'] || '',
                            new_finishing: defaults['التشطيب'] || defaults['التجليد/السلوفان'] || '',
                        };
                        Object.entries(hintMap).forEach(([id, val]) => {
                            const input = document.getElementById(id);
                            if (input && val) input.placeholder = val;
                        });
                    } catch {}
                }
                toggleDims();
            }

            itemSelect?.addEventListener('change', onItemChanged);
            activitySelect?.addEventListener('change', toggleDims);
            qtyInput?.addEventListener('input', recalcEstimate);
            widthInput?.addEventListener('input', recalcEstimate);
            heightInput?.addEventListener('input', recalcEstimate);

            toggleDims();

            // ===== Reorder pre-fill =====
            @if (! empty($reorderData))
            (function () {
                const rd = @json($reorderData);

                // العنوان والكمية والملاحظات
                const titleEl    = document.getElementById('new_title');
                const qtyEl      = document.getElementById('portalQtyInput');
                const notesEl    = document.getElementById('new_notes');
                const addrEl     = document.getElementById('new_delivery_address');
                const materialEl = document.getElementById('new_material');
                const weightEl   = document.getElementById('new_weight');
                const colorsEl   = document.getElementById('new_colors');
                const finishEl   = document.getElementById('new_finishing');

                if (titleEl   && rd.title)            titleEl.value   = rd.title;
                if (qtyEl     && rd.quantity)          qtyEl.value     = rd.quantity;
                if (notesEl   && rd.notes)             notesEl.value   = rd.notes;
                if (addrEl    && rd.delivery_address)  addrEl.value    = rd.delivery_address;

                // مواصفات الطلب من attributes
                const attrs = rd.attributes || {};
                if (materialEl) materialEl.value = attrs['نوع الورق / الخامة'] || attrs['نوع الورق'] || '';
                if (weightEl)   weightEl.value   = attrs['الجراماج / السماكة'] || attrs['الجراماج'] || '';
                if (colorsEl)   colorsEl.value   = attrs['الألوان / الإضاءة'] || attrs['الألوان'] || '';
                if (finishEl)   finishEl.value   = attrs['التشطيب / التركيب'] || attrs['التشطيب'] || '';

                // الصنف
                if (rd.item_id && itemSelect) {
                    setSelectVal(itemSelect, rd.item_id);
                    onItemChanged();
                }

                // نوع النشاط
                if (rd.activity_type && activitySelect) {
                    setSelectVal(activitySelect, rd.activity_type);
                }

                // الأبعاد
                const widthEl  = document.getElementById('portalWidthInput');
                const heightEl = document.getElementById('portalHeightInput');
                if (widthEl  && rd.width_m)  widthEl.value  = rd.width_m;
                if (heightEl && rd.height_m) heightEl.value = rd.height_m;

                toggleDims();

                // إشعار للمستخدم
                const infoMsg = document.createElement('div');
                infoMsg.className = 'alert alert-success';
                infoMsg.style.cssText = 'margin-bottom:12px; font-size:12.5px;';
                infoMsg.innerHTML = '🔁 <strong>إعادة طلب:</strong> تم تعبئة بيانات الطلب السابق — راجع وعدّل حسب الحاجة ثم أرسل.';
                const form = document.querySelector('.portal-create-form');
                if (form) form.prepend(infoMsg);
            })();
            @endif

        });
    </script>
@endsection
