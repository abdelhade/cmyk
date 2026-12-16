<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\TelegramNotificationService;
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
            TelegramNotificationService::TOKEN_KEY => '',
            TelegramNotificationService::CHAT_ID_KEY => '',
        ]);

        return new Index(
            settings: [
                'app_name' => $stored['company_name'] ?? config('app.name'),
                'company_name' => $stored['company_name'] ?? config('app.name'),
                'company_phone' => $stored['company_phone'] ?? '',
                'company_address' => $stored['company_address'] ?? '',
                'telegram_bot_token' => $stored[TelegramNotificationService::TOKEN_KEY] ?? '',
                'telegram_chat_id' => $stored[TelegramNotificationService::CHAT_ID_KEY] ?? '',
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
            'telegram_bot_token' => ['nullable', 'string', 'max:255'],
            'telegram_chat_id' => ['nullable', 'string', 'max:100'],
        ]);

        $payload = [
            'company_name' => $data['company_name'] ?? null,
            'company_phone' => $data['company_phone'] ?? null,
            'company_address' => $data['company_address'] ?? null,
        ];

        if ($request->exists('telegram_bot_token')) {
            $payload[TelegramNotificationService::TOKEN_KEY] = $data['telegram_bot_token'] ?? null;
        }
        if ($request->exists('telegram_chat_id')) {
            $payload[TelegramNotificationService::CHAT_ID_KEY] = $data['telegram_chat_id'] ?? null;
        }

        Setting::setMany($payload);

        return back()->with('success', 'تم حفظ الإعدادات.');
    }

    public function testTelegram(Request $request, TelegramNotificationService $telegram): RedirectResponse
    {
        $data = $request->validate([
            'telegram_bot_token' => ['nullable', 'string', 'max:255'],
            'telegram_chat_id' => ['nullable', 'string', 'max:100'],
        ]);

        if ($request->filled('telegram_bot_token') || $request->filled('telegram_chat_id')) {
            Setting::setMany([
                TelegramNotificationService::TOKEN_KEY => $data['telegram_bot_token'] ?? null,
                TelegramNotificationService::CHAT_ID_KEY => $data['telegram_chat_id'] ?? null,
            ]);
        }

        $result = $telegram->sendTestMessage(
            $data['telegram_bot_token'] ?? null,
            $data['telegram_chat_id'] ?? null
        );

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
