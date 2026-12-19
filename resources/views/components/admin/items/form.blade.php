<div class="form-section">
    <div class="grid-2">
        <div class="field">
            <label for="item_group_id">المجموعة *</label>
            <select id="item_group_id" name="item_group_id" class="input" required>
                @foreach ($groups as $g)
                    <option value="{{ $g->id }}" @selected((string) old('item_group_id', $item->item_group_id ?? '') === (string) $g->id)>
                        {{ $g->parent ? $g->parent->name.' ← ' : '' }}{{ $g->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="name">اسم الصنف *</label>
            <input type="text" id="name" name="name" class="input" value="{{ old('name', $item->name ?? '') }}" required autofocus>
        </div>
        @php
            $selectedActivityId = (string) old(
                'activity_type_id',
                $item?->activity_type_id
                    ?? ($item?->activity_type ? $activityTypes->firstWhere('slug', $item->activity_type)?->id : null)
                    ?? request()->query('activity_type_id')
                    ?? $activityTypes->firstWhere('slug', 'offset')?->id
                    ?? $activityTypes->first()?->id
            );
        @endphp
        <div class="field">
            <label for="activity_type_id">النشاط *</label>
            <select id="activity_type_id" name="activity_type_id" class="input" required>
                @foreach ($activityTypes as $activityType)
                    <option value="{{ $activityType->id }}" @selected($selectedActivityId === (string) $activityType->id)>{{ $activityType->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="pricing_mode">آلية التسعير *</label>
            <select id="pricing_mode" name="pricing_mode" class="input" required>
                @foreach (['fixed' => 'ثابت', 'per_sqm' => 'بالمتر المربع', 'tiered' => 'شرائح كمية'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('pricing_mode', $item->pricing_mode ?? 'fixed') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="base_price">السعر الأساسي (ج.م) *</label>
            <input type="number" step="0.01" id="base_price" name="base_price" class="input" value="{{ old('base_price', $item->base_price ?? '') }}" required>
        </div>
        <div class="field">
            <label for="default_wastage_percent">نسبة الهالك الافتراضية (%)</label>
            <input type="number" step="0.01" id="default_wastage_percent" name="default_wastage_percent" class="input" value="{{ old('default_wastage_percent', $item->default_wastage_percent ?? 5) }}">
        </div>
        <div class="field">
            <label for="description">الوصف</label>
            <input type="text" id="description" name="description" class="input" value="{{ old('description', $item->description ?? '') }}">
        </div>
        <div class="field">
            <label>الحالة</label>
            <label style="display:inline-flex;align-items:center;gap:8px;min-height:38px;font-weight:700;margin:0;">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked((string) old('is_active', $isEdit ? ($item->is_active ? '1' : '0') : '1') === '1')>
                نشط
            </label>
        </div>
    </div>
</div>
