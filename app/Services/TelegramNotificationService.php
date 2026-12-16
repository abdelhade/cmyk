<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;

class TelegramNotificationService
{
    public const TOKEN_KEY = 'telegram_bot_token';

    public const CHAT_ID_KEY = 'telegram_chat_id';

    public function isConfigured(): bool
    {
        $cfg = $this->credentials();

        return $cfg['token'] !== '' && $cfg['chat_id'] !== '';
    }

    /**
     * @return array{token: string, chat_id: string}
     */
    public function credentials(): array
    {
        $stored = Setting::getMany([
            self::TOKEN_KEY => '',
            self::CHAT_ID_KEY => '',
        ]);

        return [
            'token' => trim((string) ($stored[self::TOKEN_KEY] ?? '')),
            'chat_id' => trim((string) ($stored[self::CHAT_ID_KEY] ?? '')),
        ];
    }

    public function sendNewPortalOrderNotification(Order $order): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $order->loadMissing('customer', 'item');

        $customerName = e($order->customer?->name ?? 'عميل');
        $phone = e($order->customer?->phone ?? '—');
        $orderNumber = e($order->order_number);
        $title = e($order->title);
        $activity = e($order->activityLabel());
        $qty = number_format((int) $order->quantity);
        $areaLine = $order->area_sqm ? "\n📐 <b>المساحة:</b> " . e((string) $order->area_sqm) . ' م²' : '';
        $itemLine = $order->item ? "\n📦 <b>الصنف:</b> " . e($order->item->name) : '';
        $url = e(route('admin.orders.show', $order));

        $text = "🖨️ <b>طلب جديد من بوابة العملاء</b>\n"
            ."━━━━━━━━━━━━━━━━━━\n"
            ."🔢 <b>رقم الطلب:</b> <code>{$orderNumber}</code>\n"
            ."👤 <b>العميل:</b> {$customerName}\n"
            ."📱 <b>الهاتف:</b> {$phone}\n"
            ."📝 <b>الوصف:</b> {$title}\n"
            ."🏷️ <b>النشاط:</b> {$activity}{$itemLine}\n"
            ."🔢 <b>الكمية:</b> {$qty}{$areaLine}\n"
            ."🔗 <a href=\"{$url}\">فتح الطلب في النظام</a>";

        $cfg = $this->credentials();

        return $this->sendText($cfg['token'], $cfg['chat_id'], $text)['ok'];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function sendTestMessage(?string $token = null, ?string $chatId = null): array
    {
        $cfg = $this->credentials();
        $resolvedToken = trim((string) ($token ?: $cfg['token']));
        $resolvedChatId = trim((string) ($chatId ?: $cfg['chat_id']));

        if ($resolvedToken === '' || $resolvedChatId === '') {
            return [
                'ok' => false,
                'message' => 'يرجى إدخال Bot Token و Chat ID أولاً.',
            ];
        }

        $company = e(Setting::getValue('company_name', config('app.name')) ?? 'CMYK');
        $text = "✅ <b>تم ربط إشعارات تليجرام بنجاح</b>\n"
            ."المطبعة: {$company}\n"
            .'ستصلك هنا تنبيهات فورية عند إرسال أي طلب جديد من بوابة العملاء.';

        return $this->sendText($resolvedToken, $resolvedChatId, $text);
    }

    /**
     * @return array{ok: bool, message: string}
     */
    private function sendText(string $token, string $chatId, string $htmlMessage): array
    {
        try {
            $response = Http::timeout(5)
                ->asForm()
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $htmlMessage,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => 'true',
                ]);

            if ($response->successful() && $response->json('ok') === true) {
                return [
                    'ok' => true,
                    'message' => 'تم إرسال رسالة الاختبار إلى تليجرام بنجاح.',
                ];
            }

            $desc = (string) ($response->json('description') ?: 'تعذر الإرسال إلى تليجرام.');

            return [
                'ok' => false,
                'message' => "فشل الإرسال إلى تليجرام: {$desc}",
            ];
        } catch (\Throwable $e) {
            report($e);

            return [
                'ok' => false,
                'message' => 'تعذر الاتصال بخادم تليجرام حالياً.',
            ];
        }
    }
}
