<?php

namespace App\Services;

use App\Models\Account;
use App\Models\ActivityType;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Item;
use App\Models\JournalEntryLine;
use App\Models\Order;
use App\Models\OrderChangeRequest;
use App\Models\OrderStageLog;
use App\Models\OutsourceJob;
use App\Models\PurchaseOrder;
use App\Models\SupplierLedgerEntry;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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
     *     pipeline: list<array{stage: int, name: string, count: int, total: float}>,
     *     completedCount: int
     * }
     */
    public function build(string $period, OrderWorkflowService $workflow): array
    {
        $period = $this->normalizePeriod($period);
        [$from, $to] = $this->range($period);
        [$prevFrom, $prevTo] = $this->previousRange($period, $from, $to);

        $stageAggregates = $this->ordersWithApprovedExtrasQuery()
            ->selectRaw('orders.stage, COUNT(*) as order_count, COALESCE(SUM('.$this->effectiveTotalSql().'), 0) as total_value')
            ->groupBy('orders.stage')
            ->get()
            ->keyBy('stage');

        $pipeline = collect(Order::STAGES)->map(function (array $meta, int $stage) use ($stageAggregates) {
            $row = $stageAggregates->get($stage);

            return [
                'stage' => $stage,
                'name' => $meta['name'],
                'count' => (int) ($row->order_count ?? 0),
                'total' => round((float) ($row->total_value ?? 0), 2),
            ];
        })->values()->all();

        $countStages = static function (array $stages) use ($stageAggregates): int {
            $sum = 0;
            foreach ($stages as $s) {
                $sum += (int) ($stageAggregates->get($s)->order_count ?? 0);
            }

            return $sum;
        };

        $newCount = $countStages([1, 2]);
        $inProduction = $countStages([5, 6, 7]);
        $readyCount = $countStages([8]);
        $completedCount = $countStages([9]);
        $activeCount = $countStages([1, 2, 3, 4, 5, 6, 7, 8]);

        $orderScalars = Order::query()
            ->selectRaw("
                SUM(CASE WHEN stage = 4 AND proof_status = 'pending' THEN 1 ELSE 0 END) as pending_proofs,
                COALESCE(SUM(required_down_payment), 0) as required_down,
                COALESCE(SUM(down_payment_paid), 0) as paid_down,
                AVG(CASE WHEN wastage_percent > 0 THEN wastage_percent END) as avg_wastage
            ")
            ->first();

        $pendingProofs = (int) ($orderScalars->pending_proofs ?? 0);
        $requiredDown = round((float) ($orderScalars->required_down ?? 0), 2);
        $paidDown = round((float) ($orderScalars->paid_down ?? 0), 2);
        $avgWastage = round((float) ($orderScalars->avg_wastage ?? 0), 2);
        $collectionRate = $requiredDown > 0 ? round(($paidDown / $requiredDown) * 100, 1) : 0.0;

        $periodStats = $this->orderPeriodSummary($from, $to);
        $prevStats = $prevFrom ? $this->orderPeriodSummary($prevFrom, $prevTo) : $this->emptyOrderPeriodSummary();

        $periodInvoicesCount = $this->invoicedOrderCount($from, $to);
        $prevInvoicesCount = $prevFrom ? $this->invoicedOrderCount($prevFrom, $prevTo) : 0;

        $blockedCandidates = Order::query()
            ->with(['customer', 'changeRequests'])
            ->where('stage', 4)
            ->where('proof_status', 'approved')
            ->where('credit_exception', false)
            ->latest()
            ->get();

        $blockedCustomerBalances = Customer::balancesForIds($blockedCandidates->pluck('customer_id')->all());
        $blockedOrders = $blockedCandidates
            ->filter(fn (Order $o) => ! $workflow->canEnterProduction($o, $blockedCustomerBalances[$o->customer_id] ?? 0.0)['allowed'])
            ->values();

        $urgentOrders = Order::query()
            ->with(['customer', 'changeRequests'])
            ->where('stage', '<', 9)
            ->latest()
            ->limit(8)
            ->get();

        $leafAccounts = Account::query()->where('is_group', false)->orderBy('code')->get();
        $accountBalances = Account::balancesFor($leafAccounts);
        $sumAccountBalances = static fn (Collection $accounts): float => round(
            (float) $accounts->sum(fn (Account $a) => $accountBalances[$a->id] ?? 0.0),
            2
        );

        $revenueAccounts = $leafAccounts->where('type', 'revenue');
        $expenseAccounts = $leafAccounts->where('type', 'expense');

        $totalRevenues = $sumAccountBalances($revenueAccounts);
        $totalExpenses = $sumAccountBalances($expenseAccounts);
        $netIncome = round($totalRevenues - $totalExpenses, 2);
        $cashAndBanks = $sumAccountBalances($leafAccounts->whereIn('category', ['cashbox', 'bank']));
        $receivable = $sumAccountBalances($leafAccounts->where('category', 'customer'));
        $payable = $sumAccountBalances($leafAccounts->where('category', 'supplier'));

        $periodRevenue = $this->accountMovement($revenueAccounts, $from, $to, creditPositive: true);
        $prevRevenue = $prevFrom ? $this->accountMovement($revenueAccounts, $prevFrom, $prevTo, creditPositive: true) : 0.0;
        $periodExpense = $this->accountMovement($expenseAccounts, $from, $to, creditPositive: false);
        $prevExpense = $prevFrom ? $this->accountMovement($expenseAccounts, $prevFrom, $prevTo, creditPositive: false) : 0.0;

        $periodReceipts = $this->sumLedger(CustomerLedgerEntry::query()->where('entry_type', 'receipt'), 'credit', $from, $to);
        $prevReceipts = $prevFrom ? $this->sumLedger(CustomerLedgerEntry::query()->where('entry_type', 'receipt'), 'credit', $prevFrom, $prevTo) : 0.0;
        $periodPayments = $this->sumLedger(SupplierLedgerEntry::query()->where('entry_type', 'payment'), 'debit', $from, $to);
        $prevPayments = $prevFrom ? $this->sumLedger(SupplierLedgerEntry::query()->where('entry_type', 'payment'), 'debit', $prevFrom, $prevTo) : 0.0;

        $openPo = PurchaseOrder::query()->whereIn('status', ['ordered', 'received', 'invoiced'])->count();
        $outsourceTotal = round((float) OutsourceJob::query()->sum('cost'), 2);

        $sparkDays = $this->dayKeys(14);
        $monthKeys = $this->monthKeys(6);

        $sparkStart = Carbon::createFromFormat('Y-m-d', $sparkDays[0])->startOfDay();
        $sixMonthStart = Carbon::createFromFormat('Y-m-d', $monthKeys[0].'-01')->startOfMonth();
        $windowStart = $sparkStart->lt($sixMonthStart) ? $sparkStart : $sixMonthStart;
        $windowEnd = now()->endOfDay();

        $windowOrders = $this->fetchWindowOrders($windowStart, $windowEnd);
        $sparkOrders = $windowOrders->filter(fn (object $o) => $o->created_day >= $sparkDays[0])->values();
        $sparkInvoiced = $this->fetchWindowInvoicedOrders($sparkStart, $windowEnd);

        $accountDailySeries = $this->dailyAccountSeries($revenueAccounts, $expenseAccounts, $windowStart->toDateString(), $windowEnd->toDateString());
        $receiptDailyMap = $this->dailyLedgerSeries('customer_ledger_entries', 'receipt', 'credit', $windowStart->toDateString(), $windowEnd->toDateString());
        $paymentDailyMap = $this->dailyLedgerSeries('supplier_ledger_entries', 'payment', 'debit', $windowStart->toDateString(), $windowEnd->toDateString());
        $poDailyMap = $this->dailyPoCountsMap($sparkStart, $windowEnd);

        $dailyReceipts = array_map(fn (string $d) => round($receiptDailyMap[$d] ?? 0.0, 2), $sparkDays);
        $dailyPayments = array_map(fn (string $d) => round($paymentDailyMap[$d] ?? 0.0, 2), $sparkDays);
        $dailyRevenue = array_map(fn (string $d) => round($accountDailySeries['revenue'][$d] ?? 0.0, 2), $sparkDays);
        $dailyExpense = array_map(fn (string $d) => round($accountDailySeries['expense'][$d] ?? 0.0, 2), $sparkDays);
        $dailyNet = array_map(fn (int $i) => round($dailyRevenue[$i] - $dailyExpense[$i], 2), array_keys($sparkDays));
        $dailyPoCounts = array_map(fn (string $d) => (int) ($poDailyMap[$d] ?? 0), $sparkDays);

        $compare = $prevFrom !== null;
        $deltaOrNull = fn (float|int $current, float|int $previous): ?float => $compare ? $this->delta($current, $previous) : null;

        $kpis = [
            $this->kpi('active', 'أوامر نشطة', (string) $activeCount, 'غير مكتملة بعد', 'cyan', $deltaOrNull($periodStats['active'], $prevStats['active']), $this->sparkOrderCounts($sparkOrders, $sparkDays), route('admin.orders.index')),
            $this->kpi('new', 'طلبات جديدة', (string) $newCount, 'مرحلة 1–2', 'cyan', $deltaOrNull($periodStats['new'], $prevStats['new']), $this->sparkOrderCounts($sparkOrders->whereIn('stage', [1, 2]), $sparkDays), route('admin.orders.index', ['stage' => 1])),
            $this->kpi('proofs', 'بروفات معلّقة', (string) $pendingProofs, 'بانتظار اعتماد العميل', 'amber', null, $this->sparkOrderCounts($sparkOrders->where('proof_status', 'pending'), $sparkDays), route('admin.orders.index', ['stage' => 4])),
            $this->kpi('prod', 'قيد الإنتاج', (string) $inProduction, 'تشغيل · تشطيب · جودة', 'emerald', null, $this->sparkOrderCounts($sparkOrders->whereIn('stage', [5, 6, 7]), $sparkDays), route('admin.kanban')),
            $this->kpi('blocked', 'محجوب ائتمانياً', (string) $blockedOrders->count(), 'بروفة معتمدة والبوابة مغلقة', 'rose', null, array_fill(0, 14, $blockedOrders->count()), route('admin.orders.index', ['stage' => 4])),
            $this->kpi('ready', 'جاهز للتسليم', (string) $readyCount, 'مرحلة 8', 'amber', null, $this->sparkOrderCounts($sparkOrders->where('stage', 8), $sparkDays), route('admin.orders.index', ['stage' => 8])),
            $this->kpi('value', 'قيمة أوامر الفترة', $this->money($periodStats['value']), self::PERIODS[$period], 'magenta', $deltaOrNull($periodStats['value'], $prevStats['value']), $this->sparkOrderValues($sparkOrders, $sparkDays), route('admin.orders.index')),
            $this->kpi('collect', 'نسبة تحصيل المقدم', $collectionRate.'%', 'المدفوع مقابل المطلوب', 'emerald', null, $dailyReceipts, route('admin.vouchers.index', ['type' => 'receipt'])),
        ];

        $financeKpis = [
            $this->kpi('revenue', 'إيرادات الفترة', $this->money($periodRevenue), 'حركة حسابات الإيراد', 'emerald', $deltaOrNull($periodRevenue, $prevRevenue), $dailyRevenue, route('admin.reports.index'), false),
            $this->kpi('expense', 'مصروفات الفترة', $this->money($periodExpense), 'حركة حسابات المصروف', 'rose', $deltaOrNull($periodExpense, $prevExpense), $dailyExpense, route('admin.reports.index'), true),
            $this->kpi('net', 'صافي النتيجة', $this->money($netIncome), 'إيرادات − مصروفات', $netIncome >= 0 ? 'cyan' : 'rose', null, $dailyNet, route('admin.reports.index')),
            $this->kpi('cash', 'السيولة', $this->money($cashAndBanks), 'صناديق وبنوك', 'cyan', null, array_fill(0, 14, $cashAndBanks), route('admin.accounts.index', ['type' => 'cashbox'])),
            $this->kpi('ar', 'ذمم العملاء', $this->money($receivable), 'مستحق التحصيل', 'magenta', null, array_fill(0, 14, $receivable), route('admin.accounts.index', ['type' => 'customer'])),
            $this->kpi('ap', 'التزامات الموردين', $this->money($payable), 'مستحق السداد', 'amber', null, array_fill(0, 14, $payable), route('admin.accounts.index', ['type' => 'supplier'])),
            $this->kpi('receipts', 'مقبوضات الفترة', $this->money($periodReceipts), 'سندات قبض العملاء', 'emerald', $deltaOrNull($periodReceipts, $prevReceipts), $dailyReceipts, route('admin.vouchers.index', ['type' => 'receipt'])),
            $this->kpi('payments', 'مدفوعات الفترة', $this->money($periodPayments), 'سداد الموردين', 'rose', $deltaOrNull($periodPayments, $prevPayments), $dailyPayments, route('admin.vouchers.index', ['type' => 'payment']), true),
            $this->kpi('po', 'أوامر شراء مفتوحة', (string) $openPo, 'لم تُسدَّد بعد', 'amber', null, $dailyPoCounts, route('admin.po.index')),
            $this->kpi('invoices', 'فواتير بيع الفترة', (string) $periodInvoicesCount, 'أوامر مكتملة ومفوترة', 'cyan', $deltaOrNull($periodInvoicesCount, $prevInvoicesCount), $this->sparkInvoicedCounts($sparkInvoiced, $sparkDays), route('admin.sales-invoices.index')),
            $this->kpi('waste', 'متوسط الهالك', $avgWastage.'%', 'من الأوامر المسجّلة', 'amber', null, array_fill(0, 14, $avgWastage), route('admin.reports.index')),
            $this->kpi('outsource', 'تشغيل خارجي', $this->money($outsourceTotal), 'تكلفة الأعمال الخارجية', 'magenta', null, array_fill(0, 14, $outsourceTotal), route('admin.reports.index')),
        ];

        $activityMix = $this->activityMix($periodStats['count'] > 0 ? $from : null, $periodStats['count'] > 0 ? $to : null);
        $proofMix = $this->proofMix();
        $poMix = $this->poMix();
        $topCustomers = $this->topCustomers();
        $stockBars = $this->stockBars();

        $monthlyRev = $this->sumDailyMapByMonth($accountDailySeries['revenue'], $monthKeys);
        $monthlyExp = $this->sumDailyMapByMonth($accountDailySeries['expense'], $monthKeys);
        $monthlyReceipts = $this->sumDailyMapByMonth($receiptDailyMap, $monthKeys);
        $monthlyPayments = $this->sumDailyMapByMonth($paymentDailyMap, $monthKeys);

        $ordersByMonth = $windowOrders->groupBy('created_month');

        $charts = [
            'ordersTrend' => [
                'labels' => array_map(fn (string $ym) => $this->monthLabel($ym), $monthKeys),
                'counts' => array_map(fn (string $ym) => $ordersByMonth->get($ym)?->count() ?? 0, $monthKeys),
                'values' => array_map(fn (string $ym) => round((float) ($ordersByMonth->get($ym)?->sum('effective_total') ?? 0), 2), $monthKeys),
            ],
            'financeTrend' => [
                'labels' => array_map(fn (string $ym) => $this->monthLabel($ym), $monthKeys),
                'revenue' => $monthlyRev,
                'expense' => $monthlyExp,
            ],
            'cashFlow' => [
                'labels' => array_map(fn (string $ym) => $this->monthLabel($ym), $monthKeys),
                'receipts' => $monthlyReceipts,
                'payments' => $monthlyPayments,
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

    private function effectiveTotalSql(): string
    {
        return '(CASE WHEN orders.final_price > 0 THEN orders.final_price ELSE orders.estimated_price END + COALESCE(approved_cr.extra_total, 0))';
    }

    private function ordersWithApprovedExtrasQuery(): QueryBuilder
    {
        $approvedExtras = OrderChangeRequest::query()
            ->selectRaw('order_id, SUM(extra_cost) as extra_total')
            ->where('status', 'approved')
            ->groupBy('order_id');

        return DB::table('orders')
            ->leftJoinSub($approvedExtras, 'approved_cr', 'approved_cr.order_id', '=', 'orders.id');
    }

    /**
     * @return array{count: int, active: int, new: int, value: float}
     */
    private function emptyOrderPeriodSummary(): array
    {
        return ['count' => 0, 'active' => 0, 'new' => 0, 'value' => 0.0];
    }

    /**
     * @return array{count: int, active: int, new: int, value: float}
     */
    private function orderPeriodSummary(?Carbon $from, Carbon $to): array
    {
        $query = $this->ordersWithApprovedExtrasQuery()
            ->whereNotNull('orders.created_at');

        if ($from) {
            $query->whereBetween('orders.created_at', [$from->toDateTimeString(), $to->toDateTimeString()]);
        } else {
            $query->where('orders.created_at', '<=', $to->toDateTimeString());
        }

        $row = $query->selectRaw('
            COUNT(*) as total_count,
            SUM(CASE WHEN orders.stage < 9 THEN 1 ELSE 0 END) as active_count,
            SUM(CASE WHEN orders.stage IN (1, 2) THEN 1 ELSE 0 END) as new_count,
            COALESCE(SUM('.$this->effectiveTotalSql().'), 0) as total_value
        ')->first();

        return [
            'count' => (int) ($row->total_count ?? 0),
            'active' => (int) ($row->active_count ?? 0),
            'new' => (int) ($row->new_count ?? 0),
            'value' => round((float) ($row->total_value ?? 0), 2),
        ];
    }

    private function invoicedOrderCount(?Carbon $from, Carbon $to): int
    {
        $query = Order::query()
            ->where('stage', 9)
            ->whereRaw('COALESCE(invoiced_at, updated_at) IS NOT NULL');

        if ($from) {
            $query->whereRaw('COALESCE(invoiced_at, updated_at) BETWEEN ? AND ?', [
                $from->toDateTimeString(),
                $to->toDateTimeString(),
            ]);
        } else {
            $query->whereRaw('COALESCE(invoiced_at, updated_at) <= ?', [$to->toDateTimeString()]);
        }

        return $query->count();
    }

    /**
     * @return Collection<int, object{id: int, stage: int, proof_status: string, created_day: string, created_month: string, effective_total: float}>
     */
    private function fetchWindowOrders(Carbon $from, Carbon $to): Collection
    {
        return $this->ordersWithApprovedExtrasQuery()
            ->whereBetween('orders.created_at', [$from->toDateTimeString(), $to->toDateTimeString()])
            ->select('orders.id', 'orders.stage', 'orders.proof_status', 'orders.created_at')
            ->selectRaw($this->effectiveTotalSql().' as effective_total')
            ->get()
            ->map(function (object $row) {
                $dt = Carbon::parse($row->created_at);
                $row->created_day = $dt->toDateString();
                $row->created_month = $dt->format('Y-m');
                $row->effective_total = round((float) $row->effective_total, 2);

                return $row;
            });
    }

    /**
     * @return Collection<int, string>
     */
    private function fetchWindowInvoicedOrders(Carbon $from, Carbon $to): Collection
    {
        return Order::query()
            ->where('stage', 9)
            ->whereRaw('COALESCE(invoiced_at, updated_at) BETWEEN ? AND ?', [
                $from->toDateTimeString(),
                $to->toDateTimeString(),
            ])
            ->selectRaw('COALESCE(invoiced_at, updated_at) as inv_at')
            ->pluck('inv_at')
            ->map(fn ($dt) => Carbon::parse($dt)->toDateString());
    }

    /**
     * @param  Collection<int, object>  $orders
     * @param  list<string>  $days
     * @return list<int>
     */
    private function sparkOrderCounts(Collection $orders, array $days): array
    {
        $counts = $orders->countBy('created_day');

        return array_map(fn (string $day) => (int) ($counts[$day] ?? 0), $days);
    }

    /**
     * @param  Collection<int, object>  $orders
     * @param  list<string>  $days
     * @return list<float>
     */
    private function sparkOrderValues(Collection $orders, array $days): array
    {
        $grouped = $orders->groupBy('created_day');

        return array_map(
            fn (string $day) => round((float) ($grouped->get($day)?->sum('effective_total') ?? 0), 2),
            $days
        );
    }

    /**
     * @param  Collection<int, string>  $invoicedDays
     * @param  list<string>  $days
     * @return list<int>
     */
    private function sparkInvoicedCounts(Collection $invoicedDays, array $days): array
    {
        $counts = $invoicedDays->countBy();

        return array_map(fn (string $day) => (int) ($counts[$day] ?? 0), $days);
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

        $query = JournalEntryLine::query()
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->whereIn('journal_entry_lines.account_id', $ids);

        if ($from) {
            $query->whereBetween('journal_entries.entry_date', [$from->toDateString(), $to->toDateString()]);
        } else {
            $query->whereDate('journal_entries.entry_date', '<=', $to->toDateString());
        }

        $totals = $query->selectRaw('COALESCE(SUM(journal_entry_lines.debit), 0) as total_debit, COALESCE(SUM(journal_entry_lines.credit), 0) as total_credit')->first();
        $debit = (float) ($totals->total_debit ?? 0);
        $credit = (float) ($totals->total_credit ?? 0);

        return round($creditPositive ? ($credit - $debit) : ($debit - $credit), 2);
    }

    /**
     * @param  Collection<int, Account>  $revenueAccounts
     * @param  Collection<int, Account>  $expenseAccounts
     * @return array{revenue: array<string, float>, expense: array<string, float>}
     */
    private function dailyAccountSeries(Collection $revenueAccounts, Collection $expenseAccounts, string $fromDate, string $toDate): array
    {
        $revIds = $revenueAccounts->pluck('id')->all();
        $expIds = $expenseAccounts->pluck('id')->all();
        $allIds = array_merge($revIds, $expIds);

        $result = ['revenue' => [], 'expense' => []];
        if ($allIds === []) {
            return $result;
        }

        $rows = DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->join('accounts', 'journal_entry_lines.account_id', '=', 'accounts.id')
            ->whereIn('journal_entry_lines.account_id', $allIds)
            ->whereBetween('journal_entries.entry_date', [$fromDate, $toDate])
            ->groupBy('journal_entries.entry_date', 'accounts.type')
            ->selectRaw('journal_entries.entry_date as day, accounts.type as acc_type, COALESCE(SUM(journal_entry_lines.debit), 0) as total_debit, COALESCE(SUM(journal_entry_lines.credit), 0) as total_credit')
            ->get();

        foreach ($rows as $row) {
            $day = Carbon::parse($row->day)->toDateString();
            $debit = (float) $row->total_debit;
            $credit = (float) $row->total_credit;

            if ($row->acc_type === 'revenue') {
                $result['revenue'][$day] = round(($result['revenue'][$day] ?? 0.0) + ($credit - $debit), 2);
            } elseif ($row->acc_type === 'expense') {
                $result['expense'][$day] = round(($result['expense'][$day] ?? 0.0) + ($debit - $credit), 2);
            }
        }

        return $result;
    }

    /**
     * @return array<string, float>
     */
    private function dailyLedgerSeries(string $table, string $entryType, string $column, string $fromDate, string $toDate): array
    {
        $rows = DB::table($table)
            ->where('entry_type', $entryType)
            ->whereBetween('entry_date', [$fromDate, $toDate])
            ->groupBy('entry_date')
            ->selectRaw("entry_date as day, COALESCE(SUM({$column}), 0) as total")
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $day = Carbon::parse($row->day)->toDateString();
            $map[$day] = round(($map[$day] ?? 0.0) + (float) $row->total, 2);
        }

        return $map;
    }

    /**
     * @return array<string, int>
     */
    private function dailyPoCountsMap(Carbon $from, Carbon $to): array
    {
        return PurchaseOrder::query()
            ->whereBetween('ordered_at', [$from->toDateTimeString(), $to->toDateTimeString()])
            ->pluck('ordered_at')
            ->countBy(fn ($dt) => Carbon::parse($dt)->toDateString())
            ->all();
    }

    /**
     * @param  array<string, float>  $dailyMap
     * @param  list<string>  $monthKeys
     * @return list<float>
     */
    private function sumDailyMapByMonth(array $dailyMap, array $monthKeys): array
    {
        $byMonth = [];
        foreach ($dailyMap as $day => $amount) {
            $ym = substr($day, 0, 7);
            $byMonth[$ym] = ($byMonth[$ym] ?? 0.0) + $amount;
        }

        return array_map(fn (string $ym) => round((float) ($byMonth[$ym] ?? 0.0), 2), $monthKeys);
    }

    /**
     * @param  Builder<Model>  $query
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
     * @return array{labels: list<string>, values: list<int>, totals: list<float>}
     */
    private function activityMix(?Carbon $from, ?Carbon $to): array
    {
        $map = ActivityType::orderSlugMap();

        $query = $this->ordersWithApprovedExtrasQuery()
            ->selectRaw('orders.activity_type, COUNT(*) as order_count, COALESCE(SUM('.$this->effectiveTotalSql().'), 0) as total_value')
            ->groupBy('orders.activity_type');

        if ($to) {
            $query->whereNotNull('orders.created_at');
            if ($from) {
                $query->whereBetween('orders.created_at', [$from->toDateTimeString(), $to->toDateTimeString()]);
            } else {
                $query->where('orders.created_at', '<=', $to->toDateTimeString());
            }
        }

        $rows = $query->get()->keyBy('activity_type');

        $labels = [];
        $values = [];
        $totals = [];

        foreach ($map as $key => $label) {
            $row = $rows->get($key);
            $labels[] = $label;
            $values[] = (int) ($row->order_count ?? 0);
            $totals[] = round((float) ($row->total_value ?? 0), 2);
        }

        return compact('labels', 'values', 'totals');
    }

    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    private function proofMix(): array
    {
        $map = [
            'none' => 'بدون بروفة',
            'pending' => 'بانتظار العميل',
            'approved' => 'معتمدة',
            'revision_requested' => 'مطلوب تعديل',
        ];

        $counts = Order::query()
            ->selectRaw('proof_status, COUNT(*) as aggregate')
            ->groupBy('proof_status')
            ->pluck('aggregate', 'proof_status');

        $labels = [];
        $values = [];
        foreach ($map as $key => $label) {
            $labels[] = $label;
            $values[] = (int) ($counts[$key] ?? 0);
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
            ->leftJoin('customer_ledger_entries', 'customer_ledger_entries.customer_id', '=', 'customers.id')
            ->selectRaw('customers.id, customers.name, COALESCE(SUM(customer_ledger_entries.debit - customer_ledger_entries.credit), 0) as balance')
            ->groupBy('customers.id', 'customers.name')
            ->orderByDesc('balance')
            ->orderBy('customers.name')
            ->limit(5)
            ->get()
            ->map(fn (Customer $c) => [
                'name' => $c->name,
                'balance' => round((float) $c->balance, 2),
                'href' => route('admin.customers.show', $c),
            ])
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
