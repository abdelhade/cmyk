<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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

    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class);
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

    /**
     * Compute balances for multiple leaf accounts in a single aggregated query.
     *
     * @param  iterable<int, self>  $accounts
     * @return array<int, float>
     */
    public static function balancesFor(iterable $accounts): array
    {
        $leafAccounts = [];
        foreach ($accounts as $account) {
            if (! $account->is_group) {
                $leafAccounts[$account->id] = $account;
            }
        }

        if ($leafAccounts === []) {
            return [];
        }

        $rows = JournalEntryLine::query()
            ->whereIn('account_id', array_keys($leafAccounts))
            ->selectRaw('account_id, COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit')
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');

        $balances = [];
        foreach ($leafAccounts as $id => $account) {
            $row = $rows->get($id);
            $debit = (float) ($row->total_debit ?? 0);
            $credit = (float) ($row->total_credit ?? 0);
            $balances[$id] = round($account->isDebitNormal() ? ($debit - $credit) : ($credit - $debit), 2);
        }

        return $balances;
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

    public function ensureStatementToken(): string
    {
        if (! $this->statement_token) {
            $token = bin2hex(random_bytes(24));
            $this->update(['statement_token' => $token]);
        }

        return (string) $this->statement_token;
    }

    public function statementCodeHash(): string
    {
        return self::hmacFor($this->ensureStatementToken(), 'code', (string) $this->code);
    }

    public function statementIdHash(): string
    {
        return self::hmacFor($this->ensureStatementToken(), 'id', (string) $this->id);
    }

    public static function findByStatementHashes(string $codeHash, string $idHash): ?self
    {
        if (
            strlen($codeHash) !== 64
            || strlen($idHash) !== 64
            || ! ctype_xdigit($codeHash)
            || ! ctype_xdigit($idHash)
        ) {
            return null;
        }

        $givenCode = strtolower($codeHash);
        $givenId = strtolower($idHash);

        $candidates = static::query()
            ->where('is_group', false)
            ->whereNotNull('statement_token')
            ->get(['id', 'code', 'statement_token']);

        foreach ($candidates as $candidate) {
            $secret = (string) $candidate->statement_token;
            $expectedCode = self::hmacFor($secret, 'code', (string) $candidate->code);
            $expectedId = self::hmacFor($secret, 'id', (string) $candidate->id);

            if (hash_equals($expectedCode, $givenCode) && hash_equals($expectedId, $givenId)) {
                return static::query()->where('is_group', false)->find($candidate->id);
            }
        }

        return null;
    }

    private static function hmacFor(string $secret, string $scope, string $value): string
    {
        return hash_hmac('sha256', "{$scope}:{$value}:{$secret}", (string) config('app.key', ''));
    }
}
