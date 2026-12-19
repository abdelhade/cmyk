<?php

namespace App\View\Pages\Portal;

use App\Models\Customer;
use App\Models\Order;
use App\View\Concerns\BuildsLedgerRows;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Account extends Page
{
    use BuildsLedgerRows;

    /**
     * @param  Collection<int, \App\Models\Order>              $orders
     * @param  Collection<int, \App\Models\CustomerLedgerEntry> $ledgerEntries
     * @param  Collection<int, \App\Models\PortalNotification>  $notifications
     */
    public function __construct(
        public Customer $customer,
        public float $balance,
        public float $availableCredit,
        public Collection $orders,
        public Collection $ledgerEntries,
        public Collection $notifications,
    ) {}

    public function activeOrdersCount(): int
    {
        return $this->orders->whereBetween('stage', [1, 8])->count();
    }

    public function completedOrdersCount(): int
    {
        return $this->orders->where('stage', 9)->count();
    }

    public function pendingProofsCount(): int
    {
        return $this->orders->where('stage', 4)->where('proof_status', 'pending')->count();
    }

    public function unreadNotificationsCount(): int
    {
        return $this->notifications->where('is_read', false)->count();
    }

    public function proofStatusBadge(Order $order): string
    {
        return match ($order->proof_status) {
            'pending'            => 'b-y',
            'approved'           => 'b-g',
            'revision_requested' => 'b-m',
            default              => 'b-k',
        };
    }

    public function proofStatusLabel(Order $order): string
    {
        return match ($order->proof_status) {
            'pending'            => 'بانتظار اعتمادك',
            'approved'           => 'معتمدة',
            'revision_requested' => 'قيد التعديل',
            default              => '—',
        };
    }

    public function stageBadgeClass(Order $order): string
    {
        return match (true) {
            $order->stage === 9              => 'b-g',
            $order->stage >= 5              => 'b-c',
            $order->stage === 4              => 'b-y',
            default                          => 'b-k',
        };
    }

    public function render(): View
    {
        return view('pages.portal.account');
    }
}
