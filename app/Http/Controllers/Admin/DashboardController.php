<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderWorkflowService;
use App\View\Pages\Admin\Dashboard;

class DashboardController extends Controller
{
    public function index(OrderWorkflowService $workflow): Dashboard
    {
        $orders = Order::with('customer')->latest()->get();

        $newOrdersCount = $orders->whereIn('stage', [1, 2])->count();
        $pendingProofsCount = $orders->where('stage', 4)->where('proof_status', 'pending')->count();
        $inProductionCount = $orders->whereIn('stage', [5, 6, 7])->count();

        $blockedOrders = $orders
            ->where('stage', 4)
            ->where('proof_status', 'approved')
            ->filter(fn (Order $o) => ! $workflow->canEnterProduction($o)['allowed']);

        $urgentOrders = $orders->where('stage', '<', 9)->take(10);

        return new Dashboard(
            newOrdersCount: $newOrdersCount,
            pendingProofsCount: $pendingProofsCount,
            inProductionCount: $inProductionCount,
            blockedOrders: $blockedOrders,
            urgentOrders: $urgentOrders,
        );
    }
}
