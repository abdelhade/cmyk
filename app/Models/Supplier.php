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

    public function typeLabel(): string
    {
        return $this->type === 'outsource' ? 'تشغيل خارجي (Outsource)' : 'مورد خامات';
    }
}
