<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    protected $fillable = [
        'parent_id',
        'code',
        'name',
        'type',
        'category',
        'is_group',
        'is_system',
        'is_active',
        'statement_token',
    ];

    protected function casts(): array
    {
        return [
            'is_group' => 'boolean',
            'is_system' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Account::class, 'parent_id')->orderBy('code');
    }

    public function journalLines(): HasMany
    {
        return $this->hasMany(JournalEntryLine::class);
    }

    public function isDebitNormal(): bool
    {
        return in_array($this->type, ['asset', 'expense'], true);
    }

    public function balance(): float
    {
        if ($this->is_group) {
            return round((float) $this->children->sum(fn (Account $child) => $child->balance()), 2);
        }

        $totals = $this->journalLines()
            ->selectRaw('COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit')
            ->first();

        $debit = (float) ($totals->total_debit ?? 0);
        $credit = (float) ($totals->total_credit ?? 0);

        return round($this->isDebitNormal() ? ($debit - $credit) : ($credit - $debit), 2);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'asset' => 'أصول',
            'liability' => 'خصوم',
            'equity' => 'حقوق ملكية',
            'revenue' => 'إيرادات',
            'expense' => 'مصروفات',
            default => $this->type,
        };
    }

    public function categoryLabel(): string
    {
        return match ($this->category) {
            'cashbox' => 'صندوق / خزينة',
            'bank' => 'بنك',
            'customer' => 'عميل',
            'supplier' => 'مورد',
            'warehouse' => 'مخزن',
            'employee' => 'موظف',
            'revenue' => 'إيراد',
            'expense' => 'مصروف',
            default => $this->is_group ? 'حساب رئيسي' : 'حساب فرعي',
        };
    }
}
