@php
    /** @var \App\Models\Customer|null $customer */
    $isEdit = isset($customer) && $customer;
@endphp

<div class="form-section">
    <div class="grid-2">
        <div class="field">
            <label for="name">اسم العميل *</label>
            <input type="text" id="name" name="name" class="input" value="{{ old('name', $customer->name ?? '') }}" required autofocus>
        </div>
        <div class="field">
            <label for="phone">الهاتف</label>
            <input type="text" id="phone" name="phone" class="input" value="{{ old('phone', $customer->phone ?? '') }}">
        </div>
        <div class="field">
            <label for="tax_number">الرقم الضريبي</label>
            <input type="text" id="tax_number" name="tax_number" class="input" value="{{ old('tax_number', $customer->tax_number ?? '') }}">
        </div>
        <div class="field">
            <label for="payment_terms">شروط الدفع *</label>
            <input type="text" id="payment_terms" name="payment_terms" class="input" value="{{ old('payment_terms', $customer->payment_terms ?? '50% مقدم') }}" required>
        </div>
        <div class="field">
            <label for="price_list_name">قائمة الأسعار *</label>
            <input type="text" id="price_list_name" name="price_list_name" class="input" value="{{ old('price_list_name', $customer->price_list_name ?? 'قياسي') }}" required>
        </div>
        <div class="field">
            <label for="credit_limit">الحد الائتماني (ج.م) *</label>
            <input type="number" step="0.01" id="credit_limit" name="credit_limit" class="input" value="{{ old('credit_limit', $customer->credit_limit ?? 20000) }}" required>
        </div>

        @if (! $isEdit)
            <div class="field">
                <label for="opening_balance">الرصيد الافتتاحي (ج.م) *</label>
                <input type="number" step="0.01" id="opening_balance" name="opening_balance" class="input" value="{{ old('opening_balance', 0) }}" required>
            </div>
        @else
            <div class="field">
                <label>الرصيد الافتتاحي</label>
                <input type="text" class="input" value="{{ number_format((float) $customer->opening_balance, 2) }} ج.م" readonly>
            </div>
        @endif

        <div class="field">
            <label for="portal_username">يوزر البوابة @if($isEdit && $customer->user)(الحالي: {{ $customer->user->username }})@endif</label>
            <input type="text" id="portal_username" name="portal_username" class="input" value="{{ old('portal_username', $customer->user->username ?? '') }}" autocomplete="off" placeholder="اختياري">
        </div>
        <div class="field">
            <label for="portal_password">
                كلمة مرور البوابة
                @if ($isEdit)
                    <span style="color:var(--muted);font-weight:600;">(اتركها فارغة للإبقاء)</span>
                @endif
            </label>
            <input type="password" id="portal_password" name="portal_password" class="input" minlength="4" autocomplete="new-password" placeholder="••••••">
        </div>
    </div>
</div>
