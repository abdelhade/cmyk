@extends('layouts.app')

@section('title', 'تحويل جديد')

@section('content')
    <div class="page-head">
        <div>
            <h1>تحويل بين الصناديق / البنوك</h1>
            <p>من حساب إلى حساب نقدي آخر</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.transfers.index') }}" class="btn">رجوع للتحويلات</a>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.vouchers.store') }}">
            @csrf
            <input type="hidden" name="voucher_type" value="transfer">
            <div class="form-toolbar">
                <h2>بيانات التحويل</h2>
                <div class="form-toolbar-actions">
                    <a href="{{ route('admin.transfers.index') }}" class="btn">إلغاء</a>
                    <button type="submit" class="btn-main">حفظ</button>
                </div>
            </div>
            <div class="form-section">
                <div class="grid-2">
                    <div class="field">
                        <label for="counter_account_id">من (المصدر) *</label>
                        <select id="counter_account_id" name="counter_account_id" class="input" data-account-types="cashbox,bank" required>
                            @foreach ($cashAccounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="cash_account_id">إلى (الوجهة) *</label>
                        <select id="cash_account_id" name="cash_account_id" class="input" data-account-types="cashbox,bank" required>
                            @foreach ($cashAccounts as $acc)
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
                        <input type="text" id="reference" name="reference" class="input" value="TRANSFER-{{ time() }}">
                    </div>
                    <div class="field" style="grid-column:1/-1;">
                        <label for="description">البيان *</label>
                        <input type="text" id="description" name="description" class="input" value="تحويل بين الصناديق/البنوك" required>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
