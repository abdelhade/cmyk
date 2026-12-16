@extends('layouts.app')

@section('title', 'فاتورة شراء جديدة')

@section('content')
    <div class="page-head">
        <div>
            <h1>فاتورة شراء جديدة</h1>
            <p>تدخل المخزون فوراً · مع تسجيل المدفوع</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.purchase-invoices.index') }}" class="btn">رجوع لفواتير الشراء</a>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.purchase-invoices.store') }}" id="pi-form">
            @csrf

            <div class="form-toolbar">
                <h2>بيانات الفاتورة</h2>
                <div class="form-toolbar-actions">
                    <a href="{{ route('admin.purchase-invoices.index') }}" class="btn">إلغاء</a>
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
                        <label for="invoiced_at">التاريخ *</label>
                        <input
                            type="date"
                            id="invoiced_at"
                            name="invoiced_at"
                            class="input"
                            value="{{ old('invoiced_at', now()->toDateString()) }}"
                            required
                        >
                    </div>
                </div>
            </div>

            <div class="form-section">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:var(--space-3);flex-wrap:wrap;">
                    <h3 style="margin:0;">تفاصيل الأصناف</h3>
                    <button type="button" class="btn" id="pi-add-line">+ صنف</button>
                </div>

                <div class="table-wrap">
                    <table class="data-table" id="pi-lines">
                        <thead>
                            <tr>
                                <th style="min-width:240px;">اسم</th>
                                <th style="width:120px;">كمية</th>
                                <th style="width:140px;">سعر</th>
                                <th style="width:140px;">قيمة</th>
                                <th style="width:56px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach (old('lines', $lines) as $i => $line)
                                <tr class="pi-line">
                                    <td data-label="اسم">
                                        <select name="lines[{{ $i }}][item_id]" class="input pi-item" required>
                                            <option value="">— اختر صنف —</option>
                                            @foreach ($items as $item)
                                                <option
                                                    value="{{ $item->id }}"
                                                    data-price="{{ $item->base_price }}"
                                                    @selected((string) ($line['item_id'] ?? '') === (string) $item->id)
                                                >{{ $item->name }} (مخزون: {{ number_format((float) $item->stock_qty, 3) }})</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td data-label="كمية">
                                        <input type="number" step="0.001" min="0.001" name="lines[{{ $i }}][quantity]" class="input pi-qty" value="{{ $line['quantity'] ?? 1 }}" required>
                                    </td>
                                    <td data-label="سعر">
                                        <input type="number" step="0.01" min="0" name="lines[{{ $i }}][unit_price]" class="input pi-price" value="{{ $line['unit_price'] ?? '' }}" required>
                                    </td>
                                    <td data-label="قيمة">
                                        <input type="number" step="0.01" min="0" name="lines[{{ $i }}][line_total]" class="input pi-value" value="{{ $line['line_total'] ?? '' }}" readonly tabindex="-1">
                                    </td>
                                    <td class="td-actions" data-label="">
                                        <button type="button" class="btn btn-icon btn-rose pi-remove-line" title="حذف" aria-label="حذف">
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
                        <label for="paid_amount">المدفوع (ج.م) *</label>
                        <input type="number" step="0.01" min="0" id="paid_amount" name="paid_amount" class="input" value="{{ old('paid_amount', 0) }}" required>
                    </div>
                    <div class="field">
                        <label for="cash_account_id">حساب الدفع</label>
                        <select id="cash_account_id" name="cash_account_id" class="input">
                            <option value="">— افتراضي —</option>
                            @foreach ($cashAccounts as $acc)
                                <option value="{{ $acc->id }}" @selected((string) old('cash_account_id') === (string) $acc->id)>
                                    {{ $acc->code }} — {{ $acc->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="notes">ملاحظات</label>
                        <input type="text" id="notes" name="notes" class="input" value="{{ old('notes') }}" placeholder="اختياري">
                    </div>
                </div>
            </div>
        </form>
    </div>

    <template id="pi-line-template">
        <tr class="pi-line">
            <td data-label="اسم">
                <select name="lines[__INDEX__][item_id]" class="input pi-item" required>
                    <option value="">— اختر صنف —</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" data-price="{{ $item->base_price }}">{{ $item->name }} (مخزون: {{ number_format((float) $item->stock_qty, 3) }})</option>
                    @endforeach
                </select>
            </td>
            <td data-label="كمية">
                <input type="number" step="0.001" min="0.001" name="lines[__INDEX__][quantity]" class="input pi-qty" value="1" required>
            </td>
            <td data-label="سعر">
                <input type="number" step="0.01" min="0" name="lines[__INDEX__][unit_price]" class="input pi-price" required>
            </td>
            <td data-label="قيمة">
                <input type="number" step="0.01" min="0" name="lines[__INDEX__][line_total]" class="input pi-value" readonly tabindex="-1">
            </td>
            <td class="td-actions" data-label="">
                <button type="button" class="btn btn-icon btn-rose pi-remove-line" title="حذف" aria-label="حذف">
                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                </button>
            </td>
        </tr>
    </template>

    <script>
        (function () {
            const tbody = document.querySelector('#pi-lines tbody');
            const template = document.getElementById('pi-line-template');
            const totalInput = document.getElementById('total_amount');
            let index = tbody.querySelectorAll('.pi-line').length;

            function round2(n) {
                return Math.round((n + Number.EPSILON) * 100) / 100;
            }

            function recalcRow(row) {
                const qty = parseFloat(row.querySelector('.pi-qty')?.value) || 0;
                const price = parseFloat(row.querySelector('.pi-price')?.value) || 0;
                const value = round2(qty * price);
                const valueInput = row.querySelector('.pi-value');
                if (valueInput) valueInput.value = value ? value.toFixed(2) : '';
            }

            function recalcTotal() {
                let sum = 0;
                tbody.querySelectorAll('.pi-line').forEach((row) => {
                    recalcRow(row);
                    sum += parseFloat(row.querySelector('.pi-value')?.value) || 0;
                });
                totalInput.value = round2(sum).toFixed(2);
            }

            function reindex() {
                tbody.querySelectorAll('.pi-line').forEach((row, i) => {
                    row.querySelectorAll('input, select').forEach((el) => {
                        el.name = el.name.replace(/lines\[\d+]/, 'lines[' + i + ']');
                    });
                });
                index = tbody.querySelectorAll('.pi-line').length;
            }

            document.getElementById('pi-add-line').addEventListener('click', () => {
                const html = template.innerHTML.replaceAll('__INDEX__', String(index));
                tbody.insertAdjacentHTML('beforeend', html);
                const row = tbody.querySelector('.pi-line:last-child');
                if (window.initSearchableSelects) window.initSearchableSelects(row);
                index += 1;
                recalcTotal();
            });

            tbody.addEventListener('click', (e) => {
                const btn = e.target.closest('.pi-remove-line');
                if (!btn) return;
                const rows = tbody.querySelectorAll('.pi-line');
                if (rows.length <= 1) {
                    const row = rows[0];
                    row.querySelector('.pi-item').value = '';
                    row.querySelector('.pi-qty').value = '1';
                    row.querySelector('.pi-price').value = '';
                    row.querySelector('.pi-value').value = '';
                    recalcTotal();
                    return;
                }
                btn.closest('.pi-line').remove();
                reindex();
                recalcTotal();
            });

            tbody.addEventListener('change', (e) => {
                if (!e.target.matches('.pi-item')) return;
                const opt = e.target.selectedOptions[0];
                const price = opt?.getAttribute('data-price');
                const row = e.target.closest('.pi-line');
                const priceInput = row.querySelector('.pi-price');
                if (priceInput && price !== null && price !== '' && !priceInput.value) {
                    priceInput.value = parseFloat(price).toFixed(2);
                }
                recalcTotal();
            });

            tbody.addEventListener('input', (e) => {
                if (e.target.matches('.pi-qty, .pi-price')) recalcTotal();
            });

            recalcTotal();
        })();
    </script>
@endsection
