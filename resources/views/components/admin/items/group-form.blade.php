<div class="form-section">
    <div class="grid-2">
        <div class="field">
            <label for="name">اسم المجموعة *</label>
            <input type="text" id="name" name="name" class="input" value="{{ old('name', $group->name ?? '') }}" required autofocus placeholder="مثال: مطبوعات ورقية">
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
        @php
            $selectedActivityId = (string) old(
                'activity_type_id',
                $group?->activity_type_id
                    ?? ($group?->activity_type ? $activityTypes->firstWhere('slug', $group->activity_type)?->id : null)
                    ?? request()->query('activity_type_id')
                    ?? $activityTypes->firstWhere('slug', 'offset')?->id
                    ?? $activityTypes->first()?->id
            );
        @endphp
        <div class="field">
            <label for="activity_type_id">نوع النشاط *</label>
            <select id="activity_type_id" name="activity_type_id" class="input" required>
                @foreach ($activityTypes as $activityType)
                    <option value="{{ $activityType->id }}" @selected($selectedActivityId === (string) $activityType->id)>{{ $activityType->name }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>
