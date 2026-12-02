<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderWorkflowService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(OrderWorkflowService $workflow): View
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

        return view('admin.dashboard', compact(
            'newOrdersCount',
            'pendingProofsCount',
            'inProductionCount',
            'blockedOrders',
            'urgentOrders'
        ));
    }
}
