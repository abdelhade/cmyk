<?php

namespace App\View\Pages\Portal;

use App\Models\Customer;
use App\Models\Order;
use App\View\Page;
use Illuminate\Contracts\View\View;

class OrderShow extends Page
{
    /** @var array<int, array{name: string, dept: string}> */
    public array $stages;

    public bool $proofIsPdf;

    public function __construct(
        public Customer $customer,
        public Order $order,
    ) {
        $this->stages = Order::STAGES;
        $this->proofIsPdf = $order->proof_file_path !== null
            && str_ends_with(strtolower($order->proof_file_path), '.pdf');
    }

    public function render(): View
    {
        return view('pages.portal.order-show');
    }
}
