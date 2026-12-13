<?php

namespace App\View\Pages\Portal;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderChangeRequest;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class OrderShow extends Page
{
    /** @var array<int, array{name: string, dept: string}> */
    public array $stages;

    public bool $proofIsPdf;

    public bool $canDecideProof;

    public Customer $customer;

    /** @var Collection<int, \App\Models\PortalNotification> */
    public Collection $notifications;

    public function __construct(
        public Order $order,
    ) {
        $this->customer = $order->customer;
        $this->stages = Order::STAGES;
        $this->proofIsPdf = $order->proof_file_path !== null
            && str_ends_with(strtolower($order->proof_file_path), '.pdf');
        $this->canDecideProof = (int) $order->stage === 4 && $order->proof_status === 'pending';
        $this->notifications = $order->portalNotifications
            ->where('channel', 'portal')
            ->values();
    }

    public function changeRequestLabel(OrderChangeRequest $request): string
    {
        return match ($request->status) {
            'approved' => 'معتمد',
            'rejected' => 'مرفوض',
            default => 'قيد المراجعة',
        };
    }

    public function changeRequestBadge(OrderChangeRequest $request): string
    {
        return match ($request->status) {
            'approved' => 'b-g',
            'rejected' => 'b-r',
            default => 'b-y',
        };
    }

    public function render(): View
    {
        return view('pages.portal.order-show');
    }
}
