<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    protected $fillable = [
        'supplier_id',
        'po_number',
        'status',
        'total_amount',
        'paid_amount',
        'notes',
        'ordered_at',
        'received_at',
        'invoiced_at',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'ordered_at' => 'datetime',
            'received_at' => 'datetime',
            'invoiced_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseOrderLine::class)->orderBy('sort_order')->orderBy('id');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'ordered' => 'طلب شراء (PO)',
            'received' => 'تم الاستلام المخزني',
            'invoiced' => 'فاتورة مورد',
            'paid' => 'تم السداد',
            default => $this->status,
        };
    }
}
