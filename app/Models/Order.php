<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STAGES = [
        1 => ['name' => 'طلب جديد', 'en' => 'New Order', 'dept' => 'العميل / المبيعات'],
        2 => ['name' => 'ما قبل التصميم', 'en' => 'Pre-Design', 'dept' => 'المبيعات / منسق فني'],
        3 => ['name' => 'التصميم والتجهيز', 'en' => 'Design & Pre-press', 'dept' => 'قسم التصميم'],
        4 => ['name' => 'اعتماد البروفة', 'en' => 'Client Approval', 'dept' => 'العميل'],
        5 => ['name' => 'قيد التشغيل / الطباعة', 'en' => 'In Production', 'dept' => 'مدير الإنتاج'],
        6 => ['name' => 'التشطيب والتجميع', 'en' => 'Finishing', 'dept' => 'الإنتاج / التشطيب'],
        7 => ['name' => 'فحص الجودة والتغليف', 'en' => 'QC & Packing', 'dept' => 'مراقبة الجودة'],
        8 => ['name' => 'جاهز للتسليم / التركيب', 'en' => 'Delivery', 'dept' => 'المخازن / التركيبات'],
        9 => ['name' => 'مكتمل ومفوتر', 'en' => 'Completed', 'dept' => 'الحسابات'],
    ];

    protected $fillable = [
        'order_number',
        'customer_id',
        'item_id',
        'created_by',
        'title',
        'activity_type',
        'quantity',
        'width_m',
        'height_m',
        'area_sqm',
        'attributes_json',
        'notes',
        'stage',
        'estimated_price',
        'final_price',
        'required_down_payment',
        'down_payment_paid',
        'credit_exception',
        'credit_exception_by',
        'specs_locked',
        'wastage_percent',
        'proof_status',
        'proof_notes',
        'design_file_path',
        'design_file_name',
        'proof_file_path',
        'proof_file_name',
        'delivery_address',
        'scheduled_delivery_at',
        'delivered_at',
        'invoice_number',
        'invoiced_at',
    ];

    protected function casts(): array
    {
        return [
            'attributes_json' => 'array',
            'width_m' => 'decimal:2',
            'height_m' => 'decimal:2',
            'area_sqm' => 'decimal:2',
            'estimated_price' => 'decimal:2',
            'final_price' => 'decimal:2',
            'required_down_payment' => 'decimal:2',
            'down_payment_paid' => 'decimal:2',
            'credit_exception' => 'boolean',
            'specs_locked' => 'boolean',
            'wastage_percent' => 'decimal:2',
            'scheduled_delivery_at' => 'datetime',
            'delivered_at' => 'datetime',
            'invoiced_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function stageLogs(): HasMany
    {
        return $this->hasMany(OrderStageLog::class)->latest();
    }

    public function changeRequests(): HasMany
    {
        return $this->hasMany(OrderChangeRequest::class)->latest();
    }

    public function outsourceJobs(): HasMany
    {
        return $this->hasMany(OutsourceJob::class)->latest();
    }

    public function materialIssues(): HasMany
    {
        return $this->hasMany(OrderMaterialIssue::class)->latest();
    }

    public function portalNotifications(): HasMany
    {
        return $this->hasMany(PortalNotification::class)->latest();
    }

    public function clientFiles(): HasMany
    {
        return $this->hasMany(OrderClientFile::class)->latest();
    }

    public function stageName(): string
    {
        return self::STAGES[$this->stage]['name'] ?? "مرحلة {$this->stage}";
    }

    public function stageDept(): string
    {
        return self::STAGES[$this->stage]['dept'] ?? '';
    }

    public function activityLabel(): string
    {
        return ActivityType::labelFor((string) $this->activity_type);
    }

    public function approvedChangeRequestsTotal(): float
    {
        if (array_key_exists('approved_change_requests_sum_extra_cost', $this->attributes)) {
            return round((float) ($this->attributes['approved_change_requests_sum_extra_cost'] ?? 0), 2);
        }

        if ($this->relationLoaded('changeRequests')) {
            return round((float) $this->changeRequests->where('status', 'approved')->sum('extra_cost'), 2);
        }

        return round((float) $this->changeRequests()->reorder()->where('status', 'approved')->sum('extra_cost'), 2);
    }

    public function effectiveTotal(): float
    {
        $base = (float) ($this->final_price > 0 ? $this->final_price : $this->estimated_price);

        return round($base + $this->approvedChangeRequestsTotal(), 2);
    }

    public function materialCostTotal(): float
    {
        if ($this->relationLoaded('materialIssues')) {
            return round((float) $this->materialIssues->sum('total_cost'), 2);
        }

        return round((float) $this->materialIssues()->reorder()->sum('total_cost'), 2);
    }

    public function outsourceCostTotal(): float
    {
        if ($this->relationLoaded('outsourceJobs')) {
            return round((float) $this->outsourceJobs->sum('cost'), 2);
        }

        return round((float) $this->outsourceJobs()->reorder()->sum('cost'), 2);
    }

    public function estimatedProfit(): float
    {
        return round($this->effectiveTotal() - $this->materialCostTotal() - $this->outsourceCostTotal(), 2);
    }
}
