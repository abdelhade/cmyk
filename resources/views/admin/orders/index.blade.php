@extends('layouts.app')

@section('title', 'الطلبات')

@section('content')
    @php
        $sortUrl = function (string $column) use ($filters) {
            $nextDir = ($filters['sort'] === $column && $filters['dir'] === 'asc') ? 'desc' : 'asc';

            return route('admin.orders.index', array_filter([
                'q' => $filters['q'] ?: null,
                'stage' => $filters['stage'] ?: null,
                'activity_type' => $filters['activity_type'] ?: null,
                'sort' => $column,
                'dir' => $nextDir,
            ]));
        };
    @endphp

    <div class="page-head">
        <div>
            <h1>الطلبات</h1>
            <p>أوردرات التشغيل والطباعة</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.kanban') }}" class="btn">Kanban</a>
            <a href="{{ route('admin.orders.create') }}" class="btn-add" title="طلب جديد" aria-label="طلب جديد">+</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.orders.index') }}" class="filters-bar">
        <div class="field field-grow">
            <label for="q">بحث</label>
            <input type="search" id="q" name="q" class="input" value="{{ $filters['q'] }}" placeholder="رقم / عنوان / عميل">
        </div>
        <div class="field">
            <label for="stage">المرحلة</label>
            <select id="stage" name="stage" class="input">
                <option value="">الكل</option>
                @foreach ($stages as $num => $meta)
                    <option value="{{ $num }}" @selected($filters['stage'] == $num)>{{ $num }}. {{ $meta['name'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="activity_type">النشاط</label>
            <select id="activity_type" name="activity_type" class="input">
                <option value="">الكل</option>
                @foreach (['offset' => 'أوفست', 'screen' => 'سكرين', 'signage' => 'يفط', 'digital' => 'ديجيتال'] as $value => $label)
                    <option value="{{ $value }}" @selected($filters['activity_type'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
        <input type="hidden" name="dir" value="{{ $filters['dir'] }}">
        <div class="filters-actions">
            <button type="submit" class="btn btn-primary">تطبيق</button>
            <a href="{{ route('admin.orders.index') }}" class="btn">مسح</a>
        </div>
    </form>

    <div class="card" style="padding-top: var(--space-3);">
        <h3 style="margin:0 0 var(--space-3);">القائمة ({{ $orders->total() }})</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="{{ $filters['sort'] === 'order_number' ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('order_number') }}">الرقم <span class="sort-ind">{{ $filters['sort'] === 'order_number' ? ($filters['dir'] === 'asc' ? '▲' : '▼') : '↕' }}</span></a>
                        </th>
                        <th>العميل</th>
                        <th class="{{ $filters['sort'] === 'title' ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('title') }}">العنوان <span class="sort-ind">{{ $filters['sort'] === 'title' ? ($filters['dir'] === 'asc' ? '▲' : '▼') : '↕' }}</span></a>
                        </th>
                        <th>النشاط</th>
                        <th class="{{ $filters['sort'] === 'stage' ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('stage') }}">المرحلة <span class="sort-ind">{{ $filters['sort'] === 'stage' ? ($filters['dir'] === 'asc' ? '▲' : '▼') : '↕' }}</span></a>
                        </th>
                        <th>الإجمالي</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td data-label="الرقم"><a href="{{ route('admin.orders.show', $order) }}" class="row-link">{{ $order->order_number }}</a></td>
                            <td data-label="العميل">{{ $order->customer?->name ?? '—' }}</td>
                            <td data-label="العنوان">{{ $order->title }}</td>
                            <td data-label="النشاط">{{ $order->activityLabel() }}</td>
                            <td data-label="المرحلة"><span class="badge b-c">{{ $order->stage }}. {{ $order->stageLabel() }}</span></td>
                            <td data-label="الإجمالي">{{ number_format($order->effectiveTotal(), 2) }} ج.م</td>
                            <td class="td-actions" data-label=""><a href="{{ route('admin.orders.show', $order) }}" class="btn">عرض</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="text-align:center;padding:28px;color:var(--muted);">لا توجد طلبات.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:var(--space-3);">{{ $orders->links() }}</div>
    </div>
@endsection
