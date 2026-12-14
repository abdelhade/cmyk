@php /** @var \App\Models\ActivityType|null $activity */ @endphp

<div class="form-section">
    <div class="grid-2">
        <div class="field">
            <label for="name">اسم النشاط *</label>
            <input type="text" id="name" name="name" class="input"
                   value="{{ old('name', $activity->name ?? '') }}"
                   required autofocus placeholder="مثال: طباعة ديجيتال">
        </div>
        <div class="field">
            <label for="slug">
                المعرّف (Slug) *
                <span style="font-weight:400;color:var(--muted);font-size:11.5px;">— حروف إنجليزية صغيرة وأرقام وشرطة سفلية فقط</span>
            </label>
            <input type="text" id="slug" name="slug" class="input"
                   value="{{ old('slug', $activity->slug ?? '') }}"
                   required placeholder="مثال: digital_print"
                   pattern="[a-z0-9_]+" dir="ltr">
        </div>
        <div class="field" style="grid-column:1/-1;">
            <label for="description">وصف النشاط</label>
            <input type="text" id="description" name="description" class="input"
                   value="{{ old('description', $activity->description ?? '') }}"
                   placeholder="وصف مختصر يظهر في بطاقة النشاط">
        </div>
        <div class="field">
            <label for="sort_order">ترتيب العرض</label>
            <input type="number" id="sort_order" name="sort_order" class="input" min="0"
                   value="{{ old('sort_order', $activity->sort_order ?? 0) }}">
        </div>
        <div class="field">
            <label>الحالة</label>
            <label style="display:inline-flex;align-items:center;gap:8px;min-height:38px;font-weight:700;margin:0;">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1"
                       @checked((string) old('is_active', isset($activity) && $activity ? ($activity->is_active ? '1' : '0') : '1') === '1')>
                نشط
            </label>
        </div>
    </div>
</div>
