<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Item;
use App\Models\JournalEntryLine;
use App\Models\Order;
use App\Models\OrderStageLog;
use App\Models\OutsourceJob;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierLedgerEntry;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DashboardStatsService
{
    public const PERIODS = [
        '7d' => 'آخر 7 أيام',
        '30d' => 'آخر 30 يوماً',
        '90d' => 'آخر 90 يوماً',
        'year' => 'هذه السنة',
        'all' => 'كل الفترات',
    ];

    private const MONTHS_AR = [
        1 => 'يناير',
        2 => 'فبراير',
        3 => 'مارس',
        4 => 'أبريل',
        5 => 'مايو',
        6 => 'يونيو',
        7 => 'يوليو',
        8 => 'أغسطس',
        9 => 'سبتمبر',
        10 => 'أكتوبر',
        11 => 'نوفمبر',
        12 => 'ديسمبر',
    ];

    public function normalizePeriod(?string $period): string
    {
        $period = (string) $period;

        return array_key_exists($period, self::PERIODS) ? $period : '30d';
    }

    /**
     * @return array{
     *     period: string,
     *     periodLabel: string,
     *     kpis: list<array<string, mixed>>,
     *     financeKpis: list<array<string, mixed>>,
     *     charts: array<string, mixed>,
     *     blockedOrders: Collection<int, Order>,
     *     urgentOrders: Collection<int, Order>,
     *     recentLogs: Collection<int, OrderStageLog>,
     *     topCustomers: list<array{name: string, balance: float, href: string}>,
     *     lowStock: Collection<int, Item>,
     *     pipeline: list<array{stage: int, name: string, count: int, total: float}>
     * }
     */
    public function build(string $period, OrderWorkflowService $workflow): array
    {
        $period = $this->normalizePeriod($period);
        [$from, $to] = $this->range($period);
        [$prevFrom, $prevTo] = $this->previousRange($period, $from, $to);

        $orders = Order::query()->with(['customer', 'changeRequests'])->latest()->get();
        $periodOrders = $this->filterOrders($orders, $from, $to);
        $prevOrders = $prevFrom ? $this->filterOrders($orders, $prevFrom, $prevTo) : collect();

        $blockedOrders = $orders
            ->where('stage', 4)
            ->where('proof_status', 'approved')
            ->filter(fn (Order $o) => ! $workflow->canEnterProduction($o)['allowed'])
            ->values();

        $urgentOrders = $orders->where('stage', '<', 9)->take(8)->values();

        $activeCount = $orders->where('stage', '<', 9)->count();
        $newCount = $orders->whereIn('stage', [1, 2])->count();
        $pendingProofs = $orders->where('stage', 4)->where('proof_status', 'pending')->count();
        $inProduction = $orders->whereIn('stage', [5, 6, 7])->count();
        $readyCount = $orders->where('stage', 8)->count();
        $completedCount = $orders->where('stage', 9)->count();

        $periodValue = round((float) $periodOrders->sum(fn (Order $o) => $o->effectiveTotal()), 2);
        $prevValue = round((float) $prevOrders->sum(fn (Order $o) => $o->effectiveTotal()), 2);

        $leafAccounts = Account::query()->where('is_group', false)->orderBy('code')->get();
        $totalRevenues = round((float) $leafAccounts->where('type', 'revenue')->sum(fn (Account $a) => $a->balance()), 2);
        $totalExpenses = round((float) $leafAccounts->where('type', 'expense')->sum(fn (Account $a) => $a->balance()), 2);
        $netIncome = round($totalRevenues - $totalExpenses, 2);
        $cashAndBanks = round((float) $leafAccounts->whereIn('category', ['cashbox', 'bank'])->sum(fn (Account $a) => $a->balance()), 2);
        $receivable = round((float) $leafAccounts->where('category', 'customer')->sum(fn (Account $a) => $a->balance()), 2);
        $payable = round((float) $leafAccounts->where('category', 'supplier')->sum(fn (Account $a) => $a->balance()), 2);

        $periodRevenue = $this->accountMovement($leafAccounts->where('type', 'revenue'), $from, $to, creditPositive: true);
        $prevRevenue = $prevFrom ? $this->accountMovement($leafAccounts->where('type', 'revenue'), $prevFrom, $prevTo, creditPositive: true) : 0.0;
        $periodExpense = $this->accountMovement($leafAccounts->where('type', 'expense'), $from, $to, creditPositive: false);
        $prevExpense = $prevFrom ? $this->accountMovement($leafAccounts->where('type', 'expense'), $prevFrom, $prevTo, creditPositive: false) : 0.0;

        $periodReceipts = $this->sumLedger(CustomerLedgerEntry::query()->where('entry_type', 'receipt'), 'credit', $from, $to);
        $prevReceipts = $prevFrom ? $this->sumLedger(CustomerLedgerEntry::query()->where('entry_type', 'receipt'), 'credit', $prevFrom, $prevTo) : 0.0;
        $periodPayments = $this->sumLedger(SupplierLedgerEntry::query()->where('entry_type', 'payment'), 'debit', $from, $to);
        $prevPayments = $prevFrom ? $this->sumLedger(SupplierLedgerEntry::query()->where('entry_type', 'payment'), 'debit', $prevFrom, $prevTo) : 0.0;

        $openPo = PurchaseOrder::query()->whereIn('status', ['ordered', 'received', 'invoiced'])->count();
        $invoicedOrders = $orders->where('stage', 9);
        $periodInvoices = $this->filterInvoiced($invoicedOrders, $from, $to);
        $prevInvoices = $prevFrom ? $this->filterInvoiced($invoicedOrders, $prevFrom, $prevTo) : collect();

        $avgWastage = round((float) ($orders->where('wastage_percent', '>', 0)->avg('wastage_percent') ?? 0), 2);
        $outsourceTotal = round((float) OutsourceJob::query()->sum('cost'), 2);

        $requiredDown = round((float) $orders->sum(fn (Order $o) => (float) $o->required_down_payment), 2);
        $paidDown = round((float) $orders->sum(fn (Order $o) => (float) $o->down_payment_paid), 2);
        $collectionRate = $requiredDown > 0 ? round(($paidDown / $requiredDown) * 100, 1) : 0.0;

        $sparkDays = $this->dayKeys(14);
        $compare = $prevFrom !== null;
        $deltaOrNull = fn (float|int $current, float|int $previous): ?float => $compare ? $this->delta($current, $previous) : null;

        $kpis = [
            $this->kpi('active', 'أوامر نشطة', (string) $activeCount, 'غير مكتملة بعد', 'cyan', $deltaOrNull($periodOrders->where('stage', '<', 9)->count(), $prevOrders->where('stage', '<', 9)->count()), $this->dailyOrderCounts($orders, $sparkDays), route('admin.orders.index')),
            $this->kpi('new', 'طلبات جديدة', (string) $newCount, 'مرحلة 1–2', 'cyan', $deltaOrNull($periodOrders->whereIn('stage', [1, 2])->count(), $prevOrders->whereIn('stage', [1, 2])->count()), $this->dailyOrderCounts($orders->whereIn('stage', [1, 2]), $sparkDays), route('admin.orders.index', ['stage' => 1])),
            $this->kpi('proofs', 'بروفات معلّقة', (string) $pendingProofs, 'بانتظار اعتماد العميل', 'amber', null, $this->dailyOrderCounts($orders->where('proof_status', 'pending'), $sparkDays), route('admin.orders.index', ['stage' => 4])),
            $this->kpi('prod', 'قيد الإنتاج', (string) $inProduction, 'تشغيل · تشطيب · جودة', 'emerald', null, $this->dailyOrderCounts($orders->whereIn('stage', [5, 6, 7]), $sparkDays), route('admin.kanban')),
            $this->kpi('blocked', 'محجوب ائتمانياً', (string) $blockedOrders->count(), 'بروفة معتمدة والبوابة مغلقة', 'rose', null, array_fill(0, 14, $blockedOrders->count()), route('admin.orders.index', ['stage' => 4])),
            $this->kpi('ready', 'جاهز للتسليم', (string) $readyCount, 'مرحلة 8', 'amber', null, $this->dailyOrderCounts($orders->where('stage', 8), $sparkDays), route('admin.orders.index', ['stage' => 8])),
            $this->kpi('value', 'قيمة أوامر الفترة', $this->money($periodValue), self::PERIODS[$period], 'magenta', $deltaOrNull($periodValue, $prevValue), $this->dailyOrderValues($orders, $sparkDays), route('admin.orders.index')),
            $this->kpi('collect', 'نسبة تحصيل المقدم', $collectionRate.'%', 'المدفوع مقابل المطلوب', 'emerald', null, $this->dailyReceipts($sparkDays), route('admin.vouchers.index', ['type' => 'receipt'])),
        ];

        $financeKpis = [
            $this->kpi('revenue', 'إيرادات الفترة', $this->money($periodRevenue), 'حركة حسابات الإيراد', 'emerald', $deltaOrNull($periodRevenue, $prevRevenue), $this->dailyAccountMovement($leafAccounts->where('type', 'revenue'), $sparkDays, true), route('admin.reports.index'), false),
            $this->kpi('expense', 'مصروفات الفترة', $this->money($periodExpense), 'حركة حسابات المصروف', 'rose', $deltaOrNull($periodExpense, $prevExpense), $this->dailyAccountMovement($leafAccounts->where('type', 'expense'), $sparkDays, false), route('admin.reports.index'), true),
            $this->kpi('net', 'صافي النتيجة', $this->money($netIncome), 'إيرادات − مصروفات', $netIncome >= 0 ? 'cyan' : 'rose', null, $this->dailyNet($leafAccounts, $sparkDays), route('admin.reports.index')),
            $this->kpi('cash', 'السيولة', $this->money($cashAndBanks), 'صناديق وبنوك', 'cyan', null, array_fill(0, 14, $cashAndBanks), route('admin.accounts.index', ['type' => 'cashbox'])),
            $this->kpi('ar', 'ذمم العملاء', $this->money($receivable), 'مستحق التحصيل', 'magenta', null, array_fill(0, 14, $receivable), route('admin.accounts.index', ['type' => 'customer'])),
            $this->kpi('ap', 'التزامات الموردين', $this->money($payable), 'مستحق السداد', 'amber', null, array_fill(0, 14, $payable), route('admin.accounts.index', ['type' => 'supplier'])),
            $this->kpi('receipts', 'مقبوضات الفترة', $this->money($periodReceipts), 'سندات قبض العملاء', 'emerald', $deltaOrNull($periodReceipts, $prevReceipts), $this->dailyReceipts($sparkDays), route('admin.vouchers.index', ['type' => 'receipt'])),
            $this->kpi('payments', 'مدفوعات الفترة', $this->money($periodPayments), 'سداد الموردين', 'rose', $deltaOrNull($periodPayments, $prevPayments), $this->dailyPayments($sparkDays), route('admin.vouchers.index', ['type' => 'payment']), true),
            $this->kpi('po', 'أوامر شراء مفتوحة', (string) $openPo, 'لم تُسدَّد بعد', 'amber', null, $this->dailyPoCounts($sparkDays), route('admin.po.index')),
            $this->kpi('invoices', 'فواتير بيع الفترة', (string) $periodInvoices->count(), 'أوامر مكتملة ومفوترة', 'cyan', $deltaOrNull($periodInvoices->count(), $prevInvoices->count()), $this->dailyInvoiceCounts($invoicedOrders, $sparkDays), route('admin.sales-invoices.index')),
            $this->kpi('waste', 'متوسط الهالك', $avgWastage.'%', 'من الأوامر المسجّلة', 'amber', null, array_fill(0, 14, $avgWastage), route('admin.reports.index')),
            $this->kpi('outsource', 'تشغيل خارجي', $this->money($outsourceTotal), 'تكلفة الأعمال الخارجية', 'magenta', null, array_fill(0, 14, $outsourceTotal), route('admin.reports.index')),
        ];

        $monthKeys = $this->monthKeys(6);
        $pipeline = collect(Order::STAGES)->map(function (array $meta, int $stage) use ($orders) {
            $subset = $orders->where('stage', $stage);

            return [
                'stage' => $stage,
                'name' => $meta['name'],
                'count' => $subset->count(),
                'total' => round((float) $subset->sum(fn (Order $o) => $o->effectiveTotal()), 2),
            ];
        })->values()->all();

        $activityMix = $this->activityMix($periodOrders->isEmpty() ? $orders : $periodOrders);
        $proofMix = $this->proofMix($orders);
        $poMix = $this->poMix();
        $topCustomers = $this->topCustomers();
        $stockBars = $this->stockBars();

        $charts = [
            'ordersTrend' => [
                'labels' => array_map(fn (string $ym) => $this->monthLabel($ym), $monthKeys),
                'counts' => array_map(fn (string $ym) => $orders->filter(fn (Order $o) => $o->created_at?->format('Y-m') === $ym)->count(), $monthKeys),
                'values' => array_map(fn (string $ym) => round((float) $orders->filter(fn (Order $o) => $o->created_at?->format('Y-m') === $ym)->sum(fn (Order $o) => $o->effectiveTotal()), 2), $monthKeys),
            ],
            'financeTrend' => [
                'labels' => array_map(fn (string $ym) => $this->monthLabel($ym), $monthKeys),
                'revenue' => array_map(fn (string $ym) => $this->monthAccountMovement($leafAccounts->where('type', 'revenue'), $ym, true), $monthKeys),
                'expense' => array_map(fn (string $ym) => $this->monthAccountMovement($leafAccounts->where('type', 'expense'), $ym, false), $monthKeys),
            ],
            'cashFlow' => [
                'labels' => array_map(fn (string $ym) => $this->monthLabel($ym), $monthKeys),
                'receipts' => array_map(fn (string $ym) => $this->monthLedger(CustomerLedgerEntry::query()->where('entry_type', 'receipt'), 'credit', $ym), $monthKeys),
                'payments' => array_map(fn (string $ym) => $this->monthLedger(SupplierLedgerEntry::query()->where('entry_type', 'payment'), 'debit', $ym), $monthKeys),
            ],
            'stages' => [
                'labels' => array_map(fn (array $row) => $row['stage'].'. '.$row['name'], $pipeline),
                'counts' => array_map(fn (array $row) => $row['count'], $pipeline),
                'values' => array_map(fn (array $row) => $row['total'], $pipeline),
            ],
            'activity' => $activityMix,
            'proofs' => $proofMix,
            'purchase' => $poMix,
            'balances' => [
                'labels' => ['السيولة', 'ذمم العملاء', 'التزامات الموردين'],
                'values' => [$cashAndBanks, $receivable, $payable],
            ],
            'topCustomers' => [
                'labels' => array_column($topCustomers, 'name'),
                'values' => array_column($topCustomers, 'balance'),
            ],
            'radar' => [
                'labels' => array_map(fn (array $row) => $row['name'], $pipeline),
                'values' => array_map(fn (array $row) => $row['count'], $pipeline),
            ],
            'stock' => $stockBars,
            'collection' => [
                'labels' => ['مقدم محصّل', 'مقدم متبقي'],
                'values' => [$paidDown, max(0, round($requiredDown - $paidDown, 2))],
            ],
        ];

        $recentLogs = OrderStageLog::query()
            ->with(['order.customer', 'user'])
            ->latest()
            ->limit(8)
            ->get();

        $lowStock = Item::query()
            ->where('is_active', true)
            ->where('stock_qty', '<=', 5)
            ->orderBy('stock_qty')
            ->limit(6)
            ->get();

        return [
            'period' => $period,
            'periodLabel' => self::PERIODS[$period],
            'kpis' => $kpis,
            'financeKpis' => $financeKpis,
            'charts' => $charts,
            'blockedOrders' => $blockedOrders,
            'urgentOrders' => $urgentOrders,
            'recentLogs' => $recentLogs,
            'topCustomers' => $topCustomers,
            'lowStock' => $lowStock,
            'pipeline' => $pipeline,
            'completedCount' => $completedCount,
        ];
    }

    /**
     * @return array{0: ?Carbon, 1: Carbon}
     */
    private function range(string $period): array
    {
        $to = now()->endOfDay();

        return match ($period) {
            '7d' => [now()->subDays(6)->startOfDay(), $to],
            '90d' => [now()->subDays(89)->startOfDay(), $to],
            'year' => [now()->startOfYear(), $to],
            'all' => [null, $to],
            default => [now()->subDays(29)->startOfDay(), $to],
        };
    }

    /**
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function previousRange(string $period, ?Carbon $from, Carbon $to): array
    {
        if ($period === 'all' || $from === null) {
            return [null, null];
        }

        $days = $from->diffInDays($to) + 1;
        $prevTo = $from->copy()->subDay()->endOfDay();
        $prevFrom = $prevTo->copy()->subDays($days - 1)->startOfDay();

        return [$prevFrom, $prevTo];
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @return Collection<int, Order>
     */
    private function filterOrders(Collection $orders, ?Carbon $from, Carbon $to): Collection
    {
        return $orders->filter(function (Order $order) use ($from, $to) {
            if (! $order->created_at) {
                return false;
            }

            if ($from && $order->created_at->lt($from)) {
                return false;
            }

            return $order->created_at->lte($to);
        })->values();
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @return Collection<int, Order>
     */
    private function filterInvoiced(Collection $orders, ?Carbon $from, Carbon $to): Collection
    {
        return $orders->filter(function (Order $order) use ($from, $to) {
            $at = $order->invoiced_at ?? $order->updated_at;
            if (! $at) {
                return false;
            }
            if ($from && $at->lt($from)) {
                return false;
            }

            return $at->lte($to);
        })->values();
    }

    /**
     * @param  Collection<int, Account>  $accounts
     */
    private function accountMovement(Collection $accounts, ?Carbon $from, Carbon $to, bool $creditPositive): float
    {
        $ids = $accounts->pluck('id')->all();
        if ($ids === []) {
            return 0.0;
        }

        $query = JournalEntryLine::query()->whereIn('account_id', $ids);
        if ($from) {
            $query->whereHas('journalEntry', fn ($q) => $q->whereBetween('entry_date', [$from->toDateString(), $to->toDateString()]));
        } else {
            $query->whereHas('journalEntry', fn ($q) => $q->whereDate('entry_date', '<=', $to->toDateString()));
        }

        $debit = (float) (clone $query)->sum('debit');
        $credit = (float) $query->sum('credit');

        return round($creditPositive ? ($credit - $debit) : ($debit - $credit), 2);
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<\Illuminate\Database\Eloquent\Model>  $query
     */
    private function sumLedger($query, string $column, ?Carbon $from, Carbon $to): float
    {
        if ($from) {
            $query->whereBetween('entry_date', [$from->toDateString(), $to->toDateString()]);
        } else {
            $query->whereDate('entry_date', '<=', $to->toDateString());
        }

        return round((float) $query->sum($column), 2);
    }

    /**
     * @return list<string>
     */
    private function dayKeys(int $days): array
    {
        $keys = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $keys[] = now()->subDays($i)->toDateString();
        }

        return $keys;
    }

    /**
     * @return list<string>
     */
    private function monthKeys(int $months): array
    {
        $keys = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $keys[] = now()->subMonths($i)->format('Y-m');
        }

        return $keys;
    }

    private function monthLabel(string $ym): string
    {
        [$year, $month] = array_map('intval', explode('-', $ym));

        return (self::MONTHS_AR[$month] ?? $ym).' '.$year;
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @param  list<string>  $days
     * @return list<int>
     */
    private function dailyOrderCounts(Collection $orders, array $days): array
    {
        return array_map(function (string $day) use ($orders) {
            return $orders->filter(fn (Order $o) => $o->created_at?->toDateString() === $day)->count();
        }, $days);
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @param  list<string>  $days
     * @return list<float>
     */
    private function dailyOrderValues(Collection $orders, array $days): array
    {
        return array_map(function (string $day) use ($orders) {
            return round((float) $orders->filter(fn (Order $o) => $o->created_at?->toDateString() === $day)->sum(fn (Order $o) => $o->effectiveTotal()), 2);
        }, $days);
    }

    /**
     * @param  list<string>  $days
     * @return list<float>
     */
    private function dailyReceipts(array $days): array
    {
        $rows = CustomerLedgerEntry::query()
            ->where('entry_type', 'receipt')
            ->whereIn('entry_date', $days)
            ->get()
            ->groupBy(fn (CustomerLedgerEntry $e) => $e->entry_date->toDateString());

        return array_map(fn (string $day) => round((float) ($rows->get($day)?->sum('credit') ?? 0), 2), $days);
    }

    /**
     * @param  list<string>  $days
     * @return list<float>
     */
    private function dailyPayments(array $days): array
    {
        $rows = SupplierLedgerEntry::query()
            ->where('entry_type', 'payment')
            ->whereIn('entry_date', $days)
            ->get()
            ->groupBy(fn (SupplierLedgerEntry $e) => $e->entry_date->toDateString());

        return array_map(fn (string $day) => round((float) ($rows->get($day)?->sum('debit') ?? 0), 2), $days);
    }

    /**
     * @param  Collection<int, Account>  $accounts
     * @param  list<string>  $days
     * @return list<float>
     */
    private function dailyAccountMovement(Collection $accounts, array $days, bool $creditPositive): array
    {
        $ids = $accounts->pluck('id')->all();
        if ($ids === []) {
            return array_fill(0, count($days), 0);
        }

        $lines = JournalEntryLine::query()
            ->with('journalEntry')
            ->whereIn('account_id', $ids)
            ->whereHas('journalEntry', fn ($q) => $q->whereIn('entry_date', $days))
            ->get()
            ->groupBy(fn (JournalEntryLine $line) => optional($line->journalEntry?->entry_date)->toDateString());

        return array_map(function (string $day) use ($lines, $creditPositive) {
            $subset = $lines->get($day, collect());
            $debit = (float) $subset->sum('debit');
            $credit = (float) $subset->sum('credit');

            return round($creditPositive ? ($credit - $debit) : ($debit - $credit), 2);
        }, $days);
    }

    /**
     * @param  Collection<int, Account>  $accounts
     * @param  list<string>  $days
     * @return list<float>
     */
    private function dailyNet(Collection $accounts, array $days): array
    {
        $revenue = $this->dailyAccountMovement($accounts->where('type', 'revenue'), $days, true);
        $expense = $this->dailyAccountMovement($accounts->where('type', 'expense'), $days, false);

        return array_map(fn (int $i) => round($revenue[$i] - $expense[$i], 2), array_keys($revenue));
    }

    /**
     * @param  list<string>  $days
     * @return list<int>
     */
    private function dailyPoCounts(array $days): array
    {
        $orders = PurchaseOrder::query()->whereNotNull('ordered_at')->get();

        return array_map(fn (string $day) => $orders->filter(fn (PurchaseOrder $po) => $po->ordered_at?->toDateString() === $day)->count(), $days);
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @param  list<string>  $days
     * @return list<int>
     */
    private function dailyInvoiceCounts(Collection $orders, array $days): array
    {
        return array_map(function (string $day) use ($orders) {
            return $orders->filter(function (Order $o) use ($day) {
                $at = $o->invoiced_at ?? $o->updated_at;

                return $at?->toDateString() === $day;
            })->count();
        }, $days);
    }

    /**
     * @param  Collection<int, Account>  $accounts
     */
    private function monthAccountMovement(Collection $accounts, string $ym, bool $creditPositive): float
    {
        $from = Carbon::createFromFormat('Y-m-d', $ym.'-01')->startOfMonth();
        $to = $from->copy()->endOfMonth();

        return $this->accountMovement($accounts, $from, $to, $creditPositive);
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<\Illuminate\Database\Eloquent\Model>  $query
     */
    private function monthLedger($query, string $column, string $ym): float
    {
        $from = Carbon::createFromFormat('Y-m-d', $ym.'-01')->startOfMonth();
        $to = $from->copy()->endOfMonth();

        return $this->sumLedger($query, $column, $from, $to);
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @return array{labels: list<string>, values: list<int>, totals: list<float>}
     */
    private function activityMix(Collection $orders): array
    {
        $map = [
            'offset' => 'أوفست',
            'screen' => 'سلك سكرين',
            'signage' => 'يفط ولافتات',
            'digital' => 'طباعة ديجيتال',
        ];

        $labels = [];
        $values = [];
        $totals = [];

        foreach ($map as $key => $label) {
            $subset = $orders->where('activity_type', $key);
            $labels[] = $label;
            $values[] = $subset->count();
            $totals[] = round((float) $subset->sum(fn (Order $o) => $o->effectiveTotal()), 2);
        }

        return compact('labels', 'values', 'totals');
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @return array{labels: list<string>, values: list<int>}
     */
    private function proofMix(Collection $orders): array
    {
        $map = [
            'none' => 'بدون بروفة',
            'pending' => 'بانتظار العميل',
            'approved' => 'معتمدة',
            'revision_requested' => 'مطلوب تعديل',
        ];

        $labels = [];
        $values = [];
        foreach ($map as $key => $label) {
            $labels[] = $label;
            $values[] = $orders->where('proof_status', $key)->count();
        }

        return compact('labels', 'values');
    }

    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    private function poMix(): array
    {
        $map = [
            'ordered' => 'طلب شراء',
            'received' => 'تم الاستلام',
            'invoiced' => 'فاتورة مورد',
            'paid' => 'تم السداد',
        ];

        $counts = PurchaseOrder::query()->selectRaw('status, COUNT(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');

        $labels = [];
        $values = [];
        foreach ($map as $key => $label) {
            $labels[] = $label;
            $values[] = (int) ($counts[$key] ?? 0);
        }

        return compact('labels', 'values');
    }

    /**
     * @return list<array{name: string, balance: float, href: string}>
     */
    private function topCustomers(): array
    {
        return Customer::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Customer $c) => [
                'name' => $c->name,
                'balance' => $c->currentBalance(),
                'href' => route('admin.customers.show', $c),
            ])
            ->sortByDesc('balance')
            ->take(5)
            ->values()
            ->all();
    }

    /**
     * @return array{labels: list<string>, values: list<float>}
     */
    private function stockBars(): array
    {
        $items = Item::query()->where('is_active', true)->orderByDesc('stock_qty')->limit(8)->get();

        return [
            'labels' => $items->pluck('name')->all(),
            'values' => $items->map(fn (Item $item) => (float) $item->stock_qty)->all(),
        ];
    }

    /**
     * @param  list<int|float>  $spark
     * @return array<string, mixed>
     */
    private function kpi(
        string $key,
        string $label,
        string $display,
        string $hint,
        string $tone,
        ?float $delta,
        array $spark,
        string $href,
        bool $invertDelta = false,
    ): array {
        return [
            'key' => $key,
            'label' => $label,
            'display' => $display,
            'hint' => $hint,
            'tone' => $tone,
            'delta' => $delta,
            'spark' => array_values($spark),
            'href' => $href,
            'invertDelta' => $invertDelta,
        ];
    }

    private function delta(float|int $current, float|int $previous): ?float
    {
        if ($previous == 0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / abs($previous)) * 100, 1);
    }

    private function money(float $amount): string
    {
        return number_format($amount, 2).' ج.م';
    }
}
