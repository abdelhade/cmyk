@extends('layouts.app')

@section('title', 'إنشاء أمر شراء')

@section('content')
    <div class="page-head">
        <div>
            <h1>إنشاء أمر شراء</h1>
            <p>مورد · تاريخ · أصناف · إجمالي</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.po.index') }}" class="btn">رجوع لأوامر الشراء</a>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.po.store') }}" id="po-form">
            @csrf

            <div class="form-toolbar">
                <h2>بيانات أمر الشراء</h2>
                <div class="form-toolbar-actions">
                    <a href="{{ route('admin.po.index') }}" class="btn">إلغاء</a>
                    <button type="submit" class="btn-main">حفظ</button>
                </div>
            </div>

            <div class="form-section">
                <div class="grid-2">
                    <div class="field">
                        <label for="supplier_id">اسم المورد *</label>
                        <select id="supplier_id" name="supplier_id" class="input" required>
                            <option value="">— اختر المورد —</option>
                            @foreach ($suppliers as $sup)
                                <option value="{{ $sup->id }}" @selected((string) old('supplier_id') === (string) $sup->id)>
                                    {{ $sup->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="ordered_at">التاريخ *</label>
                        <input
                            type="date"
                            id="ordered_at"
                            name="ordered_at"
                            class="input"
                            value="{{ old('ordered_at', now()->toDateString()) }}"
                            required
                        >
                    </div>
                </div>
            </div>

            <div class="form-section">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:var(--space-3);flex-wrap:wrap;">
                    <h3 style="margin:0;">تفاصيل الأصناف</h3>
                    <button type="button" class="btn" id="po-add-line">+ صنف</button>
                </div>

                <div class="table-wrap">
                    <table class="data-table" id="po-lines">
                        <thead>
                            <tr>
                                <th style="min-width:220px;">اسم</th>
                                <th style="width:120px;">كمية</th>
                                <th style="width:140px;">سعر</th>
                                <th style="width:140px;">قيمة</th>
                                <th style="width:56px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach (old('lines', $lines) as $i => $line)
                                <tr class="po-line">
                                    <td data-label="اسم">
                                        <input type="text" name="lines[{{ $i }}][item_name]" class="input" value="{{ $line['item_name'] ?? '' }}" required>
                                    </td>
                                    <td data-label="كمية">
                                        <input type="number" step="0.001" min="0.001" name="lines[{{ $i }}][quantity]" class="input po-qty" value="{{ $line['quantity'] ?? 1 }}" required>
                                    </td>
                                    <td data-label="سعر">
                                        <input type="number" step="0.01" min="0" name="lines[{{ $i }}][unit_price]" class="input po-price" value="{{ $line['unit_price'] ?? '' }}" required>
                                    </td>
                                    <td data-label="قيمة">
                                        <input type="number" step="0.01" min="0" name="lines[{{ $i }}][line_total]" class="input po-value" value="{{ $line['line_total'] ?? '' }}" readonly tabindex="-1">
                                    </td>
                                    <td class="td-actions" data-label="">
                                        <button type="button" class="btn btn-icon btn-rose po-remove-line" title="حذف" aria-label="حذف">
                                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="form-section">
                <div class="grid-2">
                    <div class="field">
                        <label for="total_amount">الإجمالي (ج.م)</label>
                        <input type="number" step="0.01" id="total_amount" name="total_amount" class="input" value="{{ old('total_amount', 0) }}" readonly>
                    </div>
                    <div class="field">
                        <label for="notes">ملاحظات</label>
                        <input type="text" id="notes" name="notes" class="input" value="{{ old('notes') }}" placeholder="اختياري">
                    </div>
                </div>
            </div>
        </form>
    </div>

    <template id="po-line-template">
        <tr class="po-line">
            <td data-label="اسم">
                <input type="text" name="lines[__INDEX__][item_name]" class="input" required>
            </td>
            <td data-label="كمية">
                <input type="number" step="0.001" min="0.001" name="lines[__INDEX__][quantity]" class="input po-qty" value="1" required>
            </td>
            <td data-label="سعر">
                <input type="number" step="0.01" min="0" name="lines[__INDEX__][unit_price]" class="input po-price" required>
            </td>
            <td data-label="قيمة">
                <input type="number" step="0.01" min="0" name="lines[__INDEX__][line_total]" class="input po-value" readonly tabindex="-1">
            </td>
            <td class="td-actions" data-label="">
                <button type="button" class="btn btn-icon btn-rose po-remove-line" title="حذف" aria-label="حذف">
                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                </button>
            </td>
        </tr>
    </template>

    <script>
        (function () {
            const tbody = document.querySelector('#po-lines tbody');
            const template = document.getElementById('po-line-template');
            const totalInput = document.getElementById('total_amount');
            let index = tbody.querySelectorAll('.po-line').length;

            function round2(n) {
                return Math.round((n + Number.EPSILON) * 100) / 100;
            }

            function recalcRow(row) {
                const qty = parseFloat(row.querySelector('.po-qty')?.value) || 0;
                const price = parseFloat(row.querySelector('.po-price')?.value) || 0;
                const value = round2(qty * price);
                const valueInput = row.querySelector('.po-value');
                if (valueInput) valueInput.value = value ? value.toFixed(2) : '';
            }

            function recalcTotal() {
                let sum = 0;
                tbody.querySelectorAll('.po-line').forEach((row) => {
                    recalcRow(row);
                    sum += parseFloat(row.querySelector('.po-value')?.value) || 0;
                });
                totalInput.value = round2(sum).toFixed(2);
            }

            function reindex() {
                tbody.querySelectorAll('.po-line').forEach((row, i) => {
                    row.querySelectorAll('input').forEach((input) => {
                        input.name = input.name.replace(/lines\[\d+]/, 'lines[' + i + ']');
                    });
                });
                index = tbody.querySelectorAll('.po-line').length;
            }

            document.getElementById('po-add-line').addEventListener('click', () => {
                const html = template.innerHTML.replaceAll('__INDEX__', String(index));
                tbody.insertAdjacentHTML('beforeend', html);
                const row = tbody.querySelector('.po-line:last-child');
                if (window.initSearchableSelects) window.initSearchableSelects(row);
                index += 1;
                recalcTotal();
            });

            tbody.addEventListener('click', (e) => {
                const btn = e.target.closest('.po-remove-line');
                if (!btn) return;
                const rows = tbody.querySelectorAll('.po-line');
                if (rows.length <= 1) {
                    rows[0].querySelectorAll('input').forEach((input) => {
                        if (input.classList.contains('po-qty')) input.value = '1';
                        else if (!input.classList.contains('po-value')) input.value = '';
                        else input.value = '';
                    });
                    recalcTotal();
                    return;
                }
                btn.closest('.po-line').remove();
                reindex();
                recalcTotal();
            });

            tbody.addEventListener('input', (e) => {
                if (e.target.matches('.po-qty, .po-price')) recalcTotal();
            });

            recalcTotal();
        })();
    </script>
@endsection
