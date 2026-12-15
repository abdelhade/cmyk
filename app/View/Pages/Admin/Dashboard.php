<?php

namespace App\View\Pages\Admin;

use App\Models\Item;
use App\Models\Order;
use App\Models\OrderStageLog;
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
     * @param  Collection<int, Order>  $blockedOrders
     * @param  Collection<int, Order>  $urgentOrders
     * @param  Collection<int, OrderStageLog>  $recentLogs
     * @param  list<array{name: string, balance: float, href: string}>  $topCustomers
     * @param  Collection<int, Item>  $lowStock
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
            'material_issued' => 'صرف خامات',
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

    /**
     * @param  array{links: bool}  $section
     * @param  array<string, mixed>  $kpi
     */
    public function sectionItemAllowsLink(array $section, array $kpi): bool
    {
        if (($kpi['key'] ?? '') === 'blocked') {
            return $this->canSeeOrders;
        }

        return (bool) $section['links'];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function kpisByKey(): array
    {
        $map = [];
        foreach ([...$this->kpis, ...$this->financeKpis] as $kpi) {
            $map[(string) $kpi['key']] = $kpi;
        }

        return $map;
    }

    /**
     * @return list<array{caption: string, kpi: array<string, mixed>, links: bool}>
     */
    public function focusKpis(): array
    {
        $byKey = $this->kpisByKey();
        $focus = [];

        if (isset($byKey['prod'])) {
            $focus[] = [
                'caption' => 'حالة الإنتاج',
                'kpi' => $byKey['prod'],
                'links' => $this->canSeeOrders,
            ];
        }

        if ($this->canSeeFinance && isset($byKey['cash'])) {
            $focus[] = [
                'caption' => 'السيولة',
                'kpi' => $byKey['cash'],
                'links' => true,
            ];
        } elseif (isset($byKey['active'])) {
            $focus[] = [
                'caption' => 'أوامر نشطة',
                'kpi' => $byKey['active'],
                'links' => $this->canSeeOrders,
            ];
        }

        if ($this->canSeeFinance && isset($byKey['net'])) {
            $focus[] = [
                'caption' => 'الأرباح',
                'kpi' => $byKey['net'],
                'links' => true,
            ];
        } elseif (isset($byKey['ready'])) {
            $focus[] = [
                'caption' => 'جاهز للتسليم',
                'kpi' => $byKey['ready'],
                'links' => $this->canSeeOrders,
            ];
        }

        return $focus;
    }

    /**
     * @return list<array{
     *     id: string,
     *     title: string,
     *     hint: string,
     *     hero: array<string, mixed>,
     *     items: list<array<string, mixed>>,
     *     links: bool
     * }>
     */
    public function kpiSections(): array
    {
        $byKey = $this->kpisByKey();
        $sections = [];

        $opsKeys = ['prod', 'proofs', 'new', 'ready'];
        if (! $this->canSeeFinance && isset($byKey['blocked'])) {
            $opsKeys[] = 'blocked';
        }

        if (isset($byKey['active'])) {
            $sections[] = $this->makeSection(
                'ops',
                'التشغيل والإنتاج',
                'من الطلب حتى التسليم',
                $byKey['active'],
                $this->pickKpis($byKey, $opsKeys),
                $this->canSeeOrders,
            );
        }

        if ($this->canSeeFinance && isset($byKey['cash'])) {
            $sections[] = $this->makeSection(
                'revenue',
                'الإيرادات والتحصيل والسيولة',
                'السيولة والتحصيل وقيمة الفترة',
                $byKey['cash'],
                $this->pickKpis($byKey, ['ar', 'revenue', 'value', 'net', 'receipts', 'collect', 'invoices']),
                true,
            );
        }

        if ($this->canSeeFinance && isset($byKey['expense'])) {
            $spendItems = $this->pickKpis($byKey, ['ap', 'payments', 'po']);
            if (isset($byKey['blocked'])) {
                $spendItems[] = $byKey['blocked'];
            }

            $sections[] = $this->makeSection(
                'spend',
                'المصروفات والمشتريات والالتزامات',
                'المصروف والسداد وأوامر الشراء',
                $byKey['expense'],
                $spendItems,
                true,
            );
        }

        if ($this->canSeeFinance && isset($byKey['waste'])) {
            $sections[] = $this->makeSection(
                'quality',
                'مؤشرات الجودة والتكاليف الإضافية',
                'الهالك والتشغيل الخارجي',
                $byKey['waste'],
                $this->pickKpis($byKey, ['outsource']),
                true,
            );
        }

        return $sections;
    }

    /**
     * @param  array<string, array<string, mixed>>  $byKey
     * @param  list<string>  $keys
     * @return list<array<string, mixed>>
     */
    private function pickKpis(array $byKey, array $keys): array
    {
        $items = [];
        foreach ($keys as $key) {
            if (isset($byKey[$key])) {
                $items[] = $byKey[$key];
            }
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $hero
     * @param  list<array<string, mixed>>  $items
     * @return array{
     *     id: string,
     *     title: string,
     *     hint: string,
     *     hero: array<string, mixed>,
     *     items: list<array<string, mixed>>,
     *     links: bool
     * }
     */
    private function makeSection(string $id, string $title, string $hint, array $hero, array $items, bool $links): array
    {
        return [
            'id' => $id,
            'title' => $title,
            'hint' => $hint,
            'hero' => $hero,
            'items' => $items,
            'links' => $links,
        ];
    }

    public function render(): View
    {
        return view('pages.admin.dashboard');
    }
}
