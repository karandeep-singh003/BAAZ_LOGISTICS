<?php

namespace Tests\Feature;

use App\Models\Shipment;
use Tests\TestCase;

class ApiTest extends TestCase
{
    public function test_public_tracking_without_personal_data(): void
    {
        $s = Shipment::where('status', 'in_transit')->firstOrFail();
        $this->getJson('/api/v1/track/'.$s->awb)->assertOk()
            ->assertJsonPath('data.awb', $s->awb)
            ->assertJsonMissingPath('data.consignee');

        $this->postJson('/api/v1/track', ['numbers' => [$s->awb, 'NOPE']])->assertOk()
            ->assertJsonPath('data.1.status', 'not_found');
    }

    public function test_rates_and_pincodes(): void
    {
        $this->postJson('/api/v1/rates', ['origin' => '122001', 'destination' => '400059', 'service' => 'ptl', 'weight' => 180])
            ->assertOk()->assertJsonPath('data.zone', 'C');
        $this->getJson('/api/v1/pincodes/122001')->assertOk()->assertJsonPath('data.city', 'Gurugram');
    }

    public function test_private_endpoints_need_a_token(): void
    {
        $this->getJson('/api/v1/shipments')->assertUnauthorized();
    }

    public function test_token_scoped_to_own_shipments_and_booking(): void
    {
        $user = $this->demoCustomer();
        $token = $user->createToken('ERP', ['shipments:read', 'shipments:write'])->plainTextToken;
        $h = ['Authorization' => 'Bearer '.$token];

        $list = $this->getJson('/api/v1/shipments?per_page=100', $h)->assertOk();
        $this->assertNotEmpty($list->json('data'));
        $foreign = Shipment::where('customer_id', $this->otherCustomer()->id)->first();
        $this->assertNotContains($foreign->awb, array_column($list->json('data'), 'awb'));
        $this->getJson('/api/v1/shipments/'.$foreign->awb, $h)->assertNotFound();

        $this->postJson('/api/v1/shipments', [
            'service' => 'express', 'origin_pincode' => '160002', 'destination_pincode' => '560058',
            'consignee' => ['name' => 'Lab', 'phone' => '9876543210', 'address' => 'Peenya'], 'pieces' => 2, 'weight_kg' => 6.5,
            'declared_value' => 70000, 'invoice_number' => 'INV-API-1',
        ], $h)->assertStatus(422)->assertJsonValidationErrors('eway_bill_no');

        $this->postJson('/api/v1/shipments', [
            'service' => 'express', 'origin_pincode' => '160002', 'destination_pincode' => '560058',
            'consignee' => ['name' => 'Lab', 'phone' => '9876543210', 'address' => 'Peenya'], 'pieces' => 2, 'weight_kg' => 6.5,
            'declared_value' => 20000, 'invoice_number' => 'INV-API-1', 'reference' => 'SO-1',
        ], $h)->assertCreated()->assertJsonPath('data.status', 'booked')->assertJsonPath('data.consignee.name', 'Lab');
    }

    public function test_headless_content_api_in_hindi(): void
    {
        $this->getJson('/api/v1/content/services?lang=hi')->assertOk()
            ->assertJsonPath('lang', 'hi')
            ->assertJsonPath('data.0.title', 'फुल ट्रक लोड (FTL)');
    }

    public function test_staff_tokens_cannot_read_shipments_through_the_api(): void
    {
        $staff = \App\Models\User::where('email', 'gurpreet.kaur@baazlogistics.in')->firstOrFail();
        $token = $staff->createToken('probe', ['shipments:read'])->plainTextToken;
        $this->withToken($token)->getJson('/api/v1/shipments')->assertForbidden();
    }

    public function test_admin_html_is_sanitised(): void
    {
        $dirty = '<p onclick="x()">Hi <a href="javascript:alert(1)">l</a><script>alert(2)</script><b style="color:red">b</b></p>';
        $clean = safe_html($dirty);
        $this->assertStringNotContainsString('script', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('style=', $clean);
        $this->assertStringContainsString('<b>b</b>', $clean);
    }
}
