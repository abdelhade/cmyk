<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierLedgerEntry;
use App\Services\AccountingService;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $accounting = app(AccountingService::class);
        $expMaterials = Account::where('code', '5101')->firstOrFail();

        $paperSupplier = Supplier::firstOrCreate(
            ['name' => 'شركة الورق المتحدة'],
            [
                'type' => 'material',
                'phone' => '01200112233',
                'specialty' => 'ورق كوشيه وأحبار أوفست',
                'opening_balance' => 0,
            ]
        );
        $paperSupAcc = $accounting->ensureSupplierAccount($paperSupplier);

        $outsourceSupplier = Supplier::firstOrCreate(
            ['name' => 'مطبعة السلام للتشطيب'],
            [
                'type' => 'outsource',
                'phone' => '01099887766',
                'specialty' => 'تكسير وسلوفان وقص ليزر',
                'opening_balance' => 0,
            ]
        );
        $accounting->ensureSupplierAccount($outsourceSupplier);

        $po = PurchaseOrder::firstOrCreate(
            ['po_number' => 'PO-2026-0509'],
            [
                'supplier_id' => $paperSupplier->id,
                'status' => 'received',
                'total_amount' => 8500,
                'notes' => '50 رزمة كوشيه 150 جم + أحبار CMYK',
                'ordered_at' => now()->subDays(3),
                'received_at' => now()->subDay(),
            ]
        );

        SupplierLedgerEntry::firstOrCreate(
            [
                'supplier_id' => $paperSupplier->id,
                'reference' => 'PO-2026-0509',
                'entry_type' => 'invoice',
            ],
            [
                'purchase_order_id' => $po->id,
                'description' => 'استلام خامات ورق وأحبار',
                'debit' => 0,
                'credit' => 8500,
                'entry_date' => now()->subDay()->toDateString(),
            ]
        );

        if (! JournalEntry::where('reference', 'PO-2026-0509')->exists()) {
            $accounting->createJournalEntry('استلام خامات ورق وأحبار PO-2026-0509', [
                ['account_id' => $expMaterials->id, 'debit' => 8500, 'credit' => 0],
                ['account_id' => $paperSupAcc->id, 'debit' => 0, 'credit' => 8500],
            ], 'PO-2026-0509');
        }
    }
}
