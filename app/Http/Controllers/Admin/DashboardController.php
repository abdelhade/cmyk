<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardStatsService;
use App\Services\OrderWorkflowService;
use App\View\Pages\Admin\Dashboard;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, OrderWorkflowService $workflow, DashboardStatsService $stats): Dashboard
    {
        $period = $stats->normalizePeriod($request->query('period'));
        $payload = $stats->build($period, $workflow);
        $user = $request->user();
        $payload['financeKpis'] = $this->financeHrefs($payload['financeKpis'], $user);

        return new Dashboard(
            filters: ['period' => $payload['period']],
            periodLabel: $payload['periodLabel'],
            kpis: $payload['kpis'],
            financeKpis: $payload['financeKpis'],
            charts: $payload['charts'],
            blockedOrders: $payload['blockedOrders'],
            urgentOrders: $payload['urgentOrders'],
            recentLogs: $payload['recentLogs'],
            topCustomers: $payload['topCustomers'],
            lowStock: $payload['lowStock'],
            pipeline: $payload['pipeline'],
            completedCount: $payload['completedCount'],
            canSeeFinance: $user?->hasAnyPermission('reports.view', 'accounts.view', 'vouchers.view') ?? false,
            canSeeOrders: $user?->hasPermission('orders.view') ?? false,
        );
    }

    /**
     * @param  list<array<string, mixed>>  $kpis
     * @return list<array<string, mixed>>
     */
    private function financeHrefs(array $kpis, $user): array
    {
        $reports = $user?->hasPermission('reports.view') ? route('admin.reports.index') : null;
        $accounts = $user?->hasPermission('accounts.view');
        $vouchers = $user?->hasPermission('vouchers.view');
        $po = $user?->hasPermission('purchase_orders.view');
        $invoices = $user?->hasPermission('sales_invoices.view');

        foreach ($kpis as &$kpi) {
            $kpi['href'] = match ($kpi['key']) {
                'cash' => $accounts ? route('admin.accounts.index', ['type' => 'cashbox']) : $reports,
                'ar' => $accounts ? route('admin.accounts.index', ['type' => 'customer']) : $reports,
                'ap' => $accounts ? route('admin.accounts.index', ['type' => 'supplier']) : $reports,
                'receipts' => $vouchers ? route('admin.vouchers.index', ['type' => 'receipt']) : $reports,
                'payments' => $vouchers ? route('admin.vouchers.index', ['type' => 'payment']) : $reports,
                'po' => $po ? route('admin.po.index') : $reports,
                'invoices' => $invoices ? route('admin.sales-invoices.index') : $reports,
                default => $reports,
            };
        }
        unset($kpi);

        return $kpis;
    }
}
