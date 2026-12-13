<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Shipment;
use Tests\TestCase;

class PortalTest extends TestCase
{
    public function test_login_with_demo_account(): void
    {
        $this->post('/portal/login', ['email' => 'demo@baazlogistics.in', 'password' => 'Demo@2026'])->assertRedirect('/portal');
        $this->get('/portal')->assertOk()->assertSee('Arogya Lifesciences');
    }

    public function test_wrong_password_and_guest_redirect(): void
    {
        $this->post('/portal/login', ['email' => 'demo@baazlogistics.in', 'password' => 'nope'])->assertSessionHasErrors('email');
        $this->get('/portal/shipments')->assertRedirect('/portal/login');
    }

    public function test_every_portal_page_renders(): void
    {
        $this->actingAs($this->demoCustomer());
        $s = Shipment::where('customer_id', $this->demoCustomer()->customer_id)->where('status', 'delivered')->first();
        foreach (['/portal', '/portal/shipments', '/portal/shipments?status=active&q=Hyd', '/portal/shipments/'.$s->awb, '/portal/book',
            '/portal/pickups', '/portal/invoices', '/portal/eway-bills', '/portal/eway-bills?filter=expiring', '/portal/reports', '/portal/api-keys'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_customers_cannot_see_each_others_data(): void
    {
        $this->actingAs($this->demoCustomer());
        $foreign = Shipment::where('customer_id', $this->otherCustomer()->id)->first();
        $foreignInvoice = Invoice::where('customer_id', $this->otherCustomer()->id)->first();

        $this->get('/portal/shipments/'.$foreign->awb)->assertNotFound();
        $this->get('/portal/shipments/'.$foreign->awb.'/pod')->assertNotFound();
        $this->get('/portal/invoices/'.$foreignInvoice->id.'/pdf')->assertNotFound();
        $this->postJson('/portal/invoices/'.$foreignInvoice->id.'/pay')->assertNotFound();
    }

    public function test_booking_creates_a_shipment_with_awb_and_freight(): void
    {
        $this->actingAs($this->demoCustomer());
        $r = $this->post('/portal/book', [
            'service_code' => 'ptl', 'origin_pincode' => '160002', 'destination_pincode' => '500055', 'consignee_name' => 'Medplus Depot',
            'consignee_phone' => '9876500000', 'consignee_address' => 'IDA Jeedimetla', 'pieces' => 10, 'actual_weight' => 240,
            'declared_value' => 185000, 'invoice_number' => 'INV/26/1', 'eway_bill_no' => '341000123456', 'pickup_date' => now()->toDateString(),
        ]);
        $s = Shipment::latest('id')->first();
        $r->assertRedirect('/portal/shipments/'.$s->awb);
        $this->assertMatchesRegularExpression('/^BZ\d{10}$/', $s->awb);
        $this->assertGreaterThan(0, $s->freight_amount);
        $this->assertSame('portal', $s->booking_source);
        $this->assertCount(1, $s->events);
    }

    public function test_eway_bill_required_above_50000(): void
    {
        $this->actingAs($this->demoCustomer());
        $this->post('/portal/book', [
            'service_code' => 'ptl', 'origin_pincode' => '160002', 'destination_pincode' => '500055', 'consignee_name' => 'X', 'consignee_phone' => '9876500000',
            'consignee_address' => 'Y', 'pieces' => 1, 'actual_weight' => 20, 'declared_value' => 60000, 'invoice_number' => 'A', 'pickup_date' => now()->toDateString(),
        ])->assertSessionHasErrors('eway_bill_no');
    }

    public function test_pod_and_invoice_pdfs_download(): void
    {
        $this->actingAs($this->demoCustomer());
        $s = Shipment::where('customer_id', $this->demoCustomer()->customer_id)->where('status', 'delivered')->first();
        $inv = Invoice::where('customer_id', $this->demoCustomer()->customer_id)->first();

        $this->get('/portal/shipments/'.$s->awb.'/pod')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/portal/invoices/'.$inv->id.'/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_demo_payment_marks_invoice_paid(): void
    {
        $this->actingAs($this->demoCustomer());
        $inv = Invoice::where('customer_id', $this->demoCustomer()->customer_id)->where('status', '!=', 'paid')->firstOrFail();

        $start = $this->postJson('/portal/invoices/'.$inv->id.'/pay')->assertOk()->assertJson(['gateway' => 'demo', 'amount' => $inv->total]);
        $this->postJson($start->json('confirm_url'), ['method' => 'upi'])->assertOk()->assertJson(['status' => 'paid']);

        $this->assertSame('paid', $inv->fresh()->status);
        $this->postJson('/portal/invoices/'.$inv->id.'/pay')->assertStatus(422); // can't pay twice
    }

    public function test_mis_export_xlsx_and_csv(): void
    {
        $this->actingAs($this->demoCustomer());
        $this->get('/portal/reports/export')->assertOk()->assertDownload();
        $csv = $this->get('/portal/reports/export?format=csv');
        $csv->assertOk();
        $this->assertStringStartsWith('AWB,LR,Service', $csv->streamedContent());
    }

    public function test_employee_accounts_get_403_in_the_customer_portal(): void
    {
        $this->actingAs($this->admin())->get('/portal')->assertForbidden();
    }
}
