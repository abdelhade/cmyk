@extends('layouts.app')

@section('title', $activity->name . ' — الأصناف')

@section('content')
    @php
        $sortUrl = function (string $column) use ($filters, $activity) {
            $nextDir = ($filters['sort'] === $column && $filters['dir'] === 'asc') ? 'desc' : 'asc';
            return route('admin.activities.show', array_filter([
                'activity' => $activity->id,
                'q'            => $filters['q'] ?: null,
                'pricing_mode' => $filters['pricing_mode'] ?: null,
                'group_id'     => $filters['group_id'] ?: null,
                'status'       => $filters['status'] ?: null,
                'sort'         => $column,
                'dir'          => $nextDir,
            ]));
        };
    @endphp

    <div class="page-head">
        <div>
            <h1>{{ $activity->name }}</h1>
            <p>
                <a href="{{ route('admin.activities.index') }}" style="color:var(--muted);text-decoration:none;">المخزون</a>
                ← أصناف النشاط
                @if ($activity->description)
                    &nbsp;·&nbsp; {{ $activity->description }}
                @endif
            </p>
        </div>
        <div class="page-head-actions">
            @if(auth()->user()->hasPermission('items.create'))
                <a href="{{ route('admin.activities.edit', $activity) }}" class="btn btn-icon" title="تعديل النشاط" aria-label="تعديل النشاط">
                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                </a>
                <a href="{{ route('admin.items.create') }}?activity_type_id={{ $activity->id }}" class="btn-add" title="إضافة صنف" aria-label="إضافة صنف">+</a>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('admin.activities.show', $activity) }}" class="filters-bar">
        <div class="field field-grow">
            <label for="q">بحث</label>
            <input type="search" id="q" name="q" class="input" value="{{ $filters['q'] }}" placeholder="اسم الصنف">
        </div>
        <div class="field">
            <label for="group_id">المجموعة</label>
            <select id="group_id" name="group_id" class="input">
                <option value="">الكل</option>
                @foreach ($groups as $g)
                    <option value="{{ $g->id }}" @selected($filters['group_id'] == $g->id)>
                        {{ $g->parent ? $g->parent->name.' ← ' : '' }}{{ $g->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="pricing_mode">التسعير</label>
            <select id="pricing_mode" name="pricing_mode" class="input">
                <option value="">الكل</option>
                @foreach (['fixed' => 'ثابت', 'per_sqm' => 'م²', 'tiered' => 'شرائح'] as $value => $label)
                    <option value="{{ $value }}" @selected($filters['pricing_mode'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="status">الحالة</label>
            <select id="status" name="status" class="input">
                <option value="">الكل</option>
                <option value="active" @selected($filters['status'] === 'active')>نشط</option>
                <option value="inactive" @selected($filters['status'] === 'inactive')>معطّل</option>
            </select>
        </div>
        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
        <input type="hidden" name="dir" value="{{ $filters['dir'] }}">
        <div class="filters-actions">
            <button type="submit" class="btn btn-primary">تطبيق</button>
            <a href="{{ route('admin.activities.show', $activity) }}" class="btn">مسح</a>
        </div>
    </form>

    <div class="card" style="padding-top:var(--space-3);padding-bottom:var(--space-2);">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:var(--space-3);">
            <h3 style="margin:0;">الأصناف ({{ $items->count() }})</h3>
            @if(auth()->user()->hasPermission('item_groups.view'))
                <a href="{{ route('admin.groups.index') }}?activity_type={{ $activity->slug }}" class="btn" style="font-size:12.5px;">
                    مجموعات هذا النشاط
                </a>
            @endif
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>المجموعة</th>
                        <th class="{{ $filters['sort'] === 'name' ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('name') }}">الصنف <span class="sort-ind">{{ $filters['sort'] === 'name' ? ($filters['dir'] === 'asc' ? '▲' : '▼') : '↕' }}</span></a>
                        </th>
                        <th class="{{ $filters['sort'] === 'pricing_mode' ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('pricing_mode') }}">التسعير <span class="sort-ind">{{ $filters['sort'] === 'pricing_mode' ? ($filters['dir'] === 'asc' ? '▲' : '▼') : '↕' }}</span></a>
                        </th>
                        <th class="{{ $filters['sort'] === 'base_price' ? 'is-sorted' : '' }}">
                            <a href="{{ $sortUrl('base_price') }}">السعر <span class="sort-ind">{{ $filters['sort'] === 'base_price' ? ($filters['dir'] === 'asc' ? '▲' : '▼') : '↕' }}</span></a>
                        </th>
                        <th>الهالك</th>
                        <th>المخزون</th>
                        <th>الحالة</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td data-label="المجموعة">{{ $item->group->parent ? $item->group->parent->name.' ← ' : '' }}{{ $item->group->name }}</td>
                            <td data-label="الصنف">
                                <a href="{{ route('admin.items.edit', $item) }}" class="row-link">{{ $item->name }}</a>
                                @if ($item->description)
                                    <div style="font-size:11.5px;color:var(--muted);font-weight:400;margin-top:2px;">{{ $item->description }}</div>
                                @endif
                            </td>
                            <td data-label="التسعير"><span class="badge b-c">{{ $item->pricingModeLabel() }}</span></td>
                            <td data-label="السعر">{{ number_format($item->base_price, 2) }} ج.م</td>
                            <td data-label="الهالك">{{ $item->default_wastage_percent }}%</td>
                            <td data-label="المخزون">{{ number_format($item->stock_qty, 2) }}</td>
                            <td data-label="الحالة">
                                @if ($item->is_active)
                                    <span class="badge b-g">نشط</span>
                                @else
                                    <span class="badge b-r">معطّل</span>
                                @endif
                            </td>
                            <td class="td-actions" data-label="">
                                <a href="{{ route('admin.items.edit', $item) }}" class="btn btn-icon btn-primary" title="تعديل" aria-label="تعديل">
                                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align:center;padding:28px;color:var(--muted);">
                                لا توجد أصناف في هذا النشاط.
                                @if(auth()->user()->hasPermission('items.create'))
                                    <a href="{{ route('admin.items.create') }}?activity_type_id={{ $activity->id }}" class="btn btn-primary" style="margin-right:12px;">إضافة صنف</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
