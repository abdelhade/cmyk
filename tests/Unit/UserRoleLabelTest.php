<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\TestCase;

class UserRoleLabelTest extends TestCase
{
    public function test_each_role_returns_distinct_arabic_label(): void
    {
        $expected = [
            'admin' => 'مدير النظام',
            'staff' => 'موظف',
            'sales' => 'المبيعات',
            'design' => 'التصميم وما قبل الطباعة',
            'production' => 'الإنتاج والتشغيل',
            'inventory' => 'المخازن والمشتريات',
            'accounting' => 'الحسابات',
            'customer' => 'عميل',
        ];

        $labels = [];
        foreach ($expected as $role => $label) {
            $user = new User(['role' => $role]);
            $actual = $user->roleLabel();
            $this->assertSame($label, $actual);
            $labels[] = $actual;
        }

        $this->assertCount(count($expected), array_unique($labels));
        $this->assertSame('عميل', (new User(['role' => 'unknown']))->roleLabel());
    }
}
