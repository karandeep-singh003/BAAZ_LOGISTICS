<?php

namespace Tests\Feature;

use App\Models\Consent;
use App\Models\DataRequest;
use App\Models\JobApplication;
use App\Models\JobOpening;
use App\Models\Lead;
use App\Models\NotificationLog;
use App\Models\PickupRequest;
use App\Models\VendorApplication;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FormsTest extends TestCase
{
    private function rfq(array $over = []): array
    {
        return $this->formStart() + $over + [
            'service_code' => 'ftl', 'industry' => 'pharma-healthcare',
            'lanes' => [['from' => 'Ludhiana', 'to' => 'Chennai'], ['from' => 'Ludhiana', 'to' => 'Pune']],
            'monthly_volume' => '100-500', 'frequency' => 'weekly', 'timeline' => 'immediate',
            'name' => 'Asha Verma', 'company' => 'Verma Pharma', 'designation' => 'Head of Supply Chain',
            'email' => 'asha@vermapharma.in', 'phone' => '+91 98765 43210', 'needs_temperature_control' => '1',
        ];
    }

    public function test_rfq_creates_a_scored_lead_with_consent_and_attribution(): void
    {
        $this->get('/services/full-truck-load?utm_source=google&utm_medium=cpc&utm_campaign=ftl-q4');
        $this->post('/rfq', $this->rfq())->assertRedirect('/rfq')->assertSessionHas('submitted');

        $lead = Lead::latest('id')->first();
        $this->assertSame('rfq', $lead->type);
        $this->assertSame(['Ludhiana → Chennai', 'Ludhiana → Pune'], $lead->lanes);
        $this->assertSame('hot', $lead->grade);
        $this->assertSame('google', $lead->utm_source);
        $this->assertSame('ftl-q4', $lead->utm_campaign);
        $this->assertStringStartsWith('/services/full-truck-load', $lead->landing_page);
        $this->assertSame('lead_contact', $lead->consent->purpose);
        $this->assertSame(config('baaz.privacy_notice_version'), $lead->consent->notice_version);
        $this->assertNotNull($lead->consent->ip_hash);
        $this->assertDatabaseHas('notification_logs', ['template' => 'lead_received', 'driver' => 'log', 'notifiable_id' => $lead->id]);
    }

    public function test_rfq_requires_consent_and_valid_phone(): void
    {
        $this->post('/rfq', array_merge($this->rfq(), ['consent' => null, 'phone' => '12345']))
            ->assertSessionHasErrors(['consent', 'phone']);
    }

    public function test_bots_are_blocked(): void
    {
        $this->post('/rfq', array_merge($this->rfq(), ['website' => 'http://spam.example']))->assertStatus(422);
        $this->post('/rfq', array_merge($this->rfq(), ['_t' => time()]))->assertStatus(422);
    }

    public function test_quote_request_stores_the_calculated_price(): void
    {
        $payload = json_encode(['input' => ['origin' => '122001', 'destination' => '400059', 'service' => 'ptl', 'weight' => '180'], 'result' => ['total' => 4512, 'zone' => 'C', 'lines' => []]]);
        $this->post('/quote/request', $this->formStart() + ['name' => 'Ravi', 'phone' => '9876543210', 'quote_payload' => $payload])->assertRedirect('/quote');

        $lead = Lead::latest('id')->first();
        $this->assertSame('quote', $lead->type);
        $this->assertSame(4512, $lead->details['quote']['total']);
    }

    public function test_pickup_booking_with_whatsapp_opt_in(): void
    {
        $this->post('/pickup', $this->formStart() + [
            'name' => 'Sunil', 'phone' => '9810012345', 'pickup_address' => 'Shop 12, Chandni Chowk', 'pickup_pincode' => '110006',
            'destination_pincode' => '400059', 'pickup_date' => now()->addDay()->toDateString(), 'slot' => '12-15',
            'service_code' => 'ptl', 'pieces' => 4, 'weight' => 60, 'whatsapp_opt_in' => '1',
        ])->assertRedirect('/pickup');

        $p = PickupRequest::latest('id')->first();
        $this->assertTrue($p->whatsapp_opt_in);
        $this->assertSame(2, Consent::where('subject_phone', '9810012345')->count()); // pickup + whatsapp
        $this->assertTrue(NotificationLog::where('template', 'pickup_confirmed')->where('recipient', '9810012345')->exists());
    }

    public function test_vendor_onboarding_stores_documents_privately(): void
    {
        Storage::fake('local');
        $this->post('/partner-with-us', $this->formStart() + [
            'applicant_type' => 'fleet_owner', 'name' => 'Gurdev Singh', 'phone' => '9814012345', 'city' => 'Ludhiana', 'state' => 'Punjab',
            'pan' => 'abcde1234f', 'vehicle_count' => 6, 'vehicle_types' => ['32ft-mxl', '22ft'], 'preferred_routes' => 'Ludhiana → Delhi, Delhi → Mumbai',
            'documents' => [UploadedFile::fake()->create('rc.pdf', 200, 'application/pdf')],
        ])->assertRedirect('/partner-with-us');

        $v = VendorApplication::latest('id')->first();
        $this->assertSame('ABCDE1234F', $v->pan);
        $this->assertSame(['Ludhiana → Delhi', 'Delhi → Mumbai'], $v->preferred_routes);
        Storage::disk('local')->assertExists($v->documents[0]);
    }

    public function test_driver_application_in_punjabi(): void
    {
        $job = JobOpening::where('slug', 'heavy-vehicle-driver-ludhiana')->first();
        $this->post('/pa/careers/apply', $this->formStart() + [
            'job_opening_id' => $job->id, 'name' => 'Harbhajan Singh', 'phone' => '9876501234', 'city' => 'Ludhiana',
            'license_type' => 'HGMV', 'experience_years' => 8, 'whatsapp_opt_in' => '1',
        ])->assertRedirect('/pa/careers/heavy-vehicle-driver-ludhiana');

        $a = JobApplication::latest('id')->first();
        $this->assertSame('pa', $a->language);
        $this->assertSame('careers', $a->consent->purpose ?? Consent::find($a->consent_id)->purpose);
    }

    public function test_dpdp_request_gets_a_30_day_deadline(): void
    {
        $this->post('/privacy-request', ['_t' => time() - 30, 'request_type' => 'erasure', 'name' => 'Test User', 'email' => 't@example.com', 'details' => 'Please erase my quote data.', 'declaration' => '1'])
            ->assertRedirect('/privacy-request');
        $r = DataRequest::latest('id')->first();
        $this->assertSame('erasure', $r->request_type);
        $this->assertTrue($r->due_at->between(now()->addDays(29), now()->addDays(31)));
    }

    public function test_forms_are_rate_limited(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/contact', []);
        }
        $this->post('/contact', [])->assertStatus(429);
    }
}
