@php
    /** @var \App\Models\ItemGroup|null $group */
    $activities = \App\Models\ActivityType::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
@endphp

<div class="form-section">
    <div class="grid-2">
        <div class="field">
            <label for="name">اسم المجموعة *</label>
            <input type="text" id="name" name="name" class="input" value="{{ old('name', $group->name ?? '') }}" required autofocus placeholder="مثال: مطبوعات ورقية">
        </div>
        <div class="field">
            <label for="activity_type_id">النشاط *</label>
            <select id="activity_type_id" name="activity_type_id" class="input" required>
                <option value="">— اختر النشاط —</option>
                @foreach ($activities as $at)
                    <option value="{{ $at->id }}" @selected((string) old('activity_type_id', $group->activity_type_id ?? '') === (string) $at->id)>
                        {{ $at->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="parent_id">المجموعة الأب (اختياري)</label>
            <select id="parent_id" name="parent_id" class="input">
                <option value="">— مجموعة رئيسية —</option>
                @foreach ($groups as $g)
                    <option value="{{ $g->id }}" @selected((string) old('parent_id', $group->parent_id ?? '') === (string) $g->id)>
                        {{ $g->parent ? $g->parent->name.' ← ' : '' }}{{ $g->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
</div>
