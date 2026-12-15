<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Order;
use App\Models\OrderChangeRequest;
use App\Models\OutsourceJob;
use App\View\Pages\Admin\Reports;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request): Reports
    {
        $q = $request->string('q')->trim()->toString();

        $leafAccounts = Account::where('is_group', false)->orderBy('code')->get();
        $balances = Account::balancesFor($leafAccounts);
        $sumBy = fn ($accounts) => round((float) $accounts->sum(fn (Account $a) => $balances[$a->id] ?? 0.0), 2);

        $totalRevenues = $sumBy($leafAccounts->where('type', 'revenue'));
        $totalExpenses = $sumBy($leafAccounts->where('type', 'expense'));
        $netIncome = round($totalRevenues - $totalExpenses, 2);

        $cashAndBanks = $sumBy($leafAccounts->whereIn('category', ['cashbox', 'bank']));
        $customersReceivable = $sumBy($leafAccounts->where('category', 'customer'));
        $suppliersPayable = $sumBy($leafAccounts->where('category', 'supplier'));

        $approvedExtras = OrderChangeRequest::query()
            ->selectRaw('order_id, SUM(extra_cost) as extra_total')
            ->where('status', 'approved')
            ->groupBy('order_id');

        $stageAggregates = Order::query()
            ->leftJoinSub($approvedExtras, 'approved_cr', 'approved_cr.order_id', '=', 'orders.id')
            ->selectRaw('orders.stage, COUNT(*) as order_count, COALESCE(SUM(CASE WHEN orders.final_price > 0 THEN orders.final_price ELSE orders.estimated_price END + COALESCE(approved_cr.extra_total, 0)), 0) as total_value')
            ->groupBy('orders.stage')
            ->get()
            ->keyBy('stage');

        $stageBreakdown = collect(Order::STAGES)->map(function (array $meta, int $stageNum) use ($stageAggregates) {
            $row = $stageAggregates->get($stageNum);

            return [
                'stage' => $stageNum,
                'name' => $meta['name'],
                'count' => (int) ($row->order_count ?? 0),
                'total' => round((float) ($row->total_value ?? 0), 2),
            ];
        });

        $outsourceTotal = round((float) OutsourceJob::sum('cost'), 2);
        $avgWastage = round((float) (Order::query()->where('wastage_percent', '>', 0)->avg('wastage_percent') ?? 0), 2);

        $trialAccounts = $leafAccounts;
        if ($q !== '') {
            $trialAccounts = $leafAccounts->filter(function (Account $a) use ($q) {
                return str_contains($a->code, $q)
                    || str_contains($a->name, $q)
                    || str_contains($a->categoryLabel(), $q);
            })->values();

            $stageBreakdown = $stageBreakdown->filter(function (array $row) use ($q) {
                return str_contains((string) $row['stage'], $q) || str_contains($row['name'], $q);
            })->values();
        }

        return new Reports(
            leafAccounts: $trialAccounts,
            totalRevenues: $totalRevenues,
            totalExpenses: $totalExpenses,
            netIncome: $netIncome,
            cashAndBanks: $cashAndBanks,
            customersReceivable: $customersReceivable,
            suppliersPayable: $suppliersPayable,
            stageBreakdown: $stageBreakdown,
            outsourceTotal: $outsourceTotal,
            avgWastage: $avgWastage,
            filters: ['q' => $q],
            accountBalances: $balances,
        );
    }
}
