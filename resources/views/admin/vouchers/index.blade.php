@extends('layouts.app')

@section('title', 'السندات')

@section('content')
    <div class="page-head">
        <div>
            <h1>السندات</h1>
            <p>سندات القبض والدفع</p>
        </div>
        <div class="page-head-actions">
            <a href="{{ route('admin.vouchers.create', ['mode' => 'receipt']) }}" class="btn">قبض</a>
            <a href="{{ route('admin.vouchers.create', ['mode' => 'payment']) }}" class="btn-add" title="سند دفع" aria-label="سند دفع">+</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.vouchers.index') }}" class="filters-bar">
        <div class="field field-grow">
            <label for="q">بحث</label>
            <input type="search" id="q" name="q" class="input" value="{{ $filters['q'] }}" placeholder="رقم / مرجع / بيان">
        </div>
        <div class="filters-actions">
            <button type="submit" class="btn btn-primary">تطبيق</button>
            <a href="{{ route('admin.vouchers.index') }}" class="btn">مسح</a>
        </div>
    </form>

    <div class="card" style="padding-top: var(--space-3);">
        <h3 style="margin:0 0 var(--space-3);">القائمة</h3>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>رقم القيد</th><th>التاريخ</th><th>المرجع</th><th>البيان</th><th>التفاصيل</th></tr></thead>
                <tbody>
                    @forelse ($entries as $je)
                        <tr>
                            <td data-label="رقم القيد"><strong>{{ $je->entry_number }}</strong></td>
                            <td data-label="التاريخ">{{ $je->entry_date->format('Y-m-d') }}</td>
                            <td data-label="المرجع">{{ $je->reference ?? '—' }}</td>
                            <td data-label="البيان">{{ $je->description }}</td>
                            <td data-label="التفاصيل">
                                @foreach ($je->lines as $line)
                                    <div style="font-size:12.5px;">
                                        <code>{{ $line->account->code }}</code> {{ $line->account->name }}:
                                        @if ($line->debit > 0)
                                            <span class="badge b-g">مدين {{ number_format($line->debit, 2) }}</span>
                                        @else
                                            <span class="badge b-m">دائن {{ number_format($line->credit, 2) }}</span>
                                        @endif
                                    </div>
                                @endforeach
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="text-align:center;padding:28px;color:var(--muted);">لا توجد سندات.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:var(--space-3);">{{ $entries->links() }}</div>
    </div>
@endsection
