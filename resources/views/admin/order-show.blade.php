@extends('layouts.app')

@section('title', 'إدارة الأوردر ' . $order->order_number)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $order->order_number }} — {{ $order->title }}</h1>
            <p>
                العميل: <a href="{{ route('admin.customers.show', $order->customer) }}"><strong>{{ $order->customer->name }}</strong></a>
                · الرصيد الحالي: {{ number_format($customerBalance, 2) }} / الحد: {{ number_format($order->customer->credit_limit, 2) }} ج.م
            </p>
        </div>
        <a href="{{ route('admin.kanban') }}" class="btn">لوحة Kanban</a>
    </div>

    <div class="card">
        <h3>المرحلة الحالية: {{ $order->stage }}. {{ $order->stageName() }} ({{ $order->stageDept() }})</h3>
        <div class="stages-bar">
            @foreach (\App\Models\Order::STAGES as $num => $meta)
                <div class="st-pill {{ $order->stage > $num ? 'done' : ($order->stage === $num ? 'now' : '') }}">
                    {{ $num }}. {{ $meta['name'] }}
                </div>
            @endforeach
        </div>

        @if ((int) $order->stage === 4 && ! $gate['allowed'])
            <div class="alert alert-error" style="margin-top:12px;">
                <strong>بوابة التشغيل المالي (4 ← 5):</strong> {{ $gate['reason'] }}
                @if (auth()->user()->isAdmin())
                    <form method="POST" action="{{ route('admin.orders.credit-exception', $order) }}" style="display:inline-block; margin-right:10px;">
                        @csrf
                        <button type="submit" class="btn btn-primary">منح استثناء إداري</button>
                    </form>
                @endif
            </div>
        @endif

        <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:12px;">
            @if ($order->stage < 9)
                <form method="POST" action="{{ route('admin.orders.transition', $order) }}">
                    @csrf
                    <input type="hidden" name="target_stage" value="{{ $order->stage + 1 }}">
                    <button type="submit" class="btn btn-emerald">
                        نقل للمرحلة التالية ({{ $order->stage + 1 }}. {{ \App\Models\Order::STAGES[$order->stage + 1]['name'] }}) ◄
                    </button>
                </form>
            @endif
            @if ($order->invoice_number)
                <span class="badge b-g" style="padding:8px 14px;">مفوتر برقم: {{ $order->invoice_number }}</span>
            @endif
        </div>
    </div>

    <div class="grid-2">
        <!-- Pricing & Deposit -->
        <div class="card">
            <h3>التسعير والدفعة المقدمة والهالك</h3>
            <form method="POST" action="{{ route('admin.orders.pricing', $order) }}">
                @csrf
                <div class="grid-2">
                    <div class="field">
                        <label>السعر النهائي (ج.م)</label>
                        <input type="number" step="0.01" name="final_price" class="input" value="{{ $order->final_price }}">
                    </div>
                    <div class="field">
                        <label>الدفعة المقدمة المطلوبة</label>
                        <input type="number" step="0.01" name="required_down_payment" class="input" value="{{ $order->required_down_payment }}">
                    </div>
                    <div class="field">
                        <label>نسبة الهالك المعياري (%)</label>
                        <input type="number" step="0.01" name="wastage_percent" class="input" value="{{ $order->wastage_percent }}">
                    </div>
                    <div class="field">
                        <label>عنوان التسليم / التركيب</label>
                        <input type="text" name="delivery_address" class="input" value="{{ $order->delivery_address }}">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">تحديث التسعير</button>
            </form>

            <hr style="border:none; border-top:1px solid var(--border); margin:16px 0;">
            <h3>تسجيل دفعة / تحصيل على الأوردر</h3>
            <p style="font-size:12.5px; color:var(--muted); margin-top:0;">المدفوع حتى الآن: <strong>{{ number_format($order->down_payment_paid, 2) }} ج.م</strong></p>
            <form method="POST" action="{{ route('admin.orders.payments', $order) }}" style="display:flex; gap:8px; flex-wrap:wrap;">
                @csrf
                <input type="number" step="0.01" name="amount" class="input" style="max-width:120px;" placeholder="المبلغ" required>
                <select name="cash_account_id" class="input" style="max-width:190px;">
                    @foreach ($cashAccounts as $acc)
                        <option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="reference" class="input" style="max-width:130px;" placeholder="مرجع السند">
                <button type="submit" class="btn btn-cyan">تسجيل دفعة</button>
            </form>
        </div>

        <!-- Design & Proof Upload -->
        <div class="card">
            <h3>ملفات التصميم ورفع البروفة (Pre-Press)</h3>
            <p>
                <strong>ملف العميل:</strong>
                @if ($order->design_file_path)
                    <a href="{{ asset('storage/' . $order->design_file_path) }}" target="_blank">{{ $order->design_file_name }}</a>
                @else
                    لا يوجد ملف مرفق
                @endif
            </p>
            <p><strong>حالة البروفة:</strong> <span class="badge b-y">{{ $order->proof_status }}</span></p>
            @if ($order->proof_notes)
                <p><strong>ملاحظات:</strong> {{ $order->proof_notes }}</p>
            @endif
            @if ($order->proof_file_path)
                <p><strong>ملف البروفة الحالي:</strong> <a href="{{ asset('storage/' . $order->proof_file_path) }}" target="_blank">{{ $order->proof_file_name }}</a></p>
            @endif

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
                <button type="submit" class="btn btn-cyan">رفع البروفة وإرسالها للاعتماد</button>
            </form>
        </div>
    </div>

    <div class="grid-2">
        <!-- Outsource -->
        <div class="card">
            <h3>التشغيل الخارجي (Outsource)</h3>
            <form method="POST" action="{{ route('admin.orders.outsource', $order) }}" class="grid-2" style="margin-bottom:12px;">
                @csrf
                <div class="field" style="margin:0;">
                    <label>مورد الخدمة الخارجية</label>
                    <select name="supplier_id" class="input" required>
                        @foreach ($outsourceSuppliers as $sup)
                            <option value="{{ $sup->id }}">{{ $sup->name }} ({{ $sup->specialty }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="field" style="margin:0;">
                    <label>المهمة (تكسير / سلوفان / قص...)</label>
                    <input type="text" name="task_name" class="input" required placeholder="سلوفان مط وتكسير">
                </div>
                <div class="field" style="margin:0;">
                    <label>التكلفة (ج.م)</label>
                    <input type="number" step="0.01" name="cost" class="input" required>
                </div>
                <div style="display:flex; align-items:flex-end;">
                    <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">إسناد لمورد خارجي</button>
                </div>
            </form>

            @if ($order->outsourceJobs->count())
                <table>
                    <thead><tr><th>المورد</th><th>المهمة</th><th>التكلفة</th></tr></thead>
                    <tbody>
                        @foreach ($order->outsourceJobs as $job)
                            <tr>
                                <td>{{ $job->supplier->name }}</td>
                                <td>{{ $job->task_name }}</td>
                                <td>{{ number_format($job->cost, 2) }} ج.م</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <!-- Change Requests & Audit Log -->
        <div class="card">
            <h3>أوامر التغيير (Change Requests)</h3>
            @forelse ($order->changeRequests as $cr)
                <div style="border:1px solid var(--border); border-radius:9px; padding:10px; margin-bottom:8px;">
                    <div><strong>{{ $cr->description }}</strong></div>
                    <div style="font-size:12px; color:var(--muted);">الحالة: {{ $cr->status }} · التكلفة الإضافية: {{ number_format($cr->extra_cost, 2) }} ج.م</div>
                    @if ($cr->status === 'pending')
                        <form method="POST" action="{{ route('admin.orders.change-requests.handle', [$order, $cr]) }}" style="display:flex; gap:6px; margin-top:6px; flex-wrap:wrap;">
                            @csrf
                            <input type="number" step="0.01" name="extra_cost" class="input" style="max-width:130px;" placeholder="التكلفة الإضافية" required>
                            <button type="submit" name="status" value="approved" class="btn btn-emerald">اعتماد</button>
                            <button type="submit" name="status" value="rejected" class="btn btn-rose">رفض</button>
                        </form>
                    @endif
                </div>
            @empty
                <p style="color:var(--muted); margin-top:0;">لا توجد أوامر تغيير مسجلة.</p>
            @endforelse

            <h3 style="margin-top:16px;">سجل الحركات (Audit Log)</h3>
            <div style="max-height:200px; overflow-y:auto;">
                @foreach ($order->stageLogs as $log)
                    <div style="font-size:12.5px; padding:5px 0; border-bottom:1px solid var(--border);">
                        <strong>{{ $log->action }}</strong> ({{ $log->from_stage ?? '—' }} ← {{ $log->to_stage }})
                        بواسطة {{ $log->user?->name ?? 'النظام' }}
                        @if($log->notes) — {{ $log->notes }} @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
