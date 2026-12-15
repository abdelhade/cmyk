<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\View\Pages\Admin\Settings\Index;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index(): Index
    {
        $stored = Setting::getMany([
            'company_name' => config('app.name'),
            'company_phone' => '',
            'company_address' => '',
        ]);

        return new Index(
            settings: [
                'app_name' => $stored['company_name'] ?? config('app.name'),
                'company_name' => $stored['company_name'] ?? config('app.name'),
                'company_phone' => $stored['company_phone'] ?? '',
                'company_address' => $stored['company_address'] ?? '',
                'locale' => config('app.locale'),
                'timezone' => config('app.timezone'),
            ],
        );
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_name' => ['nullable', 'string', 'max:255'],
            'company_phone' => ['nullable', 'string', 'max:50'],
            'company_address' => ['nullable', 'string', 'max:500'],
        ]);

        Setting::setMany([
            'company_name' => $data['company_name'] ?? null,
            'company_phone' => $data['company_phone'] ?? null,
            'company_address' => $data['company_address'] ?? null,
        ]);

        return back()->with('success', 'تم حفظ الإعدادات.');
    }
}
