<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutsourceJob extends Model
{
    protected $fillable = ['order_id', 'supplier_id', 'task_name', 'cost', 'status', 'notes'];

    protected function casts(): array
    {
        return ['cost' => 'decimal:2'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
