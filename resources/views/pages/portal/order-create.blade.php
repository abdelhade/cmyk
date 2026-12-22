@extends('layouts.app')

@section('title', 'إنشاء أوردر جديد')

@section('content')
    <nav class="pa-breadcrumb" aria-label="مسار التنقل">
        <a href="{{ route('portal.lookup') }}" class="pa-breadcrumb-item">
            <i class="fa-solid fa-house" aria-hidden="true"></i>
            <span>الرئيسية</span>
        </a>
        <span class="pa-breadcrumb-sep" aria-hidden="true">/</span>
        <a href="{{ route('portal.account') }}" class="pa-breadcrumb-item">لوحة التحكم</a>
        <span class="pa-breadcrumb-sep" aria-hidden="true">/</span>
        <span class="pa-breadcrumb-item is-current" aria-current="page">إنشاء أوردر جديد</span>
    </nav>

    <div class="page-head">
        <div>
            <h1>إنشاء أوردر طباعة جديد</h1>
            <p>اختر من الكتالوج أو أدخل مواصفات مخصصة وارفع ملف التصميم</p>
        </div>
        <a href="{{ route('portal.dashboard') }}" class="btn">رجوع للوحة العميل</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('portal.orders.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="form-toolbar">
                <h2>بيانات الطلب</h2>
                <div class="form-toolbar-actions">
                    <a href="{{ route('portal.dashboard') }}" class="btn">إلغاء</a>
                    <button type="submit" class="btn-main">حفظ</button>
                </div>
            </div>
            <div class="grid-2">
                <div class="field">
                    <label>اختيار صنف من الكتالوج (اختياري لمواصفات خاصة)</label>
                    <select name="item_id" id="itemSelect" class="input" onchange="onItemChange()">
                        <option value="">— طلب بمواصفات خاصة —</option>
                        @foreach ($items as $item)
                            <option
                                value="{{ $item->id }}"
                                data-activity="{{ $item->activity_type }}"
                                data-mode="{{ $item->pricing_mode }}"
                                data-price="{{ $item->base_price }}"
                                data-tiers='@json($item->tiers_json ?? [])'
                            >
                                {{ $item->name }} ({{ $item->activityLabel() }} — {{ $item->pricingModeLabel() }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label>نوع النشاط *</label>
                    <select name="activity_type" id="activitySelect" class="input" onchange="toggleActivityFields()" required>
                        <option value="offset">أوفست (مطبوعات ورقية)</option>
                        <option value="screen">سلك سكرين وهدايا</option>
                        <option value="signage">يفط ولافتات (حساب تلقائي م²)</option>
                        <option value="digital">طباعة ديجيتال</option>
                    </select>
                </div>

                <div class="field">
                    <label>عنوان / وصف الطلب *</label>
                    <input type="text" name="title" class="input" value="{{ old('title') }}" placeholder="مثال: فلاير A4 افتتاح الفرع الجديد" required>
                </div>

                <div class="field">
                    <label>الكمية *</label>
                    <input type="number" name="quantity" id="qtyInput" class="input" min="1" value="{{ old('quantity', 1000) }}" oninput="recalcPrice()" required>
                </div>
            </div>

            <div id="signageDims" class="grid-3" style="display:none; background:var(--subtle); padding:12px; border-radius:10px; margin-bottom:12px; border:1px solid var(--border);">
                <div class="field" style="margin:0;">
                    <label>الطول / العرض (متر)</label>
                    <input type="number" step="0.01" name="width_m" id="widthInput" class="input" value="{{ old('width_m') }}" oninput="recalcPrice()" placeholder="مثال: 3.00">
                </div>
                <div class="field" style="margin:0;">
                    <label>الارتفاع (متر)</label>
                    <input type="number" step="0.01" name="height_m" id="heightInput" class="input" value="{{ old('height_m') }}" oninput="recalcPrice()" placeholder="مثال: 2.00">
                </div>
                <div class="field" style="margin:0;">
                    <label>المساحة المحسوبة تلقائياً</label>
                    <input type="text" id="areaPreview" class="input" readonly value="—">
                </div>
            </div>

            <div class="grid-2">
                <div class="field">
                    <label id="lblMaterial">نوع الورق / السطح / الخامة</label>
                    <input type="text" name="material" class="input" value="{{ old('material') }}" placeholder="كوشيه / قماش / فليكس / أكريليك">
                </div>
                <div class="field">
                    <label id="lblWeight">الجراماج / أبعاد الطباعة / الشاسيه</label>
                    <input type="text" name="weight" class="input" value="{{ old('weight') }}" placeholder="150 جم / 25×30 سم / حديد مجلفن">
                </div>
                <div class="field">
                    <label id="lblColors">عدد الألوان (CMYK / Pantone / شبلونة) أو إضاءة LED</label>
                    <input type="text" name="colors_or_lighting" class="input" value="{{ old('colors_or_lighting') }}" placeholder="4 لون CMYK / 2 لون / LED">
                </div>
                <div class="field">
                    <label>التجليد / السلوفان / التركيب</label>
                    <input type="text" name="finishing" class="input" value="{{ old('finishing') }}" placeholder="سلوفان مط / تكسير / تركيب في الموقع">
                </div>
            </div>

            <div class="grid-2">
                <div class="field">
                    <label>رفع ملف التصميم / المسودة (PDF, AI, PSD, CDR, JPG, PNG حتى 500MB+)</label>
                    <input type="file" name="design_file" class="input">
                </div>
                <div class="field">
                    <label>عنوان التسليم أو التركيب (اختياري)</label>
                    <input type="text" name="delivery_address" class="input" value="{{ old('delivery_address') }}">
                </div>
            </div>

            <div class="field">
                <label>ملاحظات إضافية</label>
                <textarea name="notes" rows="3" class="input" placeholder="أي تعليمات خاصة للتصميم أو التنفيذ">{{ old('notes') }}</textarea>
            </div>

            <div style="margin-top:var(--space-4); padding-top:var(--space-3); border-top:1px solid var(--border);">
                <div id="estimateBox" class="badge b-g" style="font-size:14px; padding:6px 14px;">
                    السعر التقديري: يُحدد بعد اختيار الصنف أو في مرحلة ما قبل التصميم
                </div>
            </div>
        </form>
    </div>

    <script>
        function toggleActivityFields() {
            const act = document.getElementById('activitySelect').value;
            document.getElementById('signageDims').style.display = act === 'signage' ? 'grid' : 'none';
            recalcPrice();
        }

        function onItemChange() {
            const sel = document.getElementById('itemSelect');
            const opt = sel.options[sel.selectedIndex];
            if (opt && opt.value) {
                document.getElementById('activitySelect').value = opt.dataset.activity;
                toggleActivityFields();
            }
            recalcPrice();
        }

        function recalcPrice() {
            const w = parseFloat(document.getElementById('widthInput')?.value || 0);
            const h = parseFloat(document.getElementById('heightInput')?.value || 0);
            const area = (w > 0 && h > 0) ? (w * h).toFixed(2) : null;
            if (document.getElementById('areaPreview')) {
                document.getElementById('areaPreview').value = area ? `${area} م²` : '—';
            }

            const sel = document.getElementById('itemSelect');
            const opt = sel.options[sel.selectedIndex];
            const box = document.getElementById('estimateBox');

            if (!opt || !opt.value) {
                box.textContent = 'طلب بمواصفات خاصة: سيتم التسعير النهائي في مرحلة ما قبل التصميم.';
                return;
            }

            const qty = Math.max(1, parseInt(document.getElementById('qtyInput').value || 1, 10));
            const mode = opt.dataset.mode;
            let unit = parseFloat(opt.dataset.price || 0);
            const tiers = JSON.parse(opt.dataset.tiers || '[]');

            if (mode === 'tiered' && tiers.length) {
                tiers.sort((a, b) => a.min_qty - b.min_qty).forEach(t => {
                    if (qty >= t.min_qty) unit = parseFloat(t.price);
                });
            }

            const total = mode === 'per_sqm'
                ? ((area ? parseFloat(area) : 1) * unit * qty)
                : (unit * qty);

            box.textContent = `السعر التقديري: ${total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ج.م`;
        }

        toggleActivityFields();
    </script>
@endsection
