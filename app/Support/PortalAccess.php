<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Http\Request;

class PortalAccess
{
    public const SESSION_KEY = 'portal.verified_order_ids';

    /**
     * @return list<int>
     */
    public static function verifiedIds(Request $request): array
    {
        $ids = $request->session()->get(self::SESSION_KEY, []);

        if (! is_array($ids)) {
            return [];
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    public static function remember(Request $request, Order $order): void
    {
        $ids = self::verifiedIds($request);
        $ids[] = $order->id;

        $request->session()->put(self::SESSION_KEY, array_values(array_unique($ids)));
    }

    public static function canAccess(Request $request, Order $order): bool
    {
        return in_array($order->id, self::verifiedIds($request), true);
    }

    public static function clear(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }

    public static function normalizePhone(?string $phone): string
    {
        return preg_replace('/\D+/', '', (string) $phone) ?? '';
    }

    public static function phonesMatch(?string $stored, string $given): bool
    {
        $left = self::normalizePhone($stored);
        $right = self::normalizePhone($given);

        if ($left === '' || $right === '') {
            return false;
        }

        if ($left === $right) {
            return true;
        }

        $tail = static fn (string $phone): string => strlen($phone) > 10 ? substr($phone, -10) : $phone;

        $leftTail = $tail($left);
        $rightTail = $tail($right);

        return $leftTail === $rightTail && strlen($leftTail) >= 8;
    }

    public static function findCustomerByPhone(string $phone): ?Customer
    {
        $normalized = self::normalizePhone($phone);
        if (strlen($normalized) < 8) {
            return null;
        }

        $trimmed = trim($phone);
        $exact = Customer::query()->where('phone', $trimmed)->first();
        if ($exact) {
            return $exact;
        }

        return Customer::query()
            ->whereNotNull('phone')
            ->orderBy('id')
            ->get()
            ->first(fn (Customer $customer) => self::phonesMatch($customer->phone, $phone));
    }
}
