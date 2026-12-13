<?php

namespace App\Support;

final class AdminPermissions
{
    public const ACTIONS = [
        'view' => 'عرض',
        'create' => 'إضافة',
        'delete' => 'حذف',
    ];

    /**
     * شاشات الأدمن — المفتاح يُستخدم في permission keys (مثل accounts.view).
     *
     * @var array<string, string>
     */
    public const SCREENS = [
        'dashboard' => 'الرئيسية',
        'accounts' => 'الحسابات',
        'customers' => 'العملاء',
        'customer_categories' => 'فئات العملاء',
        'suppliers' => 'الموردين',
        'items' => 'الأصناف',
        'item_groups' => 'المجموعات',
        'purchase_orders' => 'أوامر الشراء',
        'purchase_invoices' => 'فواتير الشراء',
        'orders' => 'الطلبات',
        'sales_invoices' => 'فواتير البيع',
        'vouchers' => 'السندات',
        'transfers' => 'التحويلات',
        'reports' => 'التقارير',
        'users' => 'المستخدمون',
        'settings' => 'الإعدادات',
    ];

    /**
     * صلاحيات مخصصة لكل شاشة — تُضاف لاحقاً بدون تغيير الهيكل.
     * الشكل: screen => [ 'custom.key' => 'التسمية' ]
     *
     * @return array<string, array<string, string>>
     */
    public static function customs(): array
    {
        return [];
    }

    public static function key(string $screen, string $action): string
    {
        return $screen.'.'.$action;
    }

    /**
     * @return list<string>
     */
    public static function allKeys(): array
    {
        $keys = [];

        foreach (array_keys(self::SCREENS) as $screen) {
            foreach (array_keys(self::ACTIONS) as $action) {
                $keys[] = self::key($screen, $action);
            }

            foreach (array_keys(self::customs()[$screen] ?? []) as $customKey) {
                $keys[] = $customKey;
            }
        }

        return $keys;
    }

    /**
     * @return list<string>
     */
    public static function keysForScreen(string $screen): array
    {
        $keys = [];

        foreach (array_keys(self::ACTIONS) as $action) {
            $keys[] = self::key($screen, $action);
        }

        foreach (array_keys(self::customs()[$screen] ?? []) as $customKey) {
            $keys[] = $customKey;
        }

        return $keys;
    }
}
