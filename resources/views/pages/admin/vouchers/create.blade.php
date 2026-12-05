@extends('layouts.app')

@section('title', $isReceipt ? 'سند قبض' : 'سند دفع')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $isReceipt ? 'سند قبض' : 'سند دفع' }}</h1>
            <p>{{ $isReceipt ? 'تحصيل إلى صندوق أو بنك' : 'صرف من صندوق أو بنك' }}</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.vouchers.index') }}" class="btn">رجوع للسندات</a>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.vouchers.store') }}">
            @csrf
            <input type="hidden" name="voucher_type" value="{{ $voucherType }}">
            <div class="form-toolbar">
                <h2>بيانات السند</h2>
                <div class="form-toolbar-actions">
                    <a href="{{ route('admin.vouchers.index') }}" class="btn">إلغاء</a>
                    <button type="submit" class="btn-main">حفظ</button>
                </div>
            </div>
            <div class="form-section">
                <div class="grid-2">
                    <div class="field">
                        <label for="cash_account_id">الصندوق / البنك *</label>
                        <select id="cash_account_id" name="cash_account_id" class="input" required>
                            @foreach ($cashAccounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="counter_account_id">{{ $isReceipt ? 'حساب الإيراد' : 'حساب المصروف' }} *</label>
                        <select
                            id="counter_account_id"
                            name="counter_account_id"
                            class="input"
                            data-account-types="{{ $isReceipt ? 'revenue' : 'expense' }}"
                            required
                        >
                            @foreach ($counterAccounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="amount">المبلغ *</label>
                        <input type="number" step="0.01" id="amount" name="amount" class="input" required>
                    </div>
                    <div class="field">
                        <label for="reference">المرجع</label>
                        <input type="text" id="reference" name="reference" class="input">
                    </div>
                    <div class="field" style="grid-column:1/-1;">
                        <label for="description">البيان *</label>
                        <input type="text" id="description" name="description" class="input" required>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
