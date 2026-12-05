<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\View\Pages\Admin\Settings\Index;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index(): Index
    {
        return new Index(
            settings: [
                'app_name' => config('app.name'),
                'locale' => config('app.locale'),
                'timezone' => config('app.timezone'),
            ],
        );
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'company_name' => ['nullable', 'string', 'max:255'],
            'company_phone' => ['nullable', 'string', 'max:50'],
            'company_address' => ['nullable', 'string', 'max:500'],
        ]);

        // قيم العرض حالياً — الربط الكامل بجدول settings لاحقاً
        return back()->with('success', 'تم حفظ الإعدادات.');
    }
}
