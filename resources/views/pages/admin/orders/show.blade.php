@extends('layouts.app')

@section('title', 'إدارة الأوردر ' . $order->order_number)

@section('content')
    <div class="stack-lg">
        <div class="page-head">
            <div>
                <h1>{{ $order->order_number }} — {{ $order->title }}</h1>
                <p>
                    العميل:
                    <a href="{{ route('admin.customers.show', $order->customer) }}" class="row-link">
                        <strong>{{ $order->customer->name }}</strong>
                    </a>
                    · الرصيد: {{ number_format($customerBalance, 2) }} ج.م
                    · الحد: {{ number_format($order->customer->credit_limit, 2) }} ج.م
                    · <span class="badge b-c">{{ $order->activityLabel() }}</span>
                    · كمية {{ number_format($order->quantity) }}
                    · {{ $order->item?->name ?? 'مواصفات خاصة' }}
                </p>
            </div>
            <div class="page-head-actions">
                <a href="{{ route('admin.orders.job-ticket', $order) }}" class="btn" target="_blank">طباعة أمر الشغل</a>
                @if ($isInvoiced())
                    <a href="{{ route('admin.orders.invoice-print', $order) }}" class="btn btn-primary" target="_blank">طباعة الفاتورة</a>
                @endif
                <a href="{{ route('admin.orders.index') }}" class="btn">قائمة الطلبات</a>
                <a href="{{ route('admin.kanban') }}" class="btn">لوحة Kanban</a>
                <a href="{{ route('portal.lookup') }}" class="btn" target="_blank">بوابة المتابعة</a>
            </div>
        </div>

        {{-- سير العمل يبقى ظاهراً --}}
        <div class="card">
            <div class="form-toolbar" style="margin-bottom: var(--space-3);">
                <h2 style="margin:0;">المرحلة {{ $order->stage }}. {{ $order->stageName() }}</h2>
                <div class="form-toolbar-actions">
                    <span class="badge b-c">{{ $order->stageDept() }}</span>
                    @if ($order->invoice_number)
                        <span class="badge b-g">مفوتر: {{ $order->invoice_number }}</span>
                    @endif
                </div>
            </div>

            <div class="stages-bar">
                @foreach ($stages as $num => $meta)
                    <div class="st-pill {{ $order->stage > $num ? 'done' : ($order->stage === $num ? 'now' : '') }}">
                        {{ $num }}. {{ $meta['name'] }}
                    </div>
                @endforeach
            </div>

            @php
                $isStage4Blocked = (int) $order->stage === 4 && ! $gate['allowed'];
                $gateType = $gate['type'] ?? 'financial';
            @endphp

            @if ($isStage4Blocked)
                @if ($gateType === 'proof')
                    <div class="alert alert-warn" style="margin-top: var(--space-3);">
                        <strong>اعتماد البروفة (4 ← 5):</strong> {{ $gate['reason'] }}
                        <button type="button" class="btn btn-primary" data-order-modal="proof" style="margin-inline-start:10px;">
                            فتح التصميم والبروفة
                        </button>
                    </div>
                @else
                    <div class="alert alert-error" style="margin-top: var(--space-3);">
                        <strong>بوابة التشغيل المالي (4 ← 5):</strong> {{ $gate['reason'] }}
                        @if ($canGrantCreditException)
                            <form method="POST" action="{{ route('admin.orders.credit-exception', $order) }}" style="display:inline-block; margin-inline-start:10px;">
                                @csrf
                                <button type="submit" class="btn btn-primary">منح استثناء إداري</button>
                            </form>
                        @endif
                    </div>
                @endif
            @endif

            @if ($canAdvance())
                <div style="margin-top: var(--space-3);">
                    <form method="POST" action="{{ route('admin.orders.transition', $order) }}">
                        @csrf
                        <input type="hidden" name="target_stage" value="{{ $nextStageNumber() }}">
                        <button
                            type="submit"
                            class="btn-main"
                            @if ($isStage4Blocked) disabled aria-disabled="true" title="{{ $gate['reason'] }}" style="opacity:.55;cursor:not-allowed;" @endif
                        >
                            نقل للمرحلة التالية ({{ $nextStageLabel() }})
                        </button>
                    </form>
                </div>
            @endif

            @if ($order->notes)
                <p style="margin: var(--space-3) 0 0; color: var(--muted);">
                    <strong style="color: var(--text);">ملاحظات:</strong> {{ $order->notes }}
                </p>
            @endif
        </div>

        {{-- ملخصات الأقسام --}}
        <div class="grid-2">
            <button type="button" class="card order-section-tile" data-order-modal="pricing">
                <div class="order-section-tile-head">
                    <strong>التسعير والهالك</strong>
                    <span class="btn">فتح</span>
                </div>
                <p>{{ $pricingSummary() }}</p>
            </button>

            <button type="button" class="card order-section-tile" data-order-modal="payments">
                <div class="order-section-tile-head">
                    <strong>التحصيل</strong>
                    <span class="btn">فتح</span>
                </div>
                <p>{{ $paymentsSummary() }}</p>
            </button>

            <button type="button" class="card order-section-tile" data-order-modal="proof">
                <div class="order-section-tile-head">
                    <strong>التصميم والبروفة</strong>
                    <span class="btn">فتح</span>
                </div>
                <p>{{ $proofSummary() }}</p>
            </button>

            <button type="button" class="card order-section-tile" data-order-modal="outsource">
                <div class="order-section-tile-head">
                    <strong>التشغيل الخارجي</strong>
                    <span class="btn">فتح</span>
                </div>
                <p>{{ $outsourceSummary() }}</p>
            </button>

            <button type="button" class="card order-section-tile" data-order-modal="materials">
                <div class="order-section-tile-head">
                    <strong>خامات التشغيل والتكلفة</strong>
                    <span class="btn">فتح</span>
                </div>
                <p>{{ $materialsSummary() }}</p>
            </button>

            <button type="button" class="card order-section-tile" data-order-modal="changes">
                <div class="order-section-tile-head">
                    <strong>أوامر التغيير</strong>
                    <span class="btn">فتح</span>
                </div>
                <p>{{ $changeRequestsSummary() }}</p>
            </button>

            <button type="button" class="card order-section-tile" data-order-modal="audit">
                <div class="order-section-tile-head">
                    <strong>سجل الحركات</strong>
                    <span class="btn">فتح</span>
                </div>
                <p>{{ $auditSummary() }}</p>
            </button>
        </div>
    </div>

    {{-- مودال التسعير --}}
    <div class="cmyk-modal" id="orderModal-pricing" hidden>
        <div class="cmyk-modal-backdrop" data-order-modal-close></div>
        <div class="cmyk-modal-panel" role="dialog" aria-modal="true">
            <div class="cmyk-modal-head">
                <h2>التسعير والهالك</h2>
                <button type="button" class="btn" data-order-modal-close>إغلاق</button>
            </div>
            @if ($isInvoiced())
                <div class="alert alert-warn" style="margin-bottom: var(--space-3);">
                    تم إصدار فاتورة المبيعات — التسعير مقفول بالكامل ولا يمكن تعديله.
                </div>
            @elseif ($isPriceLocked())
                <div class="alert alert-warn" style="margin-bottom: var(--space-3);">
                    السعر الأساسي مقفول بعد دخول التشغيل؛ أي تكلفة إضافية تُضاف عبر أوامر التغيير.
                </div>
            @endif
            <form method="POST" action="{{ route('admin.orders.pricing', $order) }}">
                @csrf
                <div class="grid-2">
                    <div class="field">
                        <label>السعر النهائي (ج.م)</label>
                        <input type="number" step="0.01" name="final_price" class="input" value="{{ $order->final_price }}" @readonly($isPriceLocked())>
                    </div>
                    <div class="field">
                        <label>الدفعة المقدمة المطلوبة</label>
                        <input type="number" step="0.01" name="required_down_payment" class="input" value="{{ $order->required_down_payment }}" @readonly($isInvoiced())>
                    </div>
                    <div class="field">
                        <label>نسبة الهالك (%)</label>
                        <input type="number" step="0.01" name="wastage_percent" class="input" value="{{ $order->wastage_percent }}" @readonly($isInvoiced())>
                    </div>
                    <div class="field">
                        <label>عنوان التسليم / التركيب</label>
                        <input type="text" name="delivery_address" class="input" value="{{ $order->delivery_address }}" @readonly($isInvoiced())>
                    </div>
                </div>
                <div class="form-toolbar">
                    <div></div>
                    <div class="form-toolbar-actions">
                        <button type="button" class="btn" data-order-modal-close>إغلاق</button>
                        @if (! $isInvoiced())
                            <button type="submit" class="btn-main">حفظ التسعير</button>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- مودال التحصيل --}}
    <div class="cmyk-modal" id="orderModal-payments" hidden>
        <div class="cmyk-modal-backdrop" data-order-modal-close></div>
        <div class="cmyk-modal-panel" role="dialog" aria-modal="true">
            <div class="cmyk-modal-head">
                <h2>التحصيل</h2>
                <button type="button" class="btn" data-order-modal-close>إغلاق</button>
            </div>
            <p style="margin: 0 0 var(--space-3); color: var(--muted); font-size: 13px;">{{ $paymentsSummary() }}</p>
            <form method="POST" action="{{ route('admin.orders.payments', $order) }}">
                @csrf
                <div class="grid-2">
                    <div class="field">
                        <label>المبلغ *</label>
                        <input type="number" step="0.01" name="amount" class="input" placeholder="0.00" required>
                    </div>
                    <div class="field">
                        <label>حساب الدفع</label>
                        <select name="cash_account_id" class="input">
                            @foreach ($cashAccounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field" style="grid-column: 1 / -1;">
                        <label>مرجع السند</label>
                        <input type="text" name="reference" class="input" placeholder="اختياري">
                    </div>
                </div>
                <div class="form-toolbar">
                    <div></div>
                    <div class="form-toolbar-actions">
                        <button type="button" class="btn" data-order-modal-close>إلغاء</button>
                        <button type="submit" class="btn-main">تسجيل دفعة</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- مودال البروفة --}}
    <div class="cmyk-modal" id="orderModal-proof" hidden>
        <div class="cmyk-modal-backdrop" data-order-modal-close></div>
        <div class="cmyk-modal-panel" role="dialog" aria-modal="true">
            <div class="cmyk-modal-head">
                <h2>التصميم والبروفة</h2>
                <button type="button" class="btn" data-order-modal-close>إغلاق</button>
            </div>
            <div class="stack" style="margin-bottom: var(--space-3);">
                <div>
                    <strong>ملف العميل:</strong>
                    @if ($order->design_file_path)
                        <a href="{{ asset('storage/' . $order->design_file_path) }}" target="_blank" class="row-link">{{ $order->design_file_name }}</a>
                    @else
                        <span style="color: var(--muted);">لا يوجد ملف</span>
                    @endif
                </div>
                <div>
                    <strong>حالة البروفة:</strong>
                    <span class="badge {{ $proofStatusBadgeClass() }}">{{ $proofStatusLabel() }}</span>
                </div>
                @if ($order->proof_notes)
                    <div><strong>ملاحظات:</strong> {{ $order->proof_notes }}</div>
                @endif
                @if ($order->proof_file_path)
                    <div>
                        <strong>ملف البروفة:</strong>
                        <a href="{{ asset('storage/' . $order->proof_file_path) }}" target="_blank" class="row-link">{{ $order->proof_file_name }}</a>
                        @if ($proofIsImage())
                            <div style="margin-top:10px; border:1px solid var(--border); border-radius:10px; padding:10px; background:var(--subtle); text-align:center;">
                                <a href="{{ asset('storage/' . $order->proof_file_path) }}" target="_blank" title="عرض بالحجم الكامل">
                                    <img
                                        src="{{ asset('storage/' . $order->proof_file_path) }}"
                                        alt="{{ $order->proof_file_name ?? 'معاينة البروفة' }}"
                                        style="max-width:100%; max-height:280px; display:block; margin:0 auto; border-radius:8px; object-fit:contain;"
                                    >
                                </a>
                                <div style="margin-top:6px; font-size:12.5px;">
                                    <a href="{{ asset('storage/' . $order->proof_file_path) }}" target="_blank" class="row-link">عرض بالحجم الكامل</a>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
            <form method="POST" action="{{ route('admin.orders.proof', $order) }}" enctype="multipart/form-data">
                @csrf
                <div class="field">
                    <label>رفع ملف البروفة (صورة أو PDF)</label>
                    <input type="file" name="proof_file" class="input" required>
                </div>
                <div class="field">
                    <label>ملاحظات للعميل</label>
                    <input type="text" name="proof_notes" class="input" placeholder="مراجعة الألوان والمقاس قبل الطباعة">
                </div>
                <div class="form-toolbar">
                    <div></div>
                    <div class="form-toolbar-actions">
                        <button type="button" class="btn" data-order-modal-close>إلغاء</button>
                        <button type="submit" class="btn-main">رفع البروفة</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- مودال التشغيل الخارجي --}}
    <div class="cmyk-modal" id="orderModal-outsource" hidden>
        <div class="cmyk-modal-backdrop" data-order-modal-close></div>
        <div class="cmyk-modal-panel" role="dialog" aria-modal="true">
            <div class="cmyk-modal-head">
                <h2>التشغيل الخارجي</h2>
                <button type="button" class="btn" data-order-modal-close>إغلاق</button>
            </div>
            <form method="POST" action="{{ route('admin.orders.outsource', $order) }}">
                @csrf
                <div class="grid-2">
                    <div class="field">
                        <label>المورد *</label>
                        <select name="supplier_id" class="input" required>
                            @foreach ($outsourceSuppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->name }}{{ $sup->specialty ? ' — '.$sup->specialty : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label>المهمة *</label>
                        <input type="text" name="task_name" class="input" required placeholder="سلوفان / تكسير / قص">
                    </div>
                    <div class="field" style="grid-column: 1 / -1;">
                        <label>التكلفة (ج.م) *</label>
                        <input type="number" step="0.01" name="cost" class="input" required>
                    </div>
                </div>
                <div class="form-toolbar">
                    <div></div>
                    <div class="form-toolbar-actions">
                        <button type="button" class="btn" data-order-modal-close>إلغاء</button>
                        <button type="submit" class="btn-main">إسناد</button>
                    </div>
                </div>
            </form>
            @if ($order->outsourceJobs->count())
                <div class="table-wrap" style="margin-top: var(--space-3);">
                    <table class="data-table">
                        <thead>
                            <tr><th>المورد</th><th>المهمة</th><th>التكلفة</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($order->outsourceJobs as $job)
                                <tr>
                                    <td data-label="المورد">{{ $job->supplier->name }}</td>
                                    <td data-label="المهمة">{{ $job->task_name }}</td>
                                    <td data-label="التكلفة">{{ number_format($job->cost, 2) }} ج.م</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- مودال خامات التشغيل والتكلفة --}}
    <div class="cmyk-modal" id="orderModal-materials" hidden>
        <div class="cmyk-modal-backdrop" data-order-modal-close></div>
        <div class="cmyk-modal-panel" role="dialog" aria-modal="true">
            <div class="cmyk-modal-head">
                <h2>خامات التشغيل وتكلفة الأوردر</h2>
                <button type="button" class="btn" data-order-modal-close>إغلاق</button>
            </div>

            <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:8px; margin-bottom:var(--space-3); padding:10px 12px; background:var(--subtle); border:1px solid var(--border); border-radius:9px; font-size:12.5px;">
                <div><span style="color:var(--muted); display:block;">قيمة الأوردر</span><strong>{{ number_format($order->effectiveTotal(), 2) }} ج.م</strong></div>
                <div><span style="color:var(--muted); display:block;">خامات المخزون</span><strong>{{ number_format($order->materialCostTotal(), 2) }} ج.م</strong></div>
                <div><span style="color:var(--muted); display:block;">التشغيل الخارجي</span><strong>{{ number_format($order->outsourceCostTotal(), 2) }} ج.م</strong></div>
                <div><span style="color:var(--muted); display:block;">صافي الربح التقديري</span><strong style="color:{{ $order->estimatedProfit() >= 0 ? 'var(--emerald)' : 'var(--rose)' }};">{{ number_format($order->estimatedProfit(), 2) }} ج.م</strong></div>
            </div>

            @if (! $isInvoiced())
                <form method="POST" action="{{ route('admin.orders.materials', $order) }}">
                    @csrf
                    <div class="grid-2">
                        <div class="field" style="grid-column: 1 / -1;">
                            <label>الصنف / الخامة *</label>
                            <select name="item_id" class="input" required>
                                @foreach ($stockItems as $stockItem)
                                    <option value="{{ $stockItem->id }}">{{ $stockItem->name }} (متاح: {{ number_format((float) $stockItem->stock_qty, 3) }} · سعر: {{ number_format((float) $stockItem->base_price, 2) }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label>الكمية المصروفة *</label>
                            <input type="number" step="0.001" min="0.001" name="quantity" class="input" required>
                        </div>
                        <div class="field">
                            <label>تكلفة الوحدة (اختياري)</label>
                            <input type="number" step="0.01" min="0" name="unit_cost" class="input" placeholder="تلقائي من سعر الصنف">
                        </div>
                        <div class="field" style="grid-column: 1 / -1;">
                            <label>ملاحظات</label>
                            <input type="text" name="notes" class="input" placeholder="مثال: تشغيل ماكينة 4 لون">
                        </div>
                    </div>
                    <div class="form-toolbar">
                        <div></div>
                        <div class="form-toolbar-actions">
                            <button type="button" class="btn" data-order-modal-close>إلغاء</button>
                            <button type="submit" class="btn-main">صرف وخصم من المخزون</button>
                        </div>
                    </div>
                </form>
            @endif

            @if ($order->materialIssues->count())
                <div class="table-wrap" style="margin-top: var(--space-3);">
                    <table class="data-table">
                        <thead>
                            <tr><th>الصنف</th><th>الكمية</th><th>تكلفة الوحدة</th><th>الإجمالي</th><th>المسؤول</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($order->materialIssues as $issue)
                                <tr>
                                    <td data-label="الصنف">{{ $issue->item?->name ?? '—' }}</td>
                                    <td data-label="الكمية">{{ number_format((float) $issue->quantity, 3) }}</td>
                                    <td data-label="تكلفة الوحدة">{{ number_format((float) $issue->unit_cost, 2) }} ج.م</td>
                                    <td data-label="الإجمالي"><strong>{{ number_format((float) $issue->total_cost, 2) }} ج.م</strong></td>
                                    <td data-label="المسؤول">{{ $issue->user?->name ?? 'النظام' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- مودال أوامر التغيير --}}
    <div class="cmyk-modal" id="orderModal-changes" hidden>
        <div class="cmyk-modal-backdrop" data-order-modal-close></div>
        <div class="cmyk-modal-panel" role="dialog" aria-modal="true">
            <div class="cmyk-modal-head">
                <h2>أوامر التغيير</h2>
                <button type="button" class="btn" data-order-modal-close>إغلاق</button>
            </div>
            @forelse ($order->changeRequests as $cr)
                <div style="border:1px solid var(--border); border-radius:9px; padding:12px; margin-bottom:10px;">
                    <div><strong>{{ $cr->description }}</strong></div>
                    <div style="font-size:12.5px; color:var(--muted); margin-top:4px;">
                        {{ $changeRequestStatusLabel($cr->status) }}
                        · تكلفة إضافية: {{ number_format($cr->extra_cost, 2) }} ج.م
                    </div>
                    @if ($cr->status === 'pending' && ! $isInvoiced())
                        <form method="POST" action="{{ route('admin.orders.change-requests.handle', [$order, $cr]) }}" style="display:flex; gap:8px; margin-top:10px; flex-wrap:wrap; align-items:center;">
                            @csrf
                            <input type="number" step="0.01" name="extra_cost" class="input" style="max-width:150px;" placeholder="التكلفة" required>
                            <button type="submit" name="status" value="approved" class="btn btn-emerald">اعتماد</button>
                            <button type="submit" name="status" value="rejected" class="btn btn-rose">رفض</button>
                        </form>
                    @endif
                </div>
            @empty
                <p style="color:var(--muted); margin:0;">لا توجد أوامر تغيير.</p>
            @endforelse
        </div>
    </div>

    {{-- مودال سجل الحركات --}}
    <div class="cmyk-modal" id="orderModal-audit" hidden>
        <div class="cmyk-modal-backdrop" data-order-modal-close></div>
        <div class="cmyk-modal-panel" role="dialog" aria-modal="true">
            <div class="cmyk-modal-head">
                <h2>سجل الحركات</h2>
                <button type="button" class="btn" data-order-modal-close>إغلاق</button>
            </div>
            <div style="max-height:50vh; overflow-y:auto;">
                @forelse ($order->stageLogs as $log)
                    <div style="font-size:12.5px; padding:8px 0; border-bottom:1px solid var(--border);">
                        <strong>{{ $log->action }}</strong>
                        <span style="color:var(--muted);">({{ $log->from_stage ?? '—' }} ← {{ $log->to_stage }})</span>
                        <div style="color:var(--muted); margin-top:2px;">
                            {{ $log->user?->name ?? 'النظام' }}
                            @if ($log->notes) — {{ $log->notes }} @endif
                        </div>
                    </div>
                @empty
                    <p style="color:var(--muted); margin:0;">لا توجد حركات مسجلة.</p>
                @endforelse
            </div>
        </div>
    </div>

    <style>
        .order-section-tile {
            text-align: right;
            cursor: pointer;
            width: 100%;
            font: inherit;
            color: inherit;
            transition: border-color 0.12s ease, box-shadow 0.12s ease;
        }
        .order-section-tile:hover {
            border-color: var(--cyan);
            box-shadow: 0 8px 22px rgba(2, 132, 199, 0.1);
        }
        .order-section-tile-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 8px;
        }
        .order-section-tile-head strong { font-size: 15px; }
        .order-section-tile p {
            margin: 0;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.5;
        }
    </style>

    <script>
        (function () {
            function closeAll() {
                document.querySelectorAll('.cmyk-modal[id^="orderModal-"]').forEach((m) => {
                    m.hidden = true;
                });
            }

            document.querySelectorAll('[data-order-modal]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const id = btn.getAttribute('data-order-modal');
                    const modal = document.getElementById('orderModal-' + id);
                    if (!modal) return;
                    closeAll();
                    modal.hidden = false;
                    if (window.initSearchableSelects) {
                        window.initSearchableSelects(modal);
                    }
                });
            });

            document.querySelectorAll('[data-order-modal-close]').forEach((el) => {
                el.addEventListener('click', closeAll);
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeAll();
            });
        })();
    </script>
@endsection
