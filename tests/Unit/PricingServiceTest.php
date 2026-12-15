<?php

namespace Tests\Unit;

use App\Models\Item;
use App\Services\PricingService;
use PHPUnit\Framework\TestCase;

class PricingServiceTest extends TestCase
{
    public function test_calculates_per_sqm_pricing_and_area(): void
    {
        $service = new PricingService;
        $item = new Item([
            'pricing_mode' => 'per_sqm',
            'base_price' => 450.00,
        ]);

        $result = $service->calculateEstimate($item, 2, 3.5, 2.0);

        $this->assertSame(7.0, $result['area_sqm']);
        $this->assertSame(450.0, $result['unit_price']);
        $this->assertSame(6300.0, $result['estimated_price']);
    }

    public function test_per_sqm_defaults_to_one_sqm_when_dimensions_missing(): void
    {
        $service = new PricingService;
        $item = new Item([
            'pricing_mode' => 'per_sqm',
            'base_price' => 300.00,
        ]);

        $result = $service->calculateEstimate($item, 3, null, null);

        $this->assertNull($result['area_sqm']);
        $this->assertSame(900.0, $result['estimated_price']);
    }

    public function test_calculates_tiered_pricing(): void
    {
        $service = new PricingService;
        $item = new Item([
            'pricing_mode' => 'tiered',
            'base_price' => 2.50,
            'tiers_json' => [
                ['min_qty' => 1000, 'price' => 1.80],
                ['min_qty' => 500, 'price' => 2.10],
                ['min_qty' => 2000, 'price' => 1.50],
            ],
        ]);

        $small = $service->calculateEstimate($item, 100, null, null);
        $mid = $service->calculateEstimate($item, 1200, null, null);
        $large = $service->calculateEstimate($item, 2500, null, null);

        $this->assertSame(2.50, $small['unit_price']);
        $this->assertSame(250.0, $small['estimated_price']);

        $this->assertSame(1.80, $mid['unit_price']);
        $this->assertSame(2160.0, $mid['estimated_price']);

        $this->assertSame(1.50, $large['unit_price']);
        $this->assertSame(3750.0, $large['estimated_price']);
    }

    public function test_returns_zero_estimate_when_item_is_null(): void
    {
        $service = new PricingService;
        $result = $service->calculateEstimate(null, 50, 2.0, 1.5);

        $this->assertSame(3.0, $result['area_sqm']);
        $this->assertSame(0.0, $result['unit_price']);
        $this->assertSame(0.0, $result['estimated_price']);
    }

    public function test_default_wastage_for_activity_types(): void
    {
        $this->assertSame(5.00, PricingService::defaultWastageForActivity('offset'));
        $this->assertSame(3.00, PricingService::defaultWastageForActivity('screen'));
        $this->assertSame(2.00, PricingService::defaultWastageForActivity('signage'));
        $this->assertSame(1.50, PricingService::defaultWastageForActivity('digital'));
    }
}
