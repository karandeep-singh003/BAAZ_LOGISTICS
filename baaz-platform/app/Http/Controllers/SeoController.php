<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\CaseStudy;
use App\Models\Industry;
use App\Models\JobOpening;
use App\Models\Service;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $xml = Cache::remember('sitemap.xml', 3600, function () {
            $locales = array_keys(config('baaz.locales'));
            $pages = collect(['home', 'services.index', 'industries.index', 'network', 'fleet', 'case-studies.index', 'about',
                'certifications', 'sustainability', 'branches.index', 'track', 'quote', 'rfq', 'pickup', 'partner', 'careers.index', 'contact', 'developers'])
                ->map(fn ($r) => [$r, []]);
            $pages = $pages
                ->merge(Service::where('is_active', true)->pluck('slug')->map(fn ($s) => ['services.show', [$s]]))
                ->merge(Industry::where('is_active', true)->pluck('slug')->map(fn ($s) => ['industries.show', [$s]]))
                ->merge(CaseStudy::where('is_active', true)->pluck('slug')->map(fn ($s) => ['case-studies.show', [$s]]))
                ->merge(Branch::where('is_active', true)->pluck('slug')->map(fn ($s) => ['branches.show', [$s]]))
                ->merge(JobOpening::where('is_active', true)->pluck('slug')->map(fn ($s) => ['careers.show', [$s]]));

            $out = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";
            foreach ($pages as [$route, $params]) {
                $alts = '';
                foreach ($locales as $l) {
                    $alts .= '<xhtml:link rel="alternate" hreflang="'.$l.'-IN" href="'.e(lroute($route, $params, $l)).'"/>';
                }
                foreach ($locales as $l) {
                    $out .= '<url><loc>'.e(lroute($route, $params, $l)).'</loc>'.$alts.'</url>'."\n";
                }
            }

            return $out.'</urlset>';
        });

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }

    public function robots(): Response
    {
        // internal areas are deliberately NOT listed here (robots.txt is public and would advertise them);
        // they send X-Robots-Tag: noindex instead and sit behind sign-in + role checks.
        $body = app()->isProduction()
            ? "User-agent: *\nDisallow: /portal\nDisallow: /tools/\nSitemap: ".route('sitemap')."\n"
            : "User-agent: *\nDisallow: /\n"; // never index staging / local

        return response($body, 200, ['Content-Type' => 'text/plain']);
    }
}
