<?php

namespace Tests\Feature;

use App\Services\RateCalculator;
use InvalidArgumentException;
use Tests\TestCase;

class RateCalculatorTest extends TestCase
{
    private function quote(array $in): array
    {
        return app(RateCalculator::class)->quote($in);
    }

    public function test_zones(): void
    {
        $this->assertSame('A', $this->quote(['origin' => '122001', 'destination' => '122005', 'service' => 'ptl', 'weight' => 50])['zone']);
        $this->assertSame('C', $this->quote(['origin' => '122001', 'destination' => '400059', 'service' => 'ptl', 'weight' => 50])['zone']);
        $this->assertSame('B', $this->quote(['origin' => '141010', 'destination' => '302022', 'service' => 'ptl', 'weight' => 50])['zone']);
        $this->assertSame('D', $this->quote(['origin' => '141010', 'destination' => '641021', 'service' => 'ptl', 'weight' => 50])['zone']);
        $this->assertSame('E', $this->quote(['origin' => '122001', 'destination' => '781001', 'service' => 'ptl', 'weight' => 50])['zone']);
    }

    public function test_ptl_price_is_itemised_and_adds_up(): void
    {
        $q = $this->quote(['origin' => '122001', 'destination' => '400059', 'service' => 'ptl', 'weight' => 180, 'declared_value' => 95000]);

        $this->assertSame(180.0, (float) $q['chargeable_weight']);
        $this->assertSame($q['subtotal'], array_sum(array_column($q['lines'], 'amount')));
        $this->assertSame((int) round($q['subtotal'] * 0.18), (int) $q['gst']);
        $this->assertSame($q['subtotal'] + $q['gst'], $q['total']);
        $this->assertSame('3–4', $q['transit_days']);
    }

    public function test_minimum_and_volumetric_weight(): void
    {
        $min = $this->quote(['origin' => '122001', 'destination' => '400059', 'service' => 'ptl', 'weight' => 3]);
        $this->assertSame(20.0, (float) $min['chargeable_weight']);

        $vol = $this->quote(['origin' => '122001', 'destination' => '400059', 'service' => 'ptl', 'weight' => 10, 'pieces' => 2, 'length' => 100, 'width' => 60, 'height' => 60]);
        $this->assertSame(160.0, (float) $vol['chargeable_weight']); // 2 × 100×60×60 / 4500
    }

    public function test_oda_surcharge_for_pincodes_outside_the_network(): void
    {
        $q = $this->quote(['origin' => '122001', 'destination' => '799001', 'service' => 'ptl', 'weight' => 40]);
        $this->assertTrue($q['destination']['oda']);
        $this->assertContains(850, array_column($q['lines'], 'amount'));
    }

    public function test_ftl_uses_vehicle_rate_per_km(): void
    {
        $q = $this->quote(['origin' => '122050', 'destination' => '410501', 'service' => 'ftl', 'vehicle_type' => '32ft-mxl']);
        $this->assertSame('32ft-mxl', $q['vehicle']['code']);
        $this->assertGreaterThan(1000, $q['distance_km']);
        $this->assertGreaterThan(80000, $q['total']);
    }

    public function test_invalid_pincodes_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->quote(['origin' => '000000', 'destination' => '400059', 'service' => 'ptl', 'weight' => 10]);
    }

    public function test_quote_endpoint_validates_and_returns_json(): void
    {
        $this->postJson('/tools/quote', ['origin' => '122001', 'destination' => '400059', 'service' => 'express', 'weight' => 4.2])
            ->assertOk()->assertJsonStructure(['total', 'gst', 'lines', 'transit_days', 'zone', 'distance_km']);
        $this->postJson('/tools/quote', ['origin' => '12', 'service' => 'ptl'])->assertStatus(422);
    }
}
