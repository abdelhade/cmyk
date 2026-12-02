<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerLedgerEntry extends Model
{
    protected $fillable = [
        'customer_id',
        'order_id',
        'entry_type',
        'reference',
        'description',
        'debit',
        'credit',
        'entry_date',
    ];

    protected function casts(): array
    {
        return [
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
            'entry_date' => 'date',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function typeLabel(): string
    {
        return match ($this->entry_type) {
            'opening' => 'رصيد افتتاحي',
            'invoice' => 'فاتورة مبيعات',
            'receipt' => 'سند قبض',
            'credit_note' => 'إشعار خصم',
            'return' => 'مرتجع',
            default => $this->entry_type,
        };
    }
}
