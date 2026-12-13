<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'user_id',
        'account_id',
        'customer_category_id',
        'name',
        'phone',
        'address',
        'classification',
        'tax_number',
        'payment_terms',
        'price_list_name',
        'credit_limit',
        'opening_balance',
    ];

    protected function casts(): array
    {
        return [
            'credit_limit' => 'decimal:2',
            'opening_balance' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CustomerCategory::class, 'customer_category_id');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(CustomerLedgerEntry::class)->orderBy('entry_date')->orderBy('id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->latest();
    }

    public function currentBalance(): float
    {
        $totals = $this->ledgerEntries()
            ->reorder()
            ->selectRaw('COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit')
            ->first();

        return round((float) ($totals->total_debit ?? 0) - (float) ($totals->total_credit ?? 0), 2);
    }

    public function availableCredit(): float
    {
        return round((float) $this->credit_limit - $this->currentBalance(), 2);
    }
}
