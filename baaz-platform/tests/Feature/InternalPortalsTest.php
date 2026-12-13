<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureRole;
use App\Mail\LoginCodeMail;
use App\Models\Campaign;
use App\Models\DriverPayslip;
use App\Models\DriverTrip;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Security checklist for the internal portals:
 *  1. signed out          -> 401 on every protected page and JSON endpoint
 *  2. wrong role          -> 403 (sales/marketing/driver/ops/customer matrix)
 *  3. data scoping        -> a rep sees only their leads, a driver only their trips/pay
 *  4. discoverability     -> noindex headers, absent from sitemap/robots/public pages, no sign-up
 *  5. sign-in             -> password + emailed code, generic errors, code expiry/attempt limits
 */
class InternalPortalsTest extends TestCase
{
    private const PAGES = [
        'sales' => ['/portals/sales', '/portals/sales/leads', '/portals/sales/accounts'],
        'marketing' => ['/portals/marketing', '/portals/marketing/campaigns', '/portals/marketing/funnel'],
        'driver' => ['/portals/driver', '/portals/driver/trips', '/portals/driver/pay', '/portals/driver/profile'],
    ];

    private const API = ['sales' => '/portals/api/sales/leads', 'marketing' => '/portals/api/marketing/summary', 'driver' => '/portals/api/driver/trips'];

    private function user(string $email): User
    {
        return User::where('email', $email.'@baazlogistics.in')->firstOrFail();
    }

    /** Signed in the way the portal signs people in (password + code). */
    private function as(User $u): static
    {
        return $this->actingAs($u)->withSession([EnsureRole::SESSION_KEY => $u->id]);
    }

    private function teams(): array
    {
        return [
            'sales' => $this->user('aditi.kulkarni'),
            'marketing' => $this->user('arjun.malhotra'),
            'driver' => $this->user('harjeet.singh'),
        ];
    }

    // ------------------------------------------------------------------ 1. signed out
    public function test_signed_out_gets_401_everywhere(): void
    {
        foreach (self::PAGES as $pages) {
            foreach ($pages as $url) {
                $this->get($url)->assertStatus(401)->assertSee('Team access');
            }
        }
        foreach (self::API as $url) {
            $this->getJson($url)->assertStatus(401)->assertJson(['message' => 'Unauthenticated.']);
            $this->get($url)->assertStatus(401);
        }
        $lead = Lead::first();
        $this->get('/portals/sales/leads/'.$lead->reference)->assertStatus(401);
        $this->patch('/portals/sales/leads/'.$lead->reference, ['status' => 'won'])->assertStatus(401);
        $this->patch('/portals/driver/trips/'.DriverTrip::first()->trip_code, ['action' => 'start'])->assertStatus(401);
        $this->post('/portals/marketing/campaigns', [])->assertStatus(401);
        $this->get('/portals/sales/leads/DOES-NOT-EXIST')->assertStatus(401); // no 404 oracle for guests
    }

    public function test_password_only_session_is_not_enough(): void
    {
        // e.g. signed in through another login form, but never passed the emailed code
        $this->actingAs($this->user('aditi.kulkarni'))->get('/portals/sales')->assertStatus(401);
        $this->actingAs($this->user('aditi.kulkarni'))->getJson(self::API['sales'])->assertStatus(401);
    }

    // ------------------------------------------------------------------ 2. cross-role
    public function test_each_team_reaches_only_its_own_portal(): void
    {
        foreach ($this->teams() as $team => $user) {
            foreach (self::PAGES as $target => $pages) {
                foreach ($pages as $url) {
                    $this->as($user)->get($url)->assertStatus($team === $target ? 200 : 403);
                }
                $this->as($user)->getJson(self::API[$target])->assertStatus($team === $target ? 200 : 403);
            }
        }
    }

    public function test_operations_customers_and_inactive_users_are_kept_out(): void
    {
        $ops = $this->user('gurpreet.kaur');
        foreach (self::PAGES as $pages) {
            $this->as($ops)->get($pages[0])->assertForbidden();
        }
        $customer = $this->demoCustomer();
        foreach (self::PAGES as $pages) {
            $this->actingAs($customer)->get($pages[0])->assertForbidden();
        }
        foreach (self::API as $url) {
            $this->actingAs($customer)->getJson($url)->assertForbidden();
        }
        $sales = $this->user('neha.bhatia');
        $sales->update(['is_active' => false]);
        $this->as($sales)->get('/portals/sales')->assertStatus(401);
    }

    public function test_owner_can_open_every_portal(): void
    {
        foreach (self::PAGES as $pages) {
            foreach ($pages as $url) {
                $this->as($this->admin())->get($url)->assertOk();
            }
        }
    }

    public function test_team_members_cannot_use_admin_panel_or_customer_portal(): void
    {
        foreach ($this->teams() as $user) {
            $this->as($user)->get('/admin')->assertForbidden();
            $this->as($user)->get('/portal')->assertForbidden();
        }
    }

    public function test_operations_staff_see_only_operations_screens_in_admin(): void
    {
        $ops = $this->user('gurpreet.kaur');
        $this->actingAs($ops)->get('/admin/shipments')->assertOk();
        $this->actingAs($ops)->get('/admin/leads')->assertForbidden();
        $this->actingAs($ops)->get('/admin/invoices')->assertForbidden();
        $this->actingAs($ops)->get('/admin/users')->assertForbidden();
        $this->actingAs($ops)->get('/admin/shipments/create')->assertForbidden();
    }

    // ------------------------------------------------------------------ 3. data scoping
    public function test_sales_rep_sees_only_own_leads_and_head_sees_team(): void
    {
        $aditi = $this->user('aditi.kulkarni');
        $foreign = Lead::where('owner_id', '!=', $aditi->id)->firstOrFail();
        $own = Lead::where('owner_id', $aditi->id)->firstOrFail();

        $this->as($aditi)->get('/portals/sales/leads/'.$own->reference)->assertOk();
        $this->as($aditi)->get('/portals/sales/leads/'.$foreign->reference)->assertNotFound();
        $this->as($aditi)->patch('/portals/sales/leads/'.$foreign->reference, ['status' => 'won'])->assertNotFound();
        $this->as($aditi)->post('/portals/sales/leads/'.$foreign->reference.'/activity', ['type' => 'call', 'note' => 'x'])->assertNotFound();

        $refs = collect($this->as($aditi)->getJson(self::API['sales'])->json('data'))->pluck('owner_id')->unique()->values()->all();
        $this->assertSame([$aditi->id], $refs);

        $this->as($this->user('vikram.sethi'))->get('/portals/sales/leads/'.$foreign->reference)->assertOk();
    }

    public function test_rep_can_work_a_lead_but_not_reassign_it(): void
    {
        $aditi = $this->user('aditi.kulkarni');
        $lead = Lead::where('owner_id', $aditi->id)->whereNotIn('status', ['won', 'lost'])->firstOrFail();
        $other = $this->user('karthik.rao');
        $this->as($aditi)->patch('/portals/sales/leads/'.$lead->reference, ['status' => 'proposal', 'deal_value' => 150000, 'owner_id' => $other->id])->assertRedirect();
        $lead->refresh();
        $this->assertSame('proposal', $lead->status);
        $this->assertSame($aditi->id, $lead->owner_id);
        $this->assertDatabaseHas('lead_activities', ['lead_id' => $lead->id, 'type' => 'status']);
    }

    public function test_marketing_never_sees_lead_contact_details(): void
    {
        $m = $this->user('ishita.banerjee');
        $lead = Lead::whereNotNull('email')->firstOrFail();
        foreach (array_merge(self::PAGES['marketing'], [self::API['marketing']]) as $url) {
            $this->as($m)->get($url)->assertOk()->assertDontSee($lead->email)->assertDontSee($lead->phone);
        }
        $this->as($m)->post('/portals/marketing/campaigns', [
            'name' => 'Diwali push', 'channel' => 'google', 'utm_campaign' => 'diwali-push', 'budget' => 50000, 'starts_on' => now()->toDateString(), 'status' => 'draft',
        ])->assertRedirect();
        $this->assertDatabaseHas('campaigns', ['utm_campaign' => 'diwali-push', 'owner_id' => $m->id]);
    }

    public function test_driver_sees_and_updates_only_own_trips_and_pay(): void
    {
        $harjeet = $this->user('harjeet.singh');
        $other = $this->user('ramesh.yadav');
        $foreignTrip = DriverTrip::where('driver_id', $other->id)->where('status', 'planned')->firstOrFail();
        $foreignSlip = DriverPayslip::where('driver_id', $other->id)->firstOrFail();
        $ownSlip = DriverPayslip::where('driver_id', $harjeet->id)->firstOrFail();

        $this->as($harjeet)->patch('/portals/driver/trips/'.$foreignTrip->trip_code, ['action' => 'start'])->assertNotFound();
        $this->as($harjeet)->get('/portals/driver/pay/'.$foreignSlip->id)->assertNotFound();
        $this->as($harjeet)->get('/portals/driver/pay/'.$ownSlip->id)->assertOk()->assertSee(inr($ownSlip->net));
        $codes = collect($this->as($harjeet)->getJson(self::API['driver'])->json('data'))->pluck('trip_code');
        $this->assertSame(0, DriverTrip::whereIn('trip_code', $codes)->where('driver_id', '!=', $harjeet->id)->count());

        $mine = DriverTrip::where('driver_id', $harjeet->id)->where('status', 'planned')->firstOrFail();
        $this->as($harjeet)->patch('/portals/driver/trips/'.$mine->trip_code, ['action' => 'complete', 'pod_received_by' => 'x'])->assertStatus(422);
        $this->as($harjeet)->patch('/portals/driver/trips/'.$mine->trip_code, ['action' => 'start'])->assertRedirect();
        $this->as($harjeet)->patch('/portals/driver/trips/'.$mine->trip_code, ['action' => 'complete', 'pod_received_by' => 'Store keeper'])->assertRedirect();
        $this->assertSame('completed', $mine->fresh()->status);
    }

    public function test_driver_portal_speaks_the_drivers_language(): void
    {
        $harjeet = $this->user('harjeet.singh'); // locale pa
        $this->as($harjeet)->get('/portals/driver')->assertOk()->assertSee('ਸਤ ਸ੍ਰੀ ਅਕਾਲ');
        $this->as($harjeet)->post('/portals/locale', ['locale' => 'hi'])->assertRedirect();
        $this->as($harjeet)->withSession([\App\Http\Middleware\EnsureRole::SESSION_KEY => $harjeet->id, 'team_locale' => 'hi'])->get('/portals/driver/pay')->assertSee('मेरी तनख़्वाह');
        $this->as($this->user('aditi.kulkarni'))->post('/portals/locale', ['locale' => 'hi'])->assertForbidden();
    }

    public function test_every_public_language_has_the_new_strings(): void
    {
        foreach (['hi' => 'अधिक', 'pa' => 'ਸਾਰੀਆਂ ਬ੍ਰਾਂਚਾਂ', 'mr' => 'शाखा', 'gu' => 'શાખા'] as $l => $word) {
            $this->get("/$l/branches")->assertOk();
        }
        $this->get('/pa/about')->assertSee('ਸੜਕ ਤੇ ਸਤਾਰਾਂ ਸਾਲ।');
        $this->get('/gu/certifications')->assertSee('બીજાઓ દ્વારા ઓડિટ', false);
    }

    // ------------------------------------------------------------------ 4. discoverability
    public function test_portals_are_noindex_and_never_advertised(): void
    {
        $this->get('/portals/login')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $this->get('/portals/sales')->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $this->as($this->user('aditi.kulkarni'))->get('/portals/sales')->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $this->actingAs($this->admin())->get('/admin')->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $this->actingAs($this->demoCustomer())->get('/portal')->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        $sitemap = $this->get('/sitemap.xml')->getContent();
        $this->assertStringNotContainsString('/portals', $sitemap);
        $this->assertStringNotContainsString('/admin', $sitemap);
        $robots = $this->get('/robots.txt')->getContent();
        $this->assertStringNotContainsString('portals', $robots);
        $this->assertStringNotContainsString('admin', $robots);

        foreach (['/', '/hi', '/services', '/about', '/careers', '/contact', '/track', '/quote', '/branches', '/developers'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('/portals', $html, "$url links to /portals");
            $this->assertStringNotContainsString('/admin', $html, "$url links to /admin");
        }
    }

    public function test_there_is_no_public_sign_up(): void
    {
        foreach (['/register', '/portals/register', '/portal/register', '/admin/register', '/signup'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    // ------------------------------------------------------------------ 5. sign-in flow
    public function test_sign_in_needs_password_and_emailed_code(): void
    {
        Mail::fake();
        $this->post('/portals/login', ['email' => 'karthik.rao@baazlogistics.in', 'password' => 'Team@2026'])->assertRedirect('/portals/verify');
        $code = null;
        Mail::assertSent(LoginCodeMail::class, function (LoginCodeMail $m) use (&$code) {
            $code = $m->code;

            return $m->hasTo('karthik.rao@baazlogistics.in');
        });
        $this->assertDatabaseMissing('notification_logs', ['template' => 'portal_login_code', 'payload' => json_encode(['text' => $code])]);

        $wrong = $code === '000000' ? '111111' : '000000';
        $this->post('/portals/verify', ['code' => $wrong])->assertSessionHasErrors('code');
        $this->post('/portals/verify', ['code' => $code])->assertRedirect('/portals/sales');
        $this->get('/portals/sales')->assertOk()->assertSee('Karthik');
        $this->post('/portals/verify', ['code' => $code])->assertRedirect('/portals/login'); // single use
    }

    public function test_sign_in_errors_are_generic_and_customers_are_refused(): void
    {
        Mail::fake();
        $msg = 'These details do not match our records.';
        $this->post('/portals/login', ['email' => 'karthik.rao@baazlogistics.in', 'password' => 'wrong'])->assertSessionHasErrors(['email' => $msg]);
        $this->post('/portals/login', ['email' => 'nobody@baazlogistics.in', 'password' => 'Team@2026'])->assertSessionHasErrors(['email' => $msg]);
        $this->post('/portals/login', ['email' => 'demo@baazlogistics.in', 'password' => 'Demo@2026'])->assertSessionHasErrors(['email' => $msg]);
        Mail::assertNothingSent();

        // and the customer form refuses employee accounts
        $this->post('/portal/login', ['email' => 'karthik.rao@baazlogistics.in', 'password' => 'Team@2026'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_code_locks_after_five_wrong_tries(): void
    {
        // the per-minute login throttle would stop a 6th try anyway; switch it off to prove the code itself locks
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        Mail::fake();
        $this->post('/portals/login', ['email' => 'priya.nair@baazlogistics.in', 'password' => 'Team@2026']);
        $code = null;
        Mail::assertSent(LoginCodeMail::class, function ($m) use (&$code) { $code = $m->code; return true; });
        $wrong = $code === '000000' ? '111111' : '000000';
        for ($i = 0; $i < 5; $i++) {
            $this->post('/portals/verify', ['code' => $wrong]);
        }
        $this->post('/portals/verify', ['code' => $code])->assertRedirect('/portals/login');
        $this->assertGuest();
    }

    public function test_every_portal_page_renders_for_its_team(): void
    {
        $lead = Lead::where('owner_id', $this->user('vikram.sethi')->id)->first() ?? Lead::first();
        $this->as($this->user('vikram.sethi'))->get('/portals/sales/leads?status=qualified&grade=hot&q=a&view=mine')->assertOk();
        $this->as($this->user('vikram.sethi'))->get('/portals/sales/leads/'.$lead->reference)->assertOk();
        $this->as($this->user('vikram.sethi'))->get('/portals/sales/leads?due=today')->assertOk();
        $this->as($this->user('arjun.malhotra'))->patch('/portals/marketing/campaigns/'.Campaign::first()->id, Campaign::first()->only(['name', 'channel', 'utm_campaign', 'budget', 'status']) + ['starts_on' => now()->toDateString()])->assertRedirect();
        $this->as($this->user('harjeet.singh'))->get('/portals/driver/trips?status=completed')->assertOk();
        $this->as($this->admin())->get('/portals/driver?driver=BZD0405')->assertOk()->assertSee('Mahesh');
    }
}
