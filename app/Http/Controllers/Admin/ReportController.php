<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Order;
use App\Models\OutsourceJob;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        $leafAccounts = Account::where('is_group', false)->orderBy('code')->get();

        $totalRevenues = round((float) $leafAccounts->where('type', 'revenue')->sum(fn (Account $a) => $a->balance()), 2);
        $totalExpenses = round((float) $leafAccounts->where('type', 'expense')->sum(fn (Account $a) => $a->balance()), 2);
        $netIncome = round($totalRevenues - $totalExpenses, 2);

        $cashAndBanks = round((float) $leafAccounts->whereIn('category', ['cashbox', 'bank'])->sum(fn (Account $a) => $a->balance()), 2);
        $customersReceivable = round((float) $leafAccounts->where('category', 'customer')->sum(fn (Account $a) => $a->balance()), 2);
        $suppliersPayable = round((float) $leafAccounts->where('category', 'supplier')->sum(fn (Account $a) => $a->balance()), 2);

        $orders = Order::with('customer')->get();
        $stageBreakdown = collect(Order::STAGES)->map(function (array $meta, int $stageNum) use ($orders) {
            $subset = $orders->where('stage', $stageNum);

            return [
                'stage' => $stageNum,
                'name' => $meta['name'],
                'count' => $subset->count(),
                'total' => round((float) $subset->sum(fn (Order $o) => $o->effectiveTotal()), 2),
            ];
        });

        $outsourceTotal = round((float) OutsourceJob::sum('cost'), 2);
        $avgWastage = round((float) ($orders->where('wastage_percent', '>', 0)->avg('wastage_percent') ?? 0), 2);

        return view('admin.reports', compact(
            'leafAccounts',
            'totalRevenues',
            'totalExpenses',
            'netIncome',
            'cashAndBanks',
            'customersReceivable',
            'suppliersPayable',
            'stageBreakdown',
            'outsourceTotal',
            'avgWastage'
        ));
    }
}
