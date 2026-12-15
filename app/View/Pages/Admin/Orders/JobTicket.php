<?php

namespace App\View\Pages\Admin\Orders;

use App\Models\Order;
use App\Models\Setting;
use App\View\Page;
use Illuminate\Contracts\View\View;

class JobTicket extends Page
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

    public function proofStatusLabel(): string
    {
        return match ($this->order->proof_status) {
            'pending' => 'قيد الاعتماد',
            'approved' => 'معتمدة',
            'revision_requested' => 'طلب تعديل',
            default => 'بدون بروفة',
        };
    }

    public function render(): View
    {
        return view('pages.admin.orders.job-ticket');
    }
}
