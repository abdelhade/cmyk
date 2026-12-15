<?php

namespace App\View\Pages\Admin\Orders;

use App\Models\Order;
use App\Models\Setting;
use App\View\Page;
use Illuminate\Contracts\View\View;

class InvoicePrint extends Page
{
    /** @var array<string, ?string> */
    public array $company;

    public function __construct(
        public Order $order,
    ) {
        $this->company = Setting::getMany([
            'company_name' => config('app.name', 'CMYK'),
            'company_phone' => '',
            'company_address' => '',
        ]);
    }

    public function basePrice(): float
    {
        return round((float) ($this->order->final_price > 0 ? $this->order->final_price : $this->order->estimated_price), 2);
    }

    public function remainingAmount(): float
    {
        return round(max(0, $this->order->effectiveTotal() - (float) $this->order->down_payment_paid), 2);
    }

    public function render(): View
    {
        return view('pages.admin.orders.invoice-print');
    }
}
