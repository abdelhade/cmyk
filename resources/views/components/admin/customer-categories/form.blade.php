<div class="form-section">
    <div class="grid-2">
        <div class="field">
            <label for="name">اسم الفئة *</label>
            <input type="text" id="name" name="name" class="input" value="{{ old('name', $category->name ?? '') }}" required autofocus placeholder="مثال: جملة / تجزئة / وكيل">
        </div>
    </div>
</div>
