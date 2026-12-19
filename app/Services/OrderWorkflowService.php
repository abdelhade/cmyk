<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderStageLog;
use App\Models\PortalNotification;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderWorkflowService
{
    public function createOrder(
        Customer $customer,
        ?User $creator,
        array $data,
        ?UploadedFile $designFile = null,
        int $initialStage = 1
    ): Order {
        $item = ! empty($data['item_id']) ? Item::find($data['item_id']) : null;
        $quantity = (int) ($data['quantity'] ?? 1);
        $widthM = isset($data['width_m']) && $data['width_m'] !== '' ? (float) $data['width_m'] : null;
        $heightM = isset($data['height_m']) && $data['height_m'] !== '' ? (float) $data['height_m'] : null;

        $pricing = app(PricingService::class)->calculateEstimate($item, $quantity, $widthM, $heightM);
        $estimatedPrice = isset($data['estimated_price']) && (float) $data['estimated_price'] > 0
            ? (float) $data['estimated_price']
            : $pricing['estimated_price'];

        $filePath = null;
        $fileName = null;
        if ($designFile) {
            $filePath = $designFile->store('designs', 'public');
            $fileName = $designFile->getClientOriginalName();
        }

        $attributes = array_filter([
            'تفاصيل النشاط' => $data['specs_summary'] ?? null,
            'نوع الورق / الخامة' => $data['material'] ?? null,
            'الجراماج / السماكة' => $data['weight'] ?? null,
            'الألوان / الإضاءة' => $data['colors_or_lighting'] ?? null,
            'التشطيب / التركيب' => $data['finishing'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        return DB::transaction(function () use ($customer, $creator, $item, $data, $quantity, $widthM, $heightM, $pricing, $estimatedPrice, $attributes, $filePath, $fileName, $initialStage) {
            $nextNumber = app(SequenceService::class)->nextOrderNumber();

            $order = Order::create([
                'order_number' => $nextNumber,
                'customer_id' => $customer->id,
                'item_id' => $item?->id,
                'created_by' => $creator?->id,
                'title' => $data['title'],
                'activity_type' => $item?->activity_type ?? ($data['activity_type'] ?? 'offset'),
                'quantity' => $quantity,
                'width_m' => $widthM,
                'height_m' => $heightM,
                'area_sqm' => $pricing['area_sqm'],
                'attributes_json' => $attributes,
                'notes' => $data['notes'] ?? null,
                'stage' => $initialStage,
                'estimated_price' => $estimatedPrice,
                'final_price' => $estimatedPrice,
                'required_down_payment' => (float) ($data['required_down_payment'] ?? 0),
                'design_file_path' => $filePath,
                'design_file_name' => $fileName,
                'delivery_address' => $data['delivery_address'] ?? null,
            ]);

            OrderStageLog::create([
                'order_id' => $order->id,
                'user_id' => $creator?->id,
                'from_stage' => null,
                'to_stage' => $initialStage,
                'action' => 'order_created',
                'notes' => $creator
                    ? 'تم تسجيل الطلب في النظام'
                    : 'تم تسجيل الطلب من بوابة العميل',
            ]);

            return $order;
        });
    }

    /**
     * Validate Business Rule: Stage 4 -> 5 Proof Approval & Financial Gate.
     *
     * @return array{allowed: bool, type: string|null, reason: string|null}
     */
    public function canEnterProduction(Order $order, ?float $knownCustomerBalance = null): array
    {
        if ($order->proof_status !== 'approved') {
            return [
                'allowed' => false,
                'type' => 'proof',
                'reason' => 'يجب اعتماد البروفة من العميل أولاً قبل الدخول لمرحلة التشغيل.',
            ];
        }

        if ($order->credit_exception) {
            return ['allowed' => true, 'type' => null, 'reason' => null];
        }

        if ((float) $order->required_down_payment > 0 && (float) $order->down_payment_paid < (float) $order->required_down_payment) {
            $missing = number_format((float) $order->required_down_payment - (float) $order->down_payment_paid, 2);

            return [
                'allowed' => false,
                'type' => 'financial',
                'reason' => "لم يتم سداد الدفعة المقدمة المتفق عليها (المتبقي {$missing} ج.م). يلزم السداد أو منح استثناء من الإدارة.",
            ];
        }

        $customer = $order->customer;
        $orderBalanceAfterDeposit = max(0, $order->effectiveTotal() - (float) $order->down_payment_paid);
        $currentBalance = $knownCustomerBalance ?? $customer->currentBalance();
        $projectedBalance = $currentBalance + $orderBalanceAfterDeposit;

        if ($projectedBalance > (float) $customer->credit_limit) {
            return [
                'allowed' => false,
                'type' => 'financial',
                'reason' => sprintf(
                    'تجاوز العميل الحد الائتماني (الرصيد المتوقع %s ج.م يتجاوز الحد %s ج.م). يلزم التحصيل أو منح استثناء من الإدارة.',
                    number_format($projectedBalance, 2),
                    number_format((float) $customer->credit_limit, 2)
                ),
            ];
        }

        return ['allowed' => true, 'type' => null, 'reason' => null];
    }

    /**
     * Transition an order between operational stages with validation & side effects.
     */
    public function transition(Order $order, int $targetStage, ?User $actor, ?string $notes = null): Order
    {
        $currentStage = (int) $order->stage;

        $isSequential = $targetStage === $currentStage + 1;
        $isRevisionLoop = $currentStage === 4 && $targetStage === 3;

        if (! $isSequential && ! $isRevisionLoop) {
            throw new InvalidArgumentException("انتقال غير مسموح من المرحلة {$currentStage} إلى المرحلة {$targetStage}.");
        }

        if ($targetStage === 5) {
            $gate = $this->canEnterProduction($order);
            if (! $gate['allowed']) {
                throw new InvalidArgumentException($gate['reason'] ?? 'محجوب بواسطة البوابة المالية.');
            }
        }

        return DB::transaction(function () use ($order, $currentStage, $targetStage, $actor, $notes, $isRevisionLoop) {
            $updates = ['stage' => $targetStage];

            if ($targetStage === 4) {
                $updates['proof_status'] = 'pending';
            }

            if ($targetStage === 5) {
                $updates['specs_locked'] = true;
                if ((float) $order->wastage_percent <= 0) {
                    $updates['wastage_percent'] = $order->item?->default_wastage_percent
                        ?? PricingService::defaultWastageForActivity($order->activity_type);
                }
            }

            if ($targetStage === 8 && ! $order->delivered_at) {
                $updates['delivered_at'] = now();
            }

            $order->update($updates);

            if ($targetStage === 9 && ! $order->invoiced_at) {
                $this->issueInvoice($order);
            }

            OrderStageLog::create([
                'order_id' => $order->id,
                'user_id' => $actor?->id,
                'from_stage' => $currentStage,
                'to_stage' => $targetStage,
                'action' => $isRevisionLoop ? 'revision_requested' : 'stage_advanced',
                'notes' => $notes,
            ]);

            $this->dispatchStageNotification($order, $targetStage);

            return $order->fresh();
        });
    }

    public function approveProof(Order $order, ?User $actor, ?string $notes = null): Order
    {
        if ((int) $order->stage !== 4) {
            throw new InvalidArgumentException('لا يمكن اعتماد البروفة إلا في مرحلة اعتماد البروفة (4).');
        }

        $order->update([
            'proof_status' => 'approved',
            'proof_notes' => $notes ?: $order->proof_notes,
        ]);

        OrderStageLog::create([
            'order_id' => $order->id,
            'user_id' => $actor?->id,
            'from_stage' => 4,
            'to_stage' => 4,
            'action' => 'proof_approved',
            'notes' => $notes ?: 'اعتمد العميل البروفة للتنفيذ',
        ]);

        // Automatically enter production if financial gate allows
        $gate = $this->canEnterProduction($order->fresh());
        if ($gate['allowed']) {
            return $this->transition($order->fresh(), 5, $actor, 'انتقال تلقائي بعد اعتماد البروفة واجتياز البوابة المالية');
        }

        return $order->fresh();
    }

    public function requestProofRevision(Order $order, ?User $actor, string $notes): Order
    {
        if ((int) $order->stage !== 4) {
            throw new InvalidArgumentException('طلب التعديل متاح فقط في مرحلة اعتماد البروفة (4).');
        }

        $order->update([
            'proof_status' => 'revision_requested',
            'proof_notes' => $notes,
        ]);

        return $this->transition($order->fresh(), 3, $actor, $notes);
    }

    protected function issueInvoice(Order $order): void
    {
        $invoiceNumber = app(SequenceService::class)->nextInvoiceNumber();
        $amount = $order->effectiveTotal();

        $order->update([
            'invoice_number' => $invoiceNumber,
            'invoiced_at' => now(),
        ]);

        CustomerLedgerEntry::create([
            'customer_id' => $order->customer_id,
            'order_id' => $order->id,
            'entry_type' => 'invoice',
            'reference' => $invoiceNumber,
            'description' => "فاتورة مبيعات أمر شغل {$order->order_number} — {$order->title}",
            'debit' => $amount,
            'credit' => 0,
            'entry_date' => now()->toDateString(),
        ]);

        $accounting = app(AccountingService::class);
        $customerAcc = $accounting->ensureCustomerAccount($order->customer);
        $revenueAcc = $accounting->revenueAccountForActivity($order->activity_type);
        if ($customerAcc && $revenueAcc && $amount > 0) {
            $accounting->createJournalEntry(
                "قيد فاتورة مبيعات {$invoiceNumber} — {$order->title}",
                [
                    ['account_id' => $customerAcc->id, 'debit' => $amount, 'credit' => 0],
                    ['account_id' => $revenueAcc->id, 'debit' => 0, 'credit' => $amount],
                ],
                $invoiceNumber,
                $order->id
            );
        }
    }

    protected function dispatchStageNotification(Order $order, int $stage): void
    {
        $customerUser = $order->customer?->user;

        $payload = match ($stage) {
            4 => [
                'title' => "البروفة جاهزة للاعتماد — {$order->order_number}",
                'message' => "تم رفع البروفة الرقمية للطلب ({$order->title}). يرجى المراجعة والاعتماد أو طلب التعديل عبر البوابة.",
            ],
            8 => [
                'title' => "الطلب جاهز للتسليم / التركيب — {$order->order_number}",
                'message' => "اكتمل تجهيز وفحص طلبك ({$order->title}) وأصبح جاهزاً للتسليم أو التركيب.",
            ],
            9 => [
                'title' => "تم إصدار فاتورة المبيعات — {$order->invoice_number}",
                'message' => "تم إصدار الفاتورة رقم {$order->invoice_number} بمبلغ ".number_format($order->effectiveTotal(), 2).' ج.م وترحيلها لكشف حسابك.',
            ],
            default => null,
        };

        if (! $payload) {
            return;
        }

        foreach (['portal', 'email', 'whatsapp'] as $channel) {
            PortalNotification::create([
                'user_id' => $customerUser?->id,
                'order_id' => $order->id,
                'title' => $payload['title'],
                'message' => $payload['message'],
                'channel' => $channel,
            ]);
        }
    }
}
