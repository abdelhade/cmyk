<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Customer;
use App\Models\CustomerCategory;
use App\Models\CustomerLedgerEntry;
use App\Models\JournalEntry;
use App\Services\AccountingService;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $accounting = app(AccountingService::class);
        $capital = Account::where('code', '3101')->firstOrFail();
        $revOffset = Account::where('code', '4101')->firstOrFail();
        $ahlyBank = Account::where('code', '110201')->firstOrFail();

        $wholesale = CustomerCategory::firstOrCreate(['name' => 'جملة']);
        $retail = CustomerCategory::firstOrCreate(['name' => 'تجزئة']);
        CustomerCategory::firstOrCreate(['name' => 'وكيل']);

        $alnoor = Customer::firstOrCreate(
            ['name' => 'شركة النور للتجارة'],
            [
                'phone' => '01012345678',
                'tax_number' => '310-445-890',
                'payment_terms' => 'آجل 15 يوم',
                'price_list_name' => 'أسعار VIP',
                'customer_category_id' => $wholesale->id,
                'classification' => $wholesale->name,
                'credit_limit' => 50000,
                'opening_balance' => 5000,
            ]
        );
        $alnoorAcc = $accounting->ensureCustomerAccount($alnoor);

        CustomerLedgerEntry::firstOrCreate(
            ['customer_id' => $alnoor->id, 'reference' => 'OB-001'],
            [
                'entry_type' => 'opening',
                'description' => 'رصيد افتتاحي',
                'debit' => 5000,
                'credit' => 0,
                'entry_date' => now()->subDays(12)->toDateString(),
            ]
        );

        CustomerLedgerEntry::firstOrCreate(
            ['customer_id' => $alnoor->id, 'reference' => 'INV-2026-0041'],
            [
                'entry_type' => 'invoice',
                'description' => 'فاتورة مبيعات سابقة — مطبوعات أوفست',
                'debit' => 12500,
                'credit' => 0,
                'entry_date' => now()->subDays(8)->toDateString(),
            ]
        );

        CustomerLedgerEntry::firstOrCreate(
            ['customer_id' => $alnoor->id, 'reference' => 'RCV-0318'],
            [
                'entry_type' => 'receipt',
                'description' => 'سند قبض تحويل بنكي',
                'debit' => 0,
                'credit' => 3000,
                'entry_date' => now()->subDays(4)->toDateString(),
            ]
        );

        if (! JournalEntry::where('reference', 'INV-2026-0041')->exists()) {
            $accounting->createJournalEntry('رصيد افتتاحي وفواتير سابقة — شركة النور', [
                ['account_id' => $alnoorAcc->id, 'debit' => 17500, 'credit' => 0],
                ['account_id' => $capital->id, 'debit' => 0, 'credit' => 5000],
                ['account_id' => $revOffset->id, 'debit' => 0, 'credit' => 12500],
            ], 'INV-2026-0041');
        }

        if (! JournalEntry::where('reference', 'RCV-0318')->exists()) {
            $accounting->createJournalEntry('سند قبض تحويل بنكي — شركة النور', [
                ['account_id' => $ahlyBank->id, 'debit' => 3000, 'credit' => 0],
                ['account_id' => $alnoorAcc->id, 'debit' => 0, 'credit' => 3000],
            ], 'RCV-0318');
        }

        $alwadi = Customer::firstOrCreate(
            ['name' => 'شركة الوادي'],
            [
                'phone' => '01198765432',
                'tax_number' => '412-901-220',
                'payment_terms' => '50% مقدم',
                'price_list_name' => 'قياسي',
                'customer_category_id' => $retail->id,
                'classification' => $retail->name,
                'credit_limit' => 10000,
                'opening_balance' => 11200,
            ]
        );
        $alwadiAcc = $accounting->ensureCustomerAccount($alwadi);

        CustomerLedgerEntry::firstOrCreate(
            ['customer_id' => $alwadi->id, 'reference' => 'OB-002'],
            [
                'entry_type' => 'opening',
                'description' => 'رصيد مستحق مرحل',
                'debit' => 11200,
                'credit' => 0,
                'entry_date' => now()->subDays(10)->toDateString(),
            ]
        );

        if (! JournalEntry::where('reference', 'OB-002')->exists()) {
            $accounting->createJournalEntry('رصيد افتتاحي مرحل — شركة الوادي', [
                ['account_id' => $alwadiAcc->id, 'debit' => 11200, 'credit' => 0],
                ['account_id' => $capital->id, 'debit' => 0, 'credit' => 11200],
            ], 'OB-002');
        }
    }
}
