<?php

namespace Tests\Feature;

use App\Models\Shipment;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    public static function pages(): array
    {
        return array_map(fn ($p) => [$p], [
            '/', '/services', '/services/full-truck-load', '/services/cold-chain', '/services/customs-clearance',
            '/industries', '/industries/pharma-healthcare', '/industries/automotive', '/network', '/fleet-and-infrastructure',
            '/case-studies', '/case-studies/generics-maker-cuts-transit-time', '/about', '/certifications', '/sustainability',
            '/branches', '/branches/gurugram', '/branches/guwahati', '/developers', '/legal/privacy', '/legal/terms', '/legal/cookies',
            '/track', '/quote', '/rfq', '/pickup', '/partner-with-us', '/careers', '/careers/heavy-vehicle-driver-ludhiana',
            '/contact', '/privacy-request', '/photo-credits', '/portal/login',
        ]);
    }

    #[DataProvider('pages')]
    public function test_page_renders_in_every_language(string $path): void
    {
        foreach (['', '/hi', '/pa', '/mr', '/gu'] as $prefix) {
            if ($path === '/portal/login' && $prefix) {
                continue;
            }
            $url = $prefix.($path === '/' && $prefix ? '' : $path);
            $this->get($url ?: '/')->assertOk()->assertSee('BAAZ', false);
        }
    }

    public function test_language_prefix_sets_html_lang_and_hreflang(): void
    {
        $this->get('/hi/services/full-truck-load')
            ->assertOk()
            ->assertSee('lang="hi-IN"', false)
            ->assertSee('फुल ट्रक लोड', false)
            ->assertSee('hreflang="gu-IN"', false);
    }

    public function test_security_headers_are_sent(): void
    {
        $r = $this->get('/');
        $this->assertStringContainsString("default-src 'self'", $r->headers->get('Content-Security-Policy'));
        $r->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_unknown_pages_and_inactive_content_404(): void
    {
        $this->get('/services/nope')->assertNotFound();
        $this->get('/legal/not-a-page')->assertNotFound();
        $this->get('/xx/services')->assertNotFound();
    }

    public function test_sitemap_lists_localised_urls(): void
    {
        $this->get('/sitemap.xml')->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertSee('/hi/branches/pune', false)
            ->assertSee('hreflang="pa-IN"', false);
    }

    public function test_multi_number_tracking_masks_personal_data(): void
    {
        $s = Shipment::where('status', 'delivered')->firstOrFail();
        $other = Shipment::where('status', 'in_transit')->firstOrFail();

        $this->get('/track?numbers='.$s->awb.','.$other->awb.',NOTREAL1')
            ->assertOk()
            ->assertSee($s->awb)->assertSee($other->awb)
            ->assertSee('NOTREAL1')
            ->assertDontSee($s->consignee_phone)
            ->assertDontSee($s->consignee_name);
    }

    public function test_pincode_lookup(): void
    {
        $this->getJson('/tools/pincode/560058')->assertOk()->assertJson(['city' => 'Bengaluru', 'oda' => false, 'known' => true]);
        $this->getJson('/tools/pincode/799001')->assertOk()->assertJson(['state' => 'Tripura', 'oda' => true, 'special' => true]);
        $this->getJson('/tools/pincode/012345')->assertNotFound();
    }
}
