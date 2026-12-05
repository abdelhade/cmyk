@php
    /** @var \App\Models\ItemGroup|null $group */
@endphp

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
        <div class="field">
            <label for="activity_type">نوع النشاط *</label>
            <select id="activity_type" name="activity_type" class="input" required>
                @foreach (['offset' => 'أوفست', 'screen' => 'سلك سكرين', 'signage' => 'يفط ولافتات', 'digital' => 'طباعة ديجيتال', 'raw_material' => 'خامات تشغيل'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('activity_type', $group->activity_type ?? 'offset') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>
