@extends('layouts.app')

@section('title', 'المخزون — الأنشطة')

@section('content')
    <div class="page-head">
        <div>
            <h1>المخزون</h1>
            <p>اختر النشاط لعرض أصنافه وإدارتها</p>
        </div>
        <div class="page-head-actions">
            @if(auth()->user()->hasPermission('items.create'))
                <a href="{{ route('admin.activities.create') }}" class="btn-add" title="إضافة نشاط جديد" aria-label="إضافة نشاط جديد">+</a>
            @endif
        </div>
    </div>

    <div class="activity-grid">
        @forelse ($activities as $activity)
            <a href="{{ route('admin.activities.show', $activity) }}"
               class="activity-card {{ $activity->is_active ? '' : 'activity-card--inactive' }}">
                <div class="activity-card__body">
                    <div class="activity-card__name">{{ $activity->name }}</div>
                    @if ($activity->description)
                        <div class="activity-card__desc">{{ $activity->description }}</div>
                    @endif
                    <div class="activity-card__meta">
                        <span>{{ $activity->items_count }} صنف</span>
                        <span>{{ $activity->groups_count }} مجموعة</span>
                    </div>
                </div>
                <div class="activity-card__arrow">←</div>
            </a>
        @empty
            <div class="empty-state">
                <p>لا توجد أنشطة بعد.</p>
                @if(auth()->user()->hasPermission('items.create'))
                    <a href="{{ route('admin.activities.create') }}" class="btn-main">إضافة أول نشاط</a>
                @endif
            </div>
        @endforelse
    </div>

    <style>
        .activity-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 16px;
        }
        .activity-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 20px 22px;
            text-decoration: none;
            color: var(--text);
            box-shadow: 0 1px 3px rgba(15,23,42,0.05);
            transition: box-shadow 0.18s ease, transform 0.18s ease, border-color 0.18s ease;
        }
        .activity-card:hover {
            box-shadow: 0 8px 24px rgba(2,132,199,0.13);
            border-color: var(--cyan);
            transform: translateY(-2px);
        }
        .activity-card--inactive { opacity: 0.55; }
        .activity-card__name { font-size: 16px; font-weight: 800; margin-bottom: 4px; }
        .activity-card__desc { font-size: 12.5px; color: var(--muted); margin-bottom: 10px; line-height: 1.5; }
        .activity-card__meta { display: flex; gap: 12px; font-size: 12px; color: var(--muted); font-weight: 700; }
        .activity-card__meta span { background: var(--subtle); border: 1px solid var(--border); border-radius: 999px; padding: 2px 10px; }
        .activity-card__arrow { font-size: 20px; color: var(--cyan); flex-shrink: 0; }
        .empty-state { grid-column: 1/-1; text-align: center; padding: 48px; color: var(--muted); }
    </style>
@endsection
