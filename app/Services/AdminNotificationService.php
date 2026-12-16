<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PortalNotification;
use App\Models\User;
use Illuminate\Support\Collection;

class AdminNotificationService
{
    public const ADMIN_CHANNEL = 'admin_inbox';

    public function __construct(
        private readonly TelegramNotificationService $telegram,
    ) {}

    public function notifyNewPortalOrder(Order $order): void
    {
        $order->loadMissing('customer', 'item');

        $customerName = $order->customer?->name ?? 'عميل';
        $phone = $order->customer?->phone ?? '';
        $title = "طلب عميل جديد {$order->order_number}";
        $message = trim("{$customerName}" . ($phone !== '' ? " ({$phone})" : '') . " — {$order->title}");

        $recipients = User::query()
            ->whereIn('role', User::STAFF_ROLES)
            ->where('is_active', true)
            ->get()
            ->filter(fn (User $user) => $user->hasPermission('orders.view'));

        $now = now();
        $rows = [];

        foreach ($recipients as $user) {
            $rows[] = [
                'user_id' => $user->id,
                'order_id' => $order->id,
                'title' => $title,
                'message' => $message,
                'channel' => self::ADMIN_CHANNEL,
                'is_read' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            PortalNotification::insert($rows);
        }

        $this->telegram->sendNewPortalOrderNotification($order);
    }

    /**
     * @return Collection<int, PortalNotification>
     */
    public function unreadForUser(User $user, int $limit = 8): Collection
    {
        return PortalNotification::query()
            ->with('order.customer')
            ->where('user_id', $user->id)
            ->where('channel', self::ADMIN_CHANNEL)
            ->where('is_read', false)
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function unreadCountForUser(User $user): int
    {
        return PortalNotification::query()
            ->where('user_id', $user->id)
            ->where('channel', self::ADMIN_CHANNEL)
            ->where('is_read', false)
            ->count();
    }

    public function markOrderReadForUser(User $user, int $orderId): void
    {
        PortalNotification::query()
            ->where('user_id', $user->id)
            ->where('channel', self::ADMIN_CHANNEL)
            ->where('order_id', $orderId)
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }

    public function markAllReadForUser(User $user): void
    {
        PortalNotification::query()
            ->where('user_id', $user->id)
            ->where('channel', self::ADMIN_CHANNEL)
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }
}
