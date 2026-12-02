@extends('layouts.app')

@section('title', 'لوحة الإنتاج Kanban (9 مراحل)')

@section('content')
    <div class="page-head">
        <div>
            <h1>لوحة متابعة مراحل التشغيل الـ 9 (Kanban Board)</h1>
            <p>تحكم كامل في انتقال الأوردرات مع تطبيق البوابة المالية وقفل التعديلات وحساب الهالك</p>
        </div>
        <a href="{{ route('admin.orders.create') }}" class="btn btn-cyan">+ أوردر جديد</a>
    </div>

    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap:12px; align-items:start;">
        @foreach ($stages as $num => $meta)
            @php $colOrders = $ordersByStage->get($num, collect()); @endphp
            <div class="card" style="padding:14px; margin:0; background:#f8fafc;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; padding-bottom:8px; border-bottom:1px solid var(--border);">
                    <div>
                        <strong style="font-size:13.5px;">{{ $num }}. {{ $meta['name'] }}</strong>
                        <div style="font-size:11px; color:var(--muted);">{{ $meta['dept'] }}</div>
                    </div>
                    <span class="badge b-k">{{ $colOrders->count() }}</span>
                </div>

                @forelse ($colOrders as $ord)
                    <div style="background:#fff; border:1px solid var(--border); border-radius:10px; padding:11px; margin-bottom:9px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                            <a href="{{ route('admin.orders.show', $ord) }}" style="font-weight:800; color:var(--cyan); text-decoration:none;">{{ $ord->order_number }}</a>
                            <span class="badge b-c">{{ $ord->activityLabel() }}</span>
                        </div>
                        <div style="font-weight:700; font-size:13px;">{{ $ord->title }}</div>
                        <div style="font-size:12px; color:var(--muted); margin:3px 0 6px;">{{ $ord->customer->name }} · {{ number_format($ord->effectiveTotal(), 2) }} ج.م</div>

                        @if (isset($blockedReasons[$ord->id]))
                            <div class="badge b-r" style="display:block; border-radius:7px; margin-bottom:6px; white-space:normal;">
                                محجوب مالياً (4←5)
                            </div>
                        @elseif ($ord->specs_locked)
                            <span class="badge b-g" style="margin-bottom:6px;">مواصفات مقفولة · هالك {{ $ord->wastage_percent }}%</span>
                        @endif

                        @if ($ord->outsourceJobs->count() > 0)
                            <div style="font-size:11.5px; color:var(--magenta); font-weight:700;">
                                Outsource: {{ $ord->outsourceJobs->first()->task_name }}
                            </div>
                        @endif

                        <div style="display:flex; gap:6px; margin-top:8px; flex-wrap:wrap;">
                            <a href="{{ route('admin.orders.show', $ord) }}" class="btn" style="padding:4px 9px; font-size:11.5px;">التفاصيل</a>
                            @if ($num < 9 && $num !== 4)
                                <form method="POST" action="{{ route('admin.orders.transition', $ord) }}" style="margin:0;">
                                    @csrf
                                    <input type="hidden" name="target_stage" value="{{ $num + 1 }}">
                                    <button type="submit" class="btn btn-primary" style="padding:4px 9px; font-size:11.5px;">نقل لـ {{ $num + 1 }} ◄</button>
                                </form>
                            @elseif ($num === 4 && $ord->proof_status === 'approved')
                                <form method="POST" action="{{ route('admin.orders.transition', $ord) }}" style="margin:0;">
                                    @csrf
                                    <input type="hidden" name="target_stage" value="5">
                                    <button type="submit" class="btn btn-emerald" style="padding:4px 9px; font-size:11.5px;">بدء التشغيل (5) ◄</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div style="text-align:center; font-size:12px; color:var(--muted); padding:12px 0;">لا توجد طلبات</div>
                @endforelse
            </div>
        @endforeach
    </div>
@endsection
