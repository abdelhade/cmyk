@extends('layouts.app')

@section('title', 'شجرة الحسابات والقيود اليومية')

@section('content')
    <div class="page-head">
        <div>
            <h1>شجرة الحسابات والقيود اليومية</h1>
            <p>العملاء، الموردين، الصناديق، البنوك، المصاريف، والإيرادات مربوطة مباشرة بشجرة الحسابات</p>
        </div>
    </div>

    @php
        $cashTotal = $accounts->where('code', '1101')->first()?->balance() ?? 0;
        $bankTotal = $accounts->where('code', '1102')->first()?->balance() ?? 0;
        $custTotal = $accounts->where('code', '1103')->first()?->balance() ?? 0;
        $supTotal  = $accounts->where('code', '2101')->first()?->balance() ?? 0;
    @endphp

    <div class="kpi-grid">
        <div class="kpi"><small>رصيد الصناديق (1101)</small><strong style="color:var(--cyan);">{{ number_format($cashTotal, 2) }} ج.م</strong></div>
        <div class="kpi"><small>رصيد البنوك (1102)</small><strong style="color:var(--emerald);">{{ number_format($bankTotal, 2) }} ج.م</strong></div>
        <div class="kpi"><small>ذمم العملاء (1103)</small><strong style="color:var(--amber);">{{ number_format($custTotal, 2) }} ج.م</strong></div>
        <div class="kpi"><small>ذمم الموردين (2101)</small><strong style="color:var(--rose);">{{ number_format($supTotal, 2) }} ج.م</strong></div>
    </div>

    <div class="grid-2">
        <div class="card">
            <h3>إضافة حساب جديد في الشجرة (صندوق / بنك / مصروف / إيراد)</h3>
            <form method="POST" action="{{ route('admin.accounts.store') }}">
                @csrf
                <div class="field">
                    <label>الحساب الرئيسي (الأب) *</label>
                    <select name="parent_id" class="input" required>
                        @foreach ($groupAccounts as $grp)
                            <option value="{{ $grp->id }}">{{ $grp->code }} — {{ $grp->name }} ({{ $grp->typeLabel() }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label>اسم الحساب *</label>
                        <input type="text" name="name" class="input" required placeholder="مثال: مصروف شحن وتوصيل">
                    </div>
                    <div class="field">
                        <label>التصنيف *</label>
                        <select name="category" class="input" required>
                            <option value="cashbox">صندوق / خزينة</option>
                            <option value="bank">بنك</option>
                            <option value="expense">مصروف</option>
                            <option value="revenue">إيراد</option>
                            <option value="other">حساب فرعي آخر</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">إضافة للشجرة</button>
            </form>
        </div>

        <div class="card">
            <h3>سند صرف مصروف / قبض إيراد / تحويل بنكي</h3>
            <form method="POST" action="{{ route('admin.vouchers.store') }}">
                @csrf
                <div class="grid-2">
                    <div class="field">
                        <label>نوع السند *</label>
                        <select name="voucher_type" id="voucherType" class="input" onchange="filterCounterAccounts()" required>
                            <option value="expense">سند صرف مصروف</option>
                            <option value="revenue">سند قبض إيراد</option>
                            <option value="transfer">تحويل بين الصناديق والبنوك</option>
                        </select>
                    </div>
                    <div class="field">
                        <label>الصندوق / البنك (من الشجرة) *</label>
                        <select name="cash_account_id" class="input" required>
                            @foreach ($cashAccounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }} ({{ number_format($acc->balance(), 2) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label>الحساب المقابل (مصروف / إيراد / بنك) *</label>
                        <select name="counter_account_id" id="counterSelect" class="input" required>
                            @foreach ($expenseAccounts as $acc)
                                <option value="{{ $acc->id }}" data-vtype="expense">{{ $acc->code }} — {{ $acc->name }}</option>
                            @endforeach
                            @foreach ($revenueAccounts as $acc)
                                <option value="{{ $acc->id }}" data-vtype="revenue">{{ $acc->code }} — {{ $acc->name }}</option>
                            @endforeach
                            @foreach ($cashAccounts as $acc)
                                <option value="{{ $acc->id }}" data-vtype="transfer">{{ $acc->code }} — {{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label>المبلغ (ج.م) *</label>
                        <input type="number" step="0.01" name="amount" class="input" required>
                    </div>
                </div>
                <div class="grid-2">
                    <div class="field"><label>المرجع</label><input type="text" name="reference" class="input" placeholder="VCH-101"></div>
                    <div class="field"><label>البيان *</label><input type="text" name="description" class="input" required placeholder="سداد فاتورة كهرباء المطبعة"></div>
                </div>
                <button type="submit" class="btn btn-cyan">ترحيل السند والقيد</button>
            </form>
        </div>
    </div>

    <div class="card">
        <h3>دليل الحسابات الشجري (Chart of Accounts)</h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>الكود</th>
                        <th>اسم الحساب</th>
                        <th>النوع</th>
                        <th>التصنيف</th>
                        <th>الرصيد الحالي</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($accounts as $acc)
                        @php $depth = max(0, intdiv(strlen($acc->code) - 1, 2)); @endphp
                        <tr style="{{ $acc->is_group ? 'background:#f8fafc; font-weight:800;' : '' }}">
                            <td><code>{{ $acc->code }}</code></td>
                            <td style="padding-right: {{ 12 + ($depth * 18) }}px;">
                                {{ $acc->is_group ? '▸ ' : '— ' }}{{ $acc->name }}
                            </td>
                            <td>{{ $acc->typeLabel() }}</td>
                            <td><span class="badge {{ $acc->is_group ? 'b-k' : 'b-c' }}">{{ $acc->categoryLabel() }}</span></td>
                            <td><strong>{{ number_format($acc->balance(), 2) }} ج.م</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h3>دفتر القيود اليومية (آخر 30 قيد)</h3>
        <div class="table-wrap">
            <table>
                <thead><tr><th>رقم القيد</th><th>التاريخ</th><th>المرجع</th><th>البيان</th><th>تفاصيل المدين والدائن</th></tr></thead>
                <tbody>
                    @forelse ($journalEntries as $je)
                        <tr>
                            <td><strong>{{ $je->entry_number }}</strong></td>
                            <td>{{ $je->entry_date->format('Y-m-d') }}</td>
                            <td>{{ $je->reference ?? '—' }}</td>
                            <td>{{ $je->description }}</td>
                            <td>
                                @foreach ($je->lines as $line)
                                    <div style="font-size:12.5px;">
                                        <code>{{ $line->account->code }}</code> {{ $line->account->name }}:
                                        @if ($line->debit > 0)
                                            <span class="badge b-g">مدين {{ number_format($line->debit, 2) }}</span>
                                        @else
                                            <span class="badge b-m">دائن {{ number_format($line->credit, 2) }}</span>
                                        @endif
                                    </div>
                                @endforeach
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="text-align:center;">لا توجد قيود يومية مسجلة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function filterCounterAccounts() {
            const type = document.getElementById('voucherType').value;
            const select = document.getElementById('counterSelect');
            let firstVisible = null;
            Array.from(select.options).forEach(opt => {
                const match = opt.dataset.vtype === type;
                opt.hidden = !match;
                opt.disabled = !match;
                if (match && !firstVisible) firstVisible = opt;
            });
            if (firstVisible) select.value = firstVisible.value;
        }
        filterCounterAccounts();
    </script>
@endsection
