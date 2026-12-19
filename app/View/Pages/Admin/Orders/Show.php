<?php

namespace App\View\Pages\Admin\Orders;

use App\Models\Account;
use App\Models\Item;
use App\Models\Order;
use App\Models\Supplier;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class Show extends Page
{
    /** @var array<int, array{name: string, dept: string}> */
    public array $stages;

    public bool $canGrantCreditException;

    /**
     * @param  array{allowed: bool, type?: ?string, reason: ?string}  $gate
     * @param  Collection<int, Supplier>  $outsourceSuppliers
     * @param  Collection<int, Account>  $cashAccounts
     * @param  Collection<int, Item>  $stockItems
     */
    public function __construct(
        public Order $order,
        public array $gate,
        public Collection $outsourceSuppliers,
        public Collection $cashAccounts,
        public float $customerBalance,
        public Collection $stockItems = new Collection,
    ) {
        $this->stages = Order::STAGES;
        $this->canGrantCreditException = (bool) Auth::user()?->isAdmin();
    }

    public function render(): View
    {
        return view('pages.admin.orders.show');
    }

    public function canAdvance(): bool
    {
        return (int) $this->order->stage < 9;
    }

    public function isInvoiced(): bool
    {
        return $this->order->invoiced_at !== null;
    }

    public function isPriceLocked(): bool
    {
        return (bool) $this->order->specs_locked || $this->isInvoiced();
    }

    public function nextStageNumber(): ?int
    {
        if (! $this->canAdvance()) {
            return null;
        }

        return (int) $this->order->stage + 1;
    }

    public function nextStageLabel(): ?string
    {
        $next = $this->nextStageNumber();
        if ($next === null) {
            return null;
        }

        $name = $this->stages[$next]['name'] ?? "مرحلة {$next}";

        return "{$next}. {$name}";
    }

    public function proofStatusLabel(): string
    {
        return match ($this->order->proof_status) {
            'pending' => 'قيد الاعتماد',
            'approved' => 'معتمدة',
            'revision_requested' => 'طلب تعديل',
            'none', null, '' => 'لا توجد بروفة',
            default => (string) $this->order->proof_status,
        };
    }

    public function proofStatusBadgeClass(): string
    {
        return match ($this->order->proof_status) {
            'approved' => 'b-g',
            'revision_requested' => 'b-r',
            'pending' => 'b-y',
            default => 'b-k',
        };
    }

    public function changeRequestStatusLabel(string $status): string
    {
        return match ($status) {
            'pending' => 'قيد المراجعة',
            'approved' => 'معتمد',
            'rejected' => 'مرفوض',
            default => $status,
        };
    }

    public function remainingDownPayment(): float
    {
        return round(
            max(0, (float) $this->order->required_down_payment - (float) $this->order->down_payment_paid),
            2
        );
    }

    public function pricingSummary(): string
    {
        $price = number_format($this->order->effectiveTotal(), 2);
        $wastage = number_format((float) $this->order->wastage_percent, 1);

        return "الإجمالي {$price} ج.م · هالك {$wastage}%";
    }

    public function paymentsSummary(): string
    {
        $paid = number_format((float) $this->order->down_payment_paid, 2);
        $remaining = number_format($this->remainingDownPayment(), 2);

        return "مدفوع {$paid} ج.م · متبقي مقدمة {$remaining} ج.م";
    }

    public function proofSummary(): string
    {
        $file = $this->order->design_file_path ? 'ملف عميل مرفق' : 'بدون ملف عميل';

        return $this->proofStatusLabel().' · '.$file;
    }

    public function proofIsImage(): bool
    {
        if (! $this->order->proof_file_path) {
            return false;
        }

        $ext = strtolower(pathinfo($this->order->proof_file_path, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
    }

    public function outsourceSummary(): string
    {
        $count = $this->order->outsourceJobs->count();
        if ($count === 0) {
            return 'لا مهام خارجية';
        }

        $total = number_format($this->order->outsourceCostTotal(), 2);

        return "{$count} مهمة · إجمالي {$total} ج.م";
    }

    public function materialsSummary(): string
    {
        $count = $this->order->materialIssues->count();
        $matTotal = number_format($this->order->materialCostTotal(), 2);
        $profit = number_format($this->order->estimatedProfit(), 2);

        if ($count === 0) {
            return "لا خامات مصروفة · صافي {$profit} ج.م";
        }

        return "{$count} إذن صرف ({$matTotal} ج.م) · صافي {$profit} ج.م";
    }

    public function changeRequestsSummary(): string
    {
        $total = $this->order->changeRequests->count();
        $pending = $this->order->changeRequests->where('status', 'pending')->count();

        if ($total === 0) {
            return 'لا أوامر تغيير';
        }

        return "{$total} أمر".($pending > 0 ? " · {$pending} قيد المراجعة" : '');
    }

    public function auditSummary(): string
    {
        $count = $this->order->stageLogs->count();

        return $count > 0 ? "{$count} حركة مسجلة" : 'لا حركات بعد';
    }
}
