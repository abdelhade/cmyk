<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Services\AccountingService;
use Illuminate\Database\Seeder;

class AccountSeeder extends Seeder
{
    public function run(): void
    {
        $accounting = app(AccountingService::class);

        // Chart of Accounts (شجرة الحسابات البسيطة)
        $assets = Account::firstOrCreate(['code' => '1'], ['name' => 'الأصول', 'type' => 'asset', 'is_group' => true, 'is_system' => true]);
        $currAssets = Account::firstOrCreate(['code' => '11'], ['parent_id' => $assets->id, 'name' => 'الأصول المتداولة', 'type' => 'asset', 'is_group' => true, 'is_system' => true]);

        $cashGroup = Account::firstOrCreate(['code' => '1101'], ['parent_id' => $currAssets->id, 'name' => 'الصناديق', 'type' => 'asset', 'is_group' => true, 'is_system' => true]);
        $mainCash = Account::firstOrCreate(['code' => '110101'], ['parent_id' => $cashGroup->id, 'name' => 'الخزينة الرئيسية', 'type' => 'asset', 'category' => 'cashbox', 'is_system' => true]);
        Account::firstOrCreate(['code' => '110102'], ['parent_id' => $cashGroup->id, 'name' => 'صندوق المصروفات النثرية', 'type' => 'asset', 'category' => 'cashbox', 'is_system' => true]);

        $bankGroup = Account::firstOrCreate(['code' => '1102'], ['parent_id' => $currAssets->id, 'name' => 'البنوك', 'type' => 'asset', 'is_group' => true, 'is_system' => true]);
        $ahlyBank = Account::firstOrCreate(['code' => '110201'], ['parent_id' => $bankGroup->id, 'name' => 'البنك الأهلي المصري', 'type' => 'asset', 'category' => 'bank', 'is_system' => true]);
        Account::firstOrCreate(['code' => '110202'], ['parent_id' => $bankGroup->id, 'name' => 'بنك مصر', 'type' => 'asset', 'category' => 'bank', 'is_system' => true]);

        Account::firstOrCreate(['code' => '1103'], ['parent_id' => $currAssets->id, 'name' => 'العملاء', 'type' => 'asset', 'is_group' => true, 'is_system' => true]);

        $liabilities = Account::firstOrCreate(['code' => '2'], ['name' => 'الخصوم', 'type' => 'liability', 'is_group' => true, 'is_system' => true]);
        $currLiab = Account::firstOrCreate(['code' => '21'], ['parent_id' => $liabilities->id, 'name' => 'الخصوم المتداولة', 'type' => 'liability', 'is_group' => true, 'is_system' => true]);
        Account::firstOrCreate(['code' => '2101'], ['parent_id' => $currLiab->id, 'name' => 'الموردين', 'type' => 'liability', 'is_group' => true, 'is_system' => true]);

        $equity = Account::firstOrCreate(['code' => '3'], ['name' => 'حقوق الملكية', 'type' => 'equity', 'is_group' => true, 'is_system' => true]);
        $capital = Account::firstOrCreate(['code' => '3101'], ['parent_id' => $equity->id, 'name' => 'رأس المال والأرصدة الافتتاحية', 'type' => 'equity', 'is_system' => true]);

        $revenues = Account::firstOrCreate(['code' => '4'], ['name' => 'الإيرادات', 'type' => 'revenue', 'is_group' => true, 'is_system' => true]);
        Account::firstOrCreate(['code' => '4101'], ['parent_id' => $revenues->id, 'name' => 'إيرادات طباعة الأوفست', 'type' => 'revenue', 'category' => 'revenue', 'is_system' => true]);
        Account::firstOrCreate(['code' => '4102'], ['parent_id' => $revenues->id, 'name' => 'إيرادات السلك سكرين', 'type' => 'revenue', 'category' => 'revenue', 'is_system' => true]);
        Account::firstOrCreate(['code' => '4103'], ['parent_id' => $revenues->id, 'name' => 'إيرادات اليفط واللافتات', 'type' => 'revenue', 'category' => 'revenue', 'is_system' => true]);
        Account::firstOrCreate(['code' => '4104'], ['parent_id' => $revenues->id, 'name' => 'إيرادات الطباعة الديجيتال', 'type' => 'revenue', 'category' => 'revenue', 'is_system' => true]);
        Account::firstOrCreate(['code' => '4105'], ['parent_id' => $revenues->id, 'name' => 'إيرادات أخرى', 'type' => 'revenue', 'category' => 'revenue', 'is_system' => true]);

        $expenses = Account::firstOrCreate(['code' => '5'], ['name' => 'المصروفات', 'type' => 'expense', 'is_group' => true, 'is_system' => true]);
        Account::firstOrCreate(['code' => '5101'], ['parent_id' => $expenses->id, 'name' => 'مصروف خامات ومشتريات', 'type' => 'expense', 'category' => 'expense', 'is_system' => true]);
        Account::firstOrCreate(['code' => '5102'], ['parent_id' => $expenses->id, 'name' => 'مصروف تشغيل خارجي (Outsource)', 'type' => 'expense', 'category' => 'expense', 'is_system' => true]);
        Account::firstOrCreate(['code' => '5103'], ['parent_id' => $expenses->id, 'name' => 'إيجار وكهرباء', 'type' => 'expense', 'category' => 'expense', 'is_system' => true]);
        Account::firstOrCreate(['code' => '5104'], ['parent_id' => $expenses->id, 'name' => 'رواتب وأجور', 'type' => 'expense', 'category' => 'expense', 'is_system' => true]);
        Account::firstOrCreate(['code' => '5105'], ['parent_id' => $expenses->id, 'name' => 'صيانة ماكينات ومصاريف عمومية', 'type' => 'expense', 'category' => 'expense', 'is_system' => true]);

        if (! JournalEntry::where('reference', 'OB-CASH')->exists()) {
            $accounting->createJournalEntry(
                'رصيد افتتاحي للخزينة والبنك',
                [
                    ['account_id' => $mainCash->id, 'debit' => 25000, 'credit' => 0],
                    ['account_id' => $ahlyBank->id, 'debit' => 50000, 'credit' => 0],
                    ['account_id' => $capital->id, 'debit' => 0, 'credit' => 75000],
                ],
                'OB-CASH'
            );
        }
    }
}
