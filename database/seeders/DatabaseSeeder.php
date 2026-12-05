<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Order;
use App\Models\OrderStageLog;
use App\Models\OutsourceJob;
use App\Models\PortalNotification;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierLedgerEntry;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $accounting = app(AccountingService::class);

        // 1. Chart of Accounts (شجرة الحسابات البسيطة)
        $assets = Account::create(['code' => '1', 'name' => 'الأصول', 'type' => 'asset', 'is_group' => true, 'is_system' => true]);
        $currAssets = Account::create(['parent_id' => $assets->id, 'code' => '11', 'name' => 'الأصول المتداولة', 'type' => 'asset', 'is_group' => true, 'is_system' => true]);

        $cashGroup = Account::create(['parent_id' => $currAssets->id, 'code' => '1101', 'name' => 'الصناديق', 'type' => 'asset', 'is_group' => true, 'is_system' => true]);
        $mainCash = Account::create(['parent_id' => $cashGroup->id, 'code' => '110101', 'name' => 'الخزينة الرئيسية', 'type' => 'asset', 'category' => 'cashbox', 'is_system' => true]);
        Account::create(['parent_id' => $cashGroup->id, 'code' => '110102', 'name' => 'صندوق المصروفات النثرية', 'type' => 'asset', 'category' => 'cashbox', 'is_system' => true]);

        $bankGroup = Account::create(['parent_id' => $currAssets->id, 'code' => '1102', 'name' => 'البنوك', 'type' => 'asset', 'is_group' => true, 'is_system' => true]);
        $ahlyBank = Account::create(['parent_id' => $bankGroup->id, 'code' => '110201', 'name' => 'البنك الأهلي المصري', 'type' => 'asset', 'category' => 'bank', 'is_system' => true]);
        Account::create(['parent_id' => $bankGroup->id, 'code' => '110202', 'name' => 'بنك مصر', 'type' => 'asset', 'category' => 'bank', 'is_system' => true]);

        Account::create(['parent_id' => $currAssets->id, 'code' => '1103', 'name' => 'العملاء', 'type' => 'asset', 'is_group' => true, 'is_system' => true]);

        $liabilities = Account::create(['code' => '2', 'name' => 'الخصوم', 'type' => 'liability', 'is_group' => true, 'is_system' => true]);
        $currLiab = Account::create(['parent_id' => $liabilities->id, 'code' => '21', 'name' => 'الخصوم المتداولة', 'type' => 'liability', 'is_group' => true, 'is_system' => true]);
        Account::create(['parent_id' => $currLiab->id, 'code' => '2101', 'name' => 'الموردين', 'type' => 'liability', 'is_group' => true, 'is_system' => true]);

        $equity = Account::create(['code' => '3', 'name' => 'حقوق الملكية', 'type' => 'equity', 'is_group' => true, 'is_system' => true]);
        $capital = Account::create(['parent_id' => $equity->id, 'code' => '3101', 'name' => 'رأس المال والأرصدة الافتتاحية', 'type' => 'equity', 'is_system' => true]);

        $revenues = Account::create(['code' => '4', 'name' => 'الإيرادات', 'type' => 'revenue', 'is_group' => true, 'is_system' => true]);
        $revOffset = Account::create(['parent_id' => $revenues->id, 'code' => '4101', 'name' => 'إيرادات طباعة الأوفست', 'type' => 'revenue', 'category' => 'revenue', 'is_system' => true]);
        Account::create(['parent_id' => $revenues->id, 'code' => '4102', 'name' => 'إيرادات السلك سكرين', 'type' => 'revenue', 'category' => 'revenue', 'is_system' => true]);
        Account::create(['parent_id' => $revenues->id, 'code' => '4103', 'name' => 'إيرادات اليفط واللافتات', 'type' => 'revenue', 'category' => 'revenue', 'is_system' => true]);
        Account::create(['parent_id' => $revenues->id, 'code' => '4104', 'name' => 'إيرادات الطباعة الديجيتال', 'type' => 'revenue', 'category' => 'revenue', 'is_system' => true]);
        Account::create(['parent_id' => $revenues->id, 'code' => '4105', 'name' => 'إيرادات أخرى', 'type' => 'revenue', 'category' => 'revenue', 'is_system' => true]);

        $expenses = Account::create(['code' => '5', 'name' => 'المصروفات', 'type' => 'expense', 'is_group' => true, 'is_system' => true]);
        $expMaterials = Account::create(['parent_id' => $expenses->id, 'code' => '5101', 'name' => 'مصروف خامات ومشتريات', 'type' => 'expense', 'category' => 'expense', 'is_system' => true]);
        $expOutsource = Account::create(['parent_id' => $expenses->id, 'code' => '5102', 'name' => 'مصروف تشغيل خارجي (Outsource)', 'type' => 'expense', 'category' => 'expense', 'is_system' => true]);
        Account::create(['parent_id' => $expenses->id, 'code' => '5103', 'name' => 'إيجار وكهرباء', 'type' => 'expense', 'category' => 'expense', 'is_system' => true]);
        Account::create(['parent_id' => $expenses->id, 'code' => '5104', 'name' => 'رواتب وأجور', 'type' => 'expense', 'category' => 'expense', 'is_system' => true]);
        Account::create(['parent_id' => $expenses->id, 'code' => '5105', 'name' => 'صيانة ماكينات ومصاريف عمومية', 'type' => 'expense', 'category' => 'expense', 'is_system' => true]);

        $accounting->createJournalEntry(
            'رصيد افتتاحي للخزينة والبنك',
            [
                ['account_id' => $mainCash->id, 'debit' => 25000, 'credit' => 0],
                ['account_id' => $ahlyBank->id, 'debit' => 50000, 'credit' => 0],
                ['account_id' => $capital->id, 'debit' => 0, 'credit' => 75000],
            ],
            'OB-CASH'
        );

        $password = Hash::make('password');

        $allPermissions = \App\Support\AdminPermissions::allKeys();

        $admin = User::create([
            'name' => 'أحمد محمود (مدير المطبعة)',
            'username' => 'admin',
            'email' => 'admin@cmyk.local',
            'role' => 'admin',
            'permissions' => $allPermissions,
            'password' => $password,
        ]);

        User::create([
            'name' => 'سارة علي (المبيعات)',
            'username' => 'sales',
            'email' => 'sales@cmyk.local',
            'role' => 'staff',
            'permissions' => $allPermissions,
            'password' => $password,
        ]);

        User::create([
            'name' => 'كريم طارق (التصميم وما قبل الطباعة)',
            'username' => 'designer',
            'email' => 'design@cmyk.local',
            'role' => 'staff',
            'permissions' => $allPermissions,
            'password' => $password,
        ]);

        User::create([
            'name' => 'محمد حسن (مدير الإنتاج)',
            'username' => 'production',
            'email' => 'production@cmyk.local',
            'role' => 'staff',
            'permissions' => $allPermissions,
            'password' => $password,
        ]);

        $alnoorUser = User::create([
            'name' => 'شركة النور للتجارة',
            'username' => 'alnoor',
            'email' => 'alnoor@client.local',
            'role' => 'customer',
            'password' => $password,
        ]);

        $alwadiUser = User::create([
            'name' => 'شركة الوادي',
            'username' => 'alwadi',
            'email' => 'alwadi@client.local',
            'role' => 'customer',
            'password' => $password,
        ]);

        // Item Groups Tree
        $paperGroup = ItemGroup::create(['name' => 'مطبوعات ورقية', 'activity_type' => 'offset']);
        $cardsSubGroup = ItemGroup::create(['parent_id' => $paperGroup->id, 'name' => 'كروت وفلايرات', 'activity_type' => 'offset']);
        $screenGroup = ItemGroup::create(['name' => 'سلك سكرين وهدايا', 'activity_type' => 'screen']);
        $signageGroup = ItemGroup::create(['name' => 'يفط ولافتات', 'activity_type' => 'signage']);
        ItemGroup::create(['name' => 'خامات تشغيل', 'activity_type' => 'raw_material']);

        $flyerItem = Item::create([
            'item_group_id' => $cardsSubGroup->id,
            'name' => 'فلاير A4 كوشيه 150 جم',
            'activity_type' => 'offset',
            'pricing_mode' => 'tiered',
            'base_price' => 2.20,
            'tiers_json' => [
                ['min_qty' => 500, 'price' => 2.20],
                ['min_qty' => 1000, 'price' => 1.90],
                ['min_qty' => 2000, 'price' => 1.70],
            ],
            'default_attributes_json' => [
                'المقاس' => 'A4',
                'نوع الورق' => 'كوشيه',
                'الجراماج' => '150 جم',
                'الألوان' => '4 لون CMYK',
                'التشطيب' => 'سلوفان مط',
            ],
            'default_wastage_percent' => 5.00,
            'description' => 'طباعة أوفست عالية الدقة مع إمكانية السلوفان.',
        ]);

        $cardsItem = Item::create([
            'item_group_id' => $cardsSubGroup->id,
            'name' => 'كروت شخصية 350 جم',
            'activity_type' => 'offset',
            'pricing_mode' => 'tiered',
            'base_price' => 0.85,
            'tiers_json' => [
                ['min_qty' => 500, 'price' => 0.85],
                ['min_qty' => 1000, 'price' => 0.70],
            ],
            'default_attributes_json' => [
                'المقاس' => '9×5 سم',
                'نوع الورق' => 'كوشيه 350 جم',
                'الألوان' => 'CMYK وجهين',
                'التجليد/السلوفان' => 'سلوفان مط',
            ],
            'default_wastage_percent' => 5.00,
        ]);

        $screenItem = Item::create([
            'item_group_id' => $screenGroup->id,
            'name' => 'تيشيرت مطبوع سلك سكرين',
            'activity_type' => 'screen',
            'pricing_mode' => 'tiered',
            'base_price' => 24.00,
            'tiers_json' => [
                ['min_qty' => 50, 'price' => 24.00],
                ['min_qty' => 200, 'price' => 18.50],
            ],
            'default_attributes_json' => [
                'نوع السطح' => 'قماش قطن',
                'أبعاد الطباعة' => '25×30 سم',
                'عدد ألوان الشبلونة' => '2 لون',
            ],
            'default_wastage_percent' => 3.00,
        ]);

        $signageItem = Item::create([
            'item_group_id' => $signageGroup->id,
            'name' => 'يفطة فليكس مضيئة LED',
            'activity_type' => 'signage',
            'pricing_mode' => 'per_sqm',
            'base_price' => 475.00,
            'default_attributes_json' => [
                'الخامة' => 'فليكس مضيء',
                'الإضاءة' => 'LED',
                'الشاسيه' => 'حديد مجلفن',
                'التركيب' => 'شامل التركيب',
            ],
            'default_wastage_percent' => 2.00,
        ]);

        // Customers & Ledgers (linked to COA)
        $alnoor = Customer::create([
            'user_id' => $alnoorUser->id,
            'name' => 'شركة النور للتجارة',
            'phone' => '01012345678',
            'tax_number' => '310-445-890',
            'payment_terms' => 'آجل 15 يوم',
            'price_list_name' => 'أسعار VIP',
            'credit_limit' => 50000,
            'opening_balance' => 5000,
        ]);
        $alnoorAcc = $accounting->ensureCustomerAccount($alnoor);

        CustomerLedgerEntry::create([
            'customer_id' => $alnoor->id,
            'entry_type' => 'opening',
            'reference' => 'OB-001',
            'description' => 'رصيد افتتاحي',
            'debit' => 5000,
            'credit' => 0,
            'entry_date' => now()->subDays(12)->toDateString(),
        ]);

        CustomerLedgerEntry::create([
            'customer_id' => $alnoor->id,
            'entry_type' => 'invoice',
            'reference' => 'INV-2026-0041',
            'description' => 'فاتورة مبيعات سابقة — مطبوعات أوفست',
            'debit' => 12500,
            'credit' => 0,
            'entry_date' => now()->subDays(8)->toDateString(),
        ]);

        CustomerLedgerEntry::create([
            'customer_id' => $alnoor->id,
            'entry_type' => 'receipt',
            'reference' => 'RCV-0318',
            'description' => 'سند قبض تحويل بنكي',
            'debit' => 0,
            'credit' => 3000,
            'entry_date' => now()->subDays(4)->toDateString(),
        ]);

        $accounting->createJournalEntry('رصيد افتتاحي وفواتير سابقة — شركة النور', [
            ['account_id' => $alnoorAcc->id, 'debit' => 17500, 'credit' => 0],
            ['account_id' => $capital->id, 'debit' => 0, 'credit' => 5000],
            ['account_id' => $revOffset->id, 'debit' => 0, 'credit' => 12500],
        ], 'INV-2026-0041');

        $accounting->createJournalEntry('سند قبض تحويل بنكي — شركة النور', [
            ['account_id' => $ahlyBank->id, 'debit' => 3000, 'credit' => 0],
            ['account_id' => $alnoorAcc->id, 'debit' => 0, 'credit' => 3000],
        ], 'RCV-0318');

        $alwadi = Customer::create([
            'user_id' => $alwadiUser->id,
            'name' => 'شركة الوادي',
            'phone' => '01198765432',
            'tax_number' => '412-901-220',
            'payment_terms' => '50% مقدم',
            'price_list_name' => 'قياسي',
            'credit_limit' => 10000,
            'opening_balance' => 11200,
        ]);
        $alwadiAcc = $accounting->ensureCustomerAccount($alwadi);

        CustomerLedgerEntry::create([
            'customer_id' => $alwadi->id,
            'entry_type' => 'opening',
            'reference' => 'OB-002',
            'description' => 'رصيد مستحق مرحل',
            'debit' => 11200,
            'credit' => 0,
            'entry_date' => now()->subDays(10)->toDateString(),
        ]);

        $accounting->createJournalEntry('رصيد افتتاحي مرحل — شركة الوادي', [
            ['account_id' => $alwadiAcc->id, 'debit' => 11200, 'credit' => 0],
            ['account_id' => $capital->id, 'debit' => 0, 'credit' => 11200],
        ], 'OB-002');

        // Suppliers (linked to COA)
        $paperSupplier = Supplier::create([
            'name' => 'شركة الورق المتحدة',
            'type' => 'material',
            'phone' => '01200112233',
            'specialty' => 'ورق كوشيه وأحبار أوفست',
            'opening_balance' => 0,
        ]);
        $paperSupAcc = $accounting->ensureSupplierAccount($paperSupplier);

        $outsourceSupplier = Supplier::create([
            'name' => 'مطبعة السلام للتشطيب',
            'type' => 'outsource',
            'phone' => '01099887766',
            'specialty' => 'تكسير وسلوفان وقص ليزر',
            'opening_balance' => 0,
        ]);
        $outsourceSupAcc = $accounting->ensureSupplierAccount($outsourceSupplier);

        $po = PurchaseOrder::create([
            'supplier_id' => $paperSupplier->id,
            'po_number' => 'PO-2026-0509',
            'status' => 'received',
            'total_amount' => 8500,
            'notes' => '50 رزمة كوشيه 150 جم + أحبار CMYK',
            'ordered_at' => now()->subDays(3),
            'received_at' => now()->subDay(),
        ]);

        SupplierLedgerEntry::create([
            'supplier_id' => $paperSupplier->id,
            'purchase_order_id' => $po->id,
            'entry_type' => 'invoice',
            'reference' => 'PO-2026-0509',
            'description' => 'استلام خامات ورق وأحبار',
            'debit' => 0,
            'credit' => 8500,
            'entry_date' => now()->subDay()->toDateString(),
        ]);

        $accounting->createJournalEntry('استلام خامات ورق وأحبار PO-2026-0509', [
            ['account_id' => $expMaterials->id, 'debit' => 8500, 'credit' => 0],
            ['account_id' => $paperSupAcc->id, 'debit' => 0, 'credit' => 8500],
        ], 'PO-2026-0509');

        // Sample Orders across stages
        $ord1 = Order::create([
            'order_number' => 'ORD-2085',
            'customer_id' => $alnoor->id,
            'item_id' => $flyerItem->id,
            'created_by' => $alnoorUser->id,
            'title' => 'فلاير A4 حملة الشتاء',
            'activity_type' => 'offset',
            'quantity' => 2000,
            'attributes_json' => ['المقاس' => 'A4', 'الورق' => 'كوشيه 150 جم', 'الألوان' => '4 لون CMYK'],
            'notes' => 'مراجعة الهوامش 3 مم قبل التجهيز.',
            'stage' => 2,
            'estimated_price' => 3400,
            'final_price' => 3400,
            'required_down_payment' => 1000,
        ]);

        OrderStageLog::create([
            'order_id' => $ord1->id,
            'user_id' => $alnoorUser->id,
            'from_stage' => null,
            'to_stage' => 2,
            'action' => 'order_created',
            'notes' => 'طلب ذاتي عبر البوابة في مرحلة المراجعة والتسعير',
        ]);

        $ord2 = Order::create([
            'order_number' => 'ORD-2084',
            'customer_id' => $alnoor->id,
            'item_id' => $signageItem->id,
            'created_by' => $alnoorUser->id,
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
        ]);

        PortalNotification::create([
            'user_id' => $alnoorUser->id,
            'order_id' => $ord2->id,
            'title' => 'البروفة جاهزة للاعتماد — ORD-2084',
            'message' => 'يرجى معاينة البروفة الرقمية ليفطة الواجهة والضغط على اعتماد للتنفيذ أو طلب تعديل.',
            'channel' => 'portal',
        ]);

        // Order blocked by Credit Limit at Stage 4 (Proof approved!)
        Order::create([
            'order_number' => 'ORD-2082',
            'customer_id' => $alwadi->id,
            'item_id' => $screenItem->id,
            'created_by' => $alwadiUser->id,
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
        ]);

        $ordInProd = Order::create([
            'order_number' => 'ORD-2079',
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
        ]);

        OutsourceJob::create([
            'order_id' => $ordInProd->id,
            'supplier_id' => $outsourceSupplier->id,
            'task_name' => 'سلوفان مط وقص',
            'cost' => 180,
            'status' => 'in_progress',
            'notes' => 'تسليم خلال 24 ساعة',
        ]);

        SupplierLedgerEntry::create([
            'supplier_id' => $outsourceSupplier->id,
            'order_id' => $ordInProd->id,
            'entry_type' => 'outsource',
            'reference' => $ordInProd->order_number,
            'description' => 'تشغيل خارجي: سلوفان مط وقص لأمر شغل ORD-2079',
            'debit' => 0,
            'credit' => 180,
            'entry_date' => now()->toDateString(),
        ]);

        $accounting->createJournalEntry('تشغيل خارجي: سلوفان مط وقص لأمر شغل ORD-2079', [
            ['account_id' => $expOutsource->id, 'debit' => 180, 'credit' => 0],
            ['account_id' => $outsourceSupAcc->id, 'debit' => 0, 'credit' => 180],
        ], $ordInProd->order_number, $ordInProd->id);
    }
}
