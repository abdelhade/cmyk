@extends('layouts.app')

@section('title', 'الأصناف ومجموعات الأصناف والتسعير')

@section('content')
    <div class="page-head">
        <div>
            <h1>إدارة الأصناف والمجموعات الشجرية</h1>
            <p>تقسيم شجري للأصناف مع آليات التسعير الثابت وبالمتر المربع وبالشرائح الكمية</p>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <h3>إضافة مجموعة أصناف (رئيسية أو فرعية)</h3>
            <form method="POST" action="{{ route('admin.groups.store') }}">
                @csrf
                <div class="field">
                    <label>اسم المجموعة *</label>
                    <input type="text" name="name" class="input" required placeholder="مثال: مطبوعات ورقية">
                </div>
                <div class="grid-2">
                    <div class="field">
                        <label>المجموعة الأب (اختياري)</label>
                        <select name="parent_id" class="input">
                            <option value="">— مجموعة رئيسية —</option>
                            @foreach ($groups as $g)
                                <option value="{{ $g->id }}">{{ $g->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label>نوع النشاط</label>
                        <select name="activity_type" class="input">
                            <option value="offset">أوفست</option>
                            <option value="screen">سلك سكرين</option>
                            <option value="signage">يفط ولافتات</option>
                            <option value="digital">طباعة ديجيتال</option>
                            <option value="raw_material">خامات تشغيل</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">حفظ المجموعة</button>
            </form>
        </div>

        <div class="card">
            <h3>إضافة صنف جديد للكتالوج</h3>
            <form method="POST" action="{{ route('admin.items.store') }}">
                @csrf
                <div class="grid-2">
                    <div class="field">
                        <label>المجموعة *</label>
                        <select name="item_group_id" class="input" required>
                            @foreach ($groups as $g)
                                <option value="{{ $g->id }}">{{ $g->parent ? $g->parent->name.' ← ' : '' }}{{ $g->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label>اسم الصنف *</label>
                        <input type="text" name="name" class="input" required placeholder="مثال: بانر خارجي">
                    </div>
                    <div class="field">
                        <label>النشاط</label>
                        <select name="activity_type" class="input">
                            <option value="offset">أوفست</option>
                            <option value="screen">سلك سكرين</option>
                            <option value="signage">يفط ولافتات</option>
                            <option value="digital">طباعة ديجيتال</option>
                        </select>
                    </div>
                    <div class="field">
                        <label>آلية التسعير</label>
                        <select name="pricing_mode" class="input">
                            <option value="fixed">ثابت</option>
                            <option value="per_sqm">بالمتر المربع</option>
                            <option value="tiered">شرائح كمية</option>
                        </select>
                    </div>
                    <div class="field">
                        <label>السعر الأساسي (ج.م)</label>
                        <input type="number" step="0.01" name="base_price" class="input" required>
                    </div>
                    <div class="field">
                        <label>نسبة الهالك الافتراضية (%)</label>
                        <input type="number" step="0.01" name="default_wastage_percent" class="input" value="5">
                    </div>
                </div>
                <div class="field">
                    <label>شرائح الكميات (سطر لكل شريحة بصيغة الكمية:السعر — مثل 500:2.20)</label>
                    <textarea name="tiers_text" rows="2" class="input" placeholder="500:2.20&#10;1000:1.90"></textarea>
                </div>
                <button type="submit" class="btn btn-cyan">إضافة الصنف</button>
            </form>
        </div>
    </div>

    <div class="card">
        <h3>قائمة الأصناف الحالية</h3>
        <div class="table-wrap">
            <table>
                <thead><tr><th>المجموعة</th><th>الصنف</th><th>النشاط</th><th>آلية التسعير</th><th>السعر الأساسي</th><th>الهالك (%)</th></tr></thead>
                <tbody>
                    @foreach ($items as $item)
                        <tr>
                            <td>{{ $item->group->parent ? $item->group->parent->name.' ← ' : '' }}{{ $item->group->name }}</td>
                            <td><strong>{{ $item->name }}</strong></td>
                            <td>{{ $item->activityLabel() }}</td>
                            <td><span class="badge b-c">{{ $item->pricingModeLabel() }}</span></td>
                            <td>{{ number_format($item->base_price, 2) }} ج.م</td>
                            <td>{{ $item->default_wastage_percent }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
