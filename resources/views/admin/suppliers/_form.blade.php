<div class="form-section">
    <div class="grid-2">
        <div class="field">
            <label for="name">اسم المورد *</label>
            <input type="text" id="name" name="name" class="input" value="{{ old('name', $supplier->name ?? '') }}" required autofocus>
        </div>
        <div class="field">
            <label for="type">نوع المورد *</label>
            <select id="type" name="type" class="input" required>
                <option value="material" @selected(old('type', $supplier->type ?? 'material') === 'material')>مورد خامات (ورق / أحبار / يفط)</option>
                <option value="outsource" @selected(old('type', $supplier->type ?? '') === 'outsource')>تشغيل خارجي (تكسير / سلوفان / قص...)</option>
            </select>
        </div>
        <div class="field">
            <label for="phone">الهاتف</label>
            <input type="text" id="phone" name="phone" class="input" value="{{ old('phone', $supplier->phone ?? '') }}">
        </div>
        <div class="field">
            <label for="specialty">التخصص</label>
            <input type="text" id="specialty" name="specialty" class="input" value="{{ old('specialty', $supplier->specialty ?? '') }}" placeholder="ورق كوشيه / تكسير وسلوفان">
        </div>
    </div>
</div>
