<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\PickupRequest;
use App\Models\Shipment;
use Tests\TestCase;

/** Customer portal pop-up cards, in-place edits and the account page. */
class PortalCardsTest extends TestCase
{
    private function ajax(): array
    {
        return ['X-Requested-With' => 'XMLHttpRequest'];
    }

    public function test_cards_return_just_the_card_for_ajax_and_a_full_page_otherwise(): void
    {
        $u = $this->demoCustomer();
        $s = Shipment::where('customer_id', $u->customer_id)->firstOrFail();
        $inv = Invoice::where('customer_id', $u->customer_id)->firstOrFail();

        $card = $this->actingAs($u)->get('/portal/shipments/'.$s->awb, $this->ajax())->assertOk()->getContent();
        $this->assertStringNotContainsString('<html', $card);
        $this->assertStringContainsString($s->awb, $card);
        $this->actingAs($u)->get('/portal/shipments/'.$s->awb)->assertOk()->assertSee('<html', false)->assertSee($s->awb);
        $this->actingAs($u)->get('/portal/invoices/'.$inv->id, $this->ajax())->assertOk()->assertSee($inv->number);
        $this->actingAs($u)->get('/portal/reports/lane?o='.urlencode($s->origin_city).'&d='.urlencode($s->destination_city).'&from=2020-01-01', $this->ajax())->assertOk()->assertSee($s->awb);
    }

    public function test_other_customers_records_are_404_in_cards_and_edits(): void
    {
        $u = $this->demoCustomer();
        $foreign = Shipment::where('customer_id', $this->otherCustomer()->id)->firstOrFail();
        $foreignInv = Invoice::where('customer_id', $this->otherCustomer()->id)->firstOrFail();
        $this->actingAs($u)->get('/portal/shipments/'.$foreign->awb, $this->ajax())->assertNotFound();
        $this->actingAs($u)->get('/portal/invoices/'.$foreignInv->id, $this->ajax())->assertNotFound();
        $this->actingAs($u)->patch('/portal/shipments/'.$foreign->awb, ['consignee_name' => 'x', 'pieces' => 1])->assertNotFound();
        $lane = $this->actingAs($u)->get('/portal/reports/lane?o='.urlencode($foreign->origin_city).'&d='.urlencode($foreign->destination_city).'&from=2020-01-01', $this->ajax())->getContent();
        $this->assertStringNotContainsString($foreign->awb, $lane);
    }

    public function test_booking_can_be_edited_only_before_pickup(): void
    {
        $u = $this->demoCustomer();
        $booked = Shipment::where('customer_id', $u->customer_id)->where('status', 'booked')->first()
            ?? tap(Shipment::where('customer_id', $u->customer_id)->firstOrFail())->update(['status' => 'booked']);
        $moving = Shipment::where('customer_id', $u->customer_id)->where('status', 'in_transit')->firstOrFail();

        $this->actingAs($u)->patch('/portal/shipments/'.$booked->awb, ['consignee_name' => 'New Receiver', 'consignee_phone' => '9811100000', 'pieces' => 4], $this->ajax())
            ->assertOk()->assertSee('New Receiver')->assertSee('Booking updated.');
        $this->assertSame(4, $booked->fresh()->pieces);
        $this->actingAs($u)->get('/portal/shipments/'.$moving->awb.'/edit', $this->ajax())->assertForbidden();
        $this->actingAs($u)->patch('/portal/shipments/'.$moving->awb, ['consignee_name' => 'x', 'pieces' => 1])->assertForbidden();
        $this->actingAs($u)->patchJson('/portal/shipments/'.$booked->awb, ['consignee_name' => '', 'pieces' => 0], $this->ajax())->assertStatus(422)->assertJsonValidationErrors(['consignee_name', 'pieces']);
    }

    public function test_upcoming_pickup_can_be_rescheduled(): void
    {
        $u = $this->demoCustomer();
        $p = PickupRequest::where('customer_id', $u->customer_id)->firstOrFail();
        $p->update(['status' => 'requested', 'pickup_date' => today()->addDay()]);
        $this->actingAs($u)->get('/portal/pickups/'.$p->reference, $this->ajax())->assertOk()->assertSee('Edit pickup');
        $this->actingAs($u)->patch('/portal/pickups/'.$p->reference, ['pickup_date' => today()->addDays(3)->toDateString(), 'slot' => '15-18', 'name' => 'Store keeper', 'phone' => '9800000000', 'pieces' => 6], $this->ajax())
            ->assertOk()->assertSee('Pickup updated');
        $this->assertSame('15-18', $p->fresh()->slot);
        $p->update(['status' => 'completed']);
        $this->actingAs($u)->get('/portal/pickups/'.$p->reference.'/edit', $this->ajax())->assertForbidden();
    }

    public function test_name_can_be_changed_once_and_email_needs_the_password(): void
    {
        $u = $this->demoCustomer();
        $base = ['phone' => '+91 98100 00000', 'email' => $u->email, 'locale' => 'hi'];
        $this->actingAs($u)->get('/portal/account')->assertOk()->assertSee('only once');

        $this->actingAs($u)->patch('/portal/account', $base + ['name' => 'Asha Verma'])->assertRedirect('/portal/account');
        $u->refresh();
        $this->assertSame('Asha Verma', $u->name);
        $this->assertNotNull($u->name_changed_at);
        $this->assertSame('hi', $u->locale);

        $this->actingAs($u)->patch('/portal/account', $base + ['name' => 'Someone Else'])->assertSessionHasErrors('name');
        $this->assertSame('Asha Verma', $u->fresh()->name);
        $this->actingAs($u)->patch('/portal/account', $base + ['name' => 'Asha Verma', 'phone' => '+91 99999 11111'])->assertSessionHasNoErrors();

        $this->actingAs($u)->patch('/portal/account', ['name' => 'Asha Verma', 'email' => 'asha@example.in', 'locale' => 'en'])->assertSessionHasErrors('current_password');
        $this->actingAs($u)->patch('/portal/account', ['name' => 'Asha Verma', 'email' => 'asha@example.in', 'locale' => 'en', 'current_password' => 'Demo@2026'])->assertRedirect('/portal/account')->assertSessionHasNoErrors();
        $this->assertSame('asha@example.in', $u->fresh()->email);
    }

    public function test_password_change_requires_the_current_one(): void
    {
        $u = $this->demoCustomer();
        $this->actingAs($u)->patch('/portal/account/password', ['current_password' => 'wrong', 'password' => 'NewPass2026x', 'password_confirmation' => 'NewPass2026x'])->assertSessionHasErrors('current_password');
        $this->actingAs($u)->patch('/portal/account/password', ['current_password' => 'Demo@2026', 'password' => 'NewPass2026x', 'password_confirmation' => 'NewPass2026x'])->assertSessionHasNoErrors();
        $this->post('/portal/logout');
        $this->post('/portal/login', ['email' => $u->email, 'password' => 'NewPass2026x'])->assertRedirect('/portal');
    }
}
