<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Item;
use App\Models\JournalEntry;
use App\Models\Order;
use App\Models\OrderStageLog;
use App\Models\OutsourceJob;
use App\Models\PortalNotification;
use App\Models\Supplier;
use App\Models\SupplierLedgerEntry;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $accounting = app(AccountingService::class);
        $admin = User::where('username', 'admin')->firstOrFail();
        $alnoor = Customer::where('name', 'شركة النور للتجارة')->firstOrFail();
        $alwadi = Customer::where('name', 'شركة الوادي')->firstOrFail();
        $flyerItem = Item::where('name', 'فلاير A4 كوشيه 150 جم')->firstOrFail();
        $cardsItem = Item::where('name', 'كروت شخصية 350 جم')->firstOrFail();
        $screenItem = Item::where('name', 'تيشيرت مطبوع سلك سكرين')->firstOrFail();
        $signageItem = Item::where('name', 'يفطة فليكس مضيئة LED')->firstOrFail();
        $outsourceSupplier = Supplier::where('name', 'مطبعة السلام للتشطيب')->firstOrFail();
        $outsourceSupAcc = $accounting->ensureSupplierAccount($outsourceSupplier);
        $expOutsource = Account::where('code', '5102')->firstOrFail();

        $ord1 = Order::firstOrCreate(
            ['order_number' => 'ORD-2085'],
            [
                'customer_id' => $alnoor->id,
                'item_id' => $flyerItem->id,
                'created_by' => $admin->id,
                'title' => 'فلاير A4 حملة الشتاء',
                'activity_type' => 'offset',
                'quantity' => 2000,
                'attributes_json' => ['المقاس' => 'A4', 'الورق' => 'كوشيه 150 جم', 'الألوان' => '4 لون CMYK'],
                'notes' => 'مراجعة الهوامش 3 مم قبل التجهيز.',
                'stage' => 2,
                'estimated_price' => 3400,
                'final_price' => 3400,
                'required_down_payment' => 1000,
            ]
        );

        OrderStageLog::firstOrCreate(
            ['order_id' => $ord1->id, 'action' => 'order_created'],
            [
                'user_id' => $admin->id,
                'from_stage' => null,
                'to_stage' => 2,
                'notes' => 'تم تسجيل الطلب في النظام وانتقاله لمرحلة المراجعة.',
            ]
        );

        $ord2 = Order::firstOrCreate(
            ['order_number' => 'ORD-2084'],
            [
                'customer_id' => $alnoor->id,
                'item_id' => $signageItem->id,
                'created_by' => $admin->id,
                'title' => 'يفطة فليكس مضيئة للواجهة',
                'activity_type' => 'signage',
                'quantity' => 1,
                'width_m' => 3.00,
                'height_m' => 2.00,
                'area_sqm' => 6.00,
                'attributes_json' => ['الخامة' => 'فليكس مضيء', 'الإضاءة' => 'LED', 'التركيب' => 'شامل التركيب'],
                'stage' => 4,
                'estimated_price' => 2850,
                'final_price' => 2850,
                'required_down_payment' => 1000,
                'down_payment_paid' => 1000,
                'proof_status' => 'pending',
                'proof_notes' => 'بروفة رقم 1 جاهزة للاعتماد من العميل.',
            ]
        );

        PortalNotification::firstOrCreate(
            ['order_id' => $ord2->id, 'title' => 'البروفة جاهزة للاعتماد — ORD-2084'],
            [
                'user_id' => null,
                'message' => 'يرجى معاينة البروفة الرقمية ليفطة الواجهة والضغط على اعتماد للتنفيذ أو طلب تعديل.',
                'channel' => 'portal',
            ]
        );

        // Order blocked by Credit Limit at Stage 4 (Proof approved!)
        Order::firstOrCreate(
            ['order_number' => 'ORD-2082'],
            [
                'customer_id' => $alwadi->id,
                'item_id' => $screenItem->id,
                'created_by' => $admin->id,
                'title' => 'تيشيرت مطبوع سلك سكرين',
                'activity_type' => 'screen',
                'quantity' => 200,
                'attributes_json' => ['نوع السطح' => 'قماش قطن', 'ألوان الشبلونة' => '2 لون'],
                'stage' => 4,
                'estimated_price' => 3700,
                'final_price' => 3700,
                'required_down_payment' => 1500,
                'down_payment_paid' => 0,
                'proof_status' => 'approved',
                'proof_notes' => 'تم اعتماد البروفة، بانتظار البوابة المالية.',
            ]
        );

        $ordInProd = Order::firstOrCreate(
            ['order_number' => 'ORD-2079'],
            [
                'customer_id' => $alnoor->id,
                'item_id' => $cardsItem->id,
                'created_by' => $admin->id,
                'title' => 'كروت شخصية 1000 كارت',
                'activity_type' => 'offset',
                'quantity' => 1000,
                'attributes_json' => ['المقاس' => '9×5 سم', 'الورق' => 'كوشيه 350 جم', 'السلوفان' => 'مط'],
                'stage' => 6,
                'estimated_price' => 700,
                'final_price' => 700,
                'required_down_payment' => 0,
                'down_payment_paid' => 700,
                'specs_locked' => true,
                'wastage_percent' => 5.00,
                'proof_status' => 'approved',
            ]
        );

        OutsourceJob::firstOrCreate(
            [
                'order_id' => $ordInProd->id,
                'supplier_id' => $outsourceSupplier->id,
                'task_name' => 'سلوفان مط وقص',
            ],
            [
                'cost' => 180,
                'status' => 'in_progress',
                'notes' => 'تسليم خلال 24 ساعة',
            ]
        );

        SupplierLedgerEntry::firstOrCreate(
            [
                'supplier_id' => $outsourceSupplier->id,
                'order_id' => $ordInProd->id,
                'entry_type' => 'outsource',
                'reference' => $ordInProd->order_number,
            ],
            [
                'description' => 'تشغيل خارجي: سلوفان مط وقص لأمر شغل ORD-2079',
                'debit' => 0,
                'credit' => 180,
                'entry_date' => now()->toDateString(),
            ]
        );

        $hasOutsourceEntry = JournalEntry::where('order_id', $ordInProd->id)
            ->where('reference', $ordInProd->order_number)
            ->exists();

        if (! $hasOutsourceEntry) {
            $accounting->createJournalEntry('تشغيل خارجي: سلوفان مط وقص لأمر شغل ORD-2079', [
                ['account_id' => $expOutsource->id, 'debit' => 180, 'credit' => 0],
                ['account_id' => $outsourceSupAcc->id, 'debit' => 0, 'credit' => 180],
            ], $ordInProd->order_number, $ordInProd->id);
        }
    }
}
