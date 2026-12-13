<?php

namespace App\View\Pages\Admin;

use App\Services\DashboardStatsService;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Dashboard extends Page
{
    /**
     * @param  array{period: string}  $filters
     * @param  list<array<string, mixed>>  $kpis
     * @param  list<array<string, mixed>>  $financeKpis
     * @param  array<string, mixed>  $charts
     * @param  Collection<int, \App\Models\Order>  $blockedOrders
     * @param  Collection<int, \App\Models\Order>  $urgentOrders
     * @param  Collection<int, \App\Models\OrderStageLog>  $recentLogs
     * @param  list<array{name: string, balance: float, href: string}>  $topCustomers
     * @param  Collection<int, \App\Models\Item>  $lowStock
     * @param  list<array{stage: int, name: string, count: int, total: float}>  $pipeline
     */
    public function __construct(
        public array $filters,
        public string $periodLabel,
        public array $kpis,
        public array $financeKpis,
        public array $charts,
        public Collection $blockedOrders,
        public Collection $urgentOrders,
        public Collection $recentLogs,
        public array $topCustomers,
        public Collection $lowStock,
        public array $pipeline,
        public int $completedCount,
        public bool $canSeeFinance,
        public bool $canSeeOrders,
    ) {}

    /**
     * @return array<string, string>
     */
    public function periods(): array
    {
        return DashboardStatsService::PERIODS;
    }

    public function periodUrl(string $period): string
    {
        return route('admin.dashboard', ['period' => $period]);
    }

    public function money(float $amount): string
    {
        return number_format($amount, 2).' ج.م';
    }

    public function hasDelta(?float $delta): bool
    {
        return $delta !== null;
    }

    public function deltaLabel(?float $delta): string
    {
        if ($delta === null) {
            return '';
        }

        $sign = $delta > 0 ? '+' : '';

        return $sign.number_format($delta, 1).'%';
    }

    public function deltaTone(?float $delta, bool $invert = false): string
    {
        if ($delta === null || $delta == 0.0) {
            return 'flat';
        }

        $up = $delta > 0;
        if ($invert) {
            $up = ! $up;
        }

        return $up ? 'up' : 'down';
    }

    /**
     * @param  list<int|float|string>  $values
     */
    public function chartHasData(array $values): bool
    {
        foreach ($values as $value) {
            if ((float) $value > 0) {
                return true;
            }
        }

        return false;
    }

    public function pipelineMax(): int
    {
        $max = 0;
        foreach ($this->pipeline as $row) {
            $max = max($max, (int) $row['count']);
        }

        return max(1, $max);
    }

    public function pipelineWidth(int $count): int
    {
        return (int) round(($count / $this->pipelineMax()) * 100);
    }

    public function logActionLabel(string $action): string
    {
        return match ($action) {
            'order_created' => 'إنشاء طلب',
            'stage_advanced', 'stage_transition' => 'تقدّم مرحلة',
            'proof_uploaded' => 'رفع بروفة',
            'proof_approved' => 'اعتماد بروفة',
            'revision_requested' => 'طلب تعديل',
            'credit_exception', 'credit_exception_granted' => 'استثناء ائتماني',
            'payment_recorded' => 'تسجيل دفعة',
            default => $action,
        };
    }

    /**
     * @param  array<string, mixed>  $kpi
     */
    public function kpiIsLink(array $kpi, bool $allowed): bool
    {
        return $allowed && filled($kpi['href'] ?? null);
    }

    public function render(): View
    {
        return view('pages.admin.dashboard');
    }
}
