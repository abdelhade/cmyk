<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $fillable = ['account_id', 'name', 'type', 'phone', 'specialty', 'opening_balance'];

    protected function casts(): array
    {
        return ['opening_balance' => 'decimal:2'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class)->latest();
    }

    public function outsourceJobs(): HasMany
    {
        return $this->hasMany(OutsourceJob::class)->latest();
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(SupplierLedgerEntry::class)->orderBy('entry_date')->orderBy('id');
    }

    public function currentBalance(): float
    {
        $totals = $this->ledgerEntries()
            ->reorder()
            ->selectRaw('COALESCE(SUM(credit), 0) as total_credit, COALESCE(SUM(debit), 0) as total_debit')
            ->first();

        return round((float) ($totals->total_credit ?? 0) - (float) ($totals->total_debit ?? 0), 2);
    }

    /**
     * Fetch current ledger balances for multiple suppliers in a single query.
     *
     * @param  list<int>  $supplierIds
     * @return array<int, float>
     */
    public static function balancesForIds(array $supplierIds): array
    {
        $ids = array_values(array_unique(array_filter($supplierIds)));
        if ($ids === []) {
            return [];
        }

        $rows = SupplierLedgerEntry::query()
            ->whereIn('supplier_id', $ids)
            ->selectRaw('supplier_id, COALESCE(SUM(credit), 0) - COALESCE(SUM(debit), 0) as balance')
            ->groupBy('supplier_id')
            ->pluck('balance', 'supplier_id');

        $balances = [];
        foreach ($ids as $id) {
            $balances[(int) $id] = round((float) ($rows[$id] ?? 0), 2);
        }

        return $balances;
    }

    public function typeLabel(): string
    {
        return $this->type === 'outsource' ? 'تشغيل خارجي (Outsource)' : 'مورد خامات';
    }
}
