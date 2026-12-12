<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\CaseStudy;
use App\Models\Certification;
use App\Models\EsgMetric;
use App\Models\Facility;
use App\Models\Industry;
use App\Models\Leader;
use App\Models\Milestone;
use App\Models\Page;
use App\Models\Service;
use App\Models\VehicleType;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/** Public marketing pages. Content comes from the CMS tables (admin panel). */
class PagesController extends Controller
{
    public function home(): View
    {
        return view('pages.home', [
            'services' => Service::where('is_active', true)->orderBy('sort')->get(),
            'industries' => Industry::where('is_active', true)->orderBy('sort')->get(),
            'cases' => CaseStudy::with('industry')->where('is_active', true)->where('is_featured', true)->latest('published_on')->take(3)->get(),
            'certs' => Certification::where('is_active', true)->orderBy('sort')->get(),
            'branches' => $this->mapBranches(),
            'esg' => EsgMetric::orderBy('sort')->take(4)->get(),
        ]);
    }

    public function services(): View
    {
        return view('pages.services.index', ['services' => Service::where('is_active', true)->orderBy('sort')->get()]);
    }

    public function service(Service $service): View
    {
        abort_unless($service->is_active, 404);

        return view('pages.services.show', [
            'service' => $service,
            'others' => Service::where('is_active', true)->whereKeyNot($service->id)->orderBy('sort')->get(),
            'cases' => $service->caseStudies()->with('industry')->where('is_active', true)->get(),
            'industries' => Industry::where('is_active', true)->orderBy('sort')->get(),
        ]);
    }

    public function industries(): View
    {
        return view('pages.industries.index', ['industries' => Industry::where('is_active', true)->orderBy('sort')->get()]);
    }

    public function industry(Industry $industry): View
    {
        abort_unless($industry->is_active, 404);

        return view('pages.industries.show', [
            'industry' => $industry,
            'cases' => $industry->caseStudies()->with(['service', 'industry'])->where('is_active', true)->get(),
            'services' => Service::where('is_active', true)->orderBy('sort')->get(),
            'others' => Industry::where('is_active', true)->whereKeyNot($industry->id)->orderBy('sort')->get(),
        ]);
    }

    public function network(): View
    {
        $branches = $this->mapBranches();

        return view('pages.network', [
            'branches' => $branches,
            'regions' => $branches->groupBy('region')->map->count(),
        ]);
    }

    public function fleet(): View
    {
        return view('pages.fleet', [
            'vehicles' => VehicleType::where('is_active', true)->orderBy('sort')->get(),
            'facilities' => Facility::orderBy('sort')->get(),
        ]);
    }

    public function caseStudies(): View
    {
        return view('pages.case-studies.index', [
            'cases' => CaseStudy::with(['industry', 'service'])->where('is_active', true)->latest('published_on')->get(),
            'industries' => Industry::where('is_active', true)->orderBy('sort')->get(),
        ]);
    }

    public function caseStudy(CaseStudy $caseStudy): View
    {
        abort_unless($caseStudy->is_active, 404);
        $caseStudy->load(['industry', 'service']);

        return view('pages.case-studies.show', [
            'case' => $caseStudy,
            'more' => CaseStudy::with('industry')->where('is_active', true)->whereKeyNot($caseStudy->id)->latest('published_on')->take(3)->get(),
        ]);
    }

    public function about(): View
    {
        return view('pages.about', [
            'leaders' => Leader::orderBy('sort')->get(),
            'milestones' => Milestone::orderBy('sort')->get(),
            'certs' => Certification::where('is_active', true)->orderBy('sort')->take(4)->get(),
        ]);
    }

    public function certifications(): View
    {
        return view('pages.certifications', ['certs' => Certification::where('is_active', true)->orderBy('sort')->get()->groupBy('category')]);
    }

    public function sustainability(): View
    {
        return view('pages.sustainability', [
            'metrics' => EsgMetric::orderBy('sort')->get(),
            'ev' => VehicleType::where('is_ev', true)->first(),
        ]);
    }

    public function branches(): View
    {
        $branches = Branch::where('is_active', true)->orderByRaw("FIELD(type, 'hq', 'hub', 'branch')")->orderBy('city')->get();

        return view('pages.branches.index', ['byState' => $branches->groupBy('state')->sortKeys(), 'count' => $branches->count()]);
    }

    public function branch(Branch $branch): View
    {
        abort_unless($branch->is_active, 404);

        return view('pages.branches.show', [
            'branch' => $branch,
            'nearby' => Branch::where('is_active', true)->where('region', $branch->region)->whereKeyNot($branch->id)->orderBy('city')->take(6)->get(),
            'services' => Service::where('is_active', true)->whereIn('code', $branch->services ?? [])->orderBy('sort')->get(),
            'samplePins' => $branch->pincodes()->orderBy('pincode')->take(12)->pluck('pincode'),
        ]);
    }

    public function developers(): View
    {
        return view('pages.developers');
    }

    /** Unsplash photographers (public/images/site/credits.json, written by tools/web_images.py). */
    public function credits(): View
    {
        $file = public_path('images/site/credits.json');

        return view('pages.credits', ['credits' => is_file($file) ? json_decode(file_get_contents($file), true) : []]);
    }

    public function legal(Page $page): View
    {
        abort_unless(in_array($page->slug, ['privacy', 'terms', 'cookies'], true), 404);

        return view('pages.legal', ['page' => $page]);
    }

    /** Branches with map coordinates, cached (used by the home teaser and the network page). */
    private function mapBranches()
    {
        $locale = app()->getLocale();

        // cache plain arrays only (the cache store refuses to unserialize objects)
        $rows = Cache::remember("map.branches.$locale", 600, fn () => Branch::where('is_active', true)->get()->map(function (Branch $b) {
            [$x, $y] = \App\Support\IndiaPostal::mapXY($b->lng, $b->lat);

            return [
                'id' => $b->id, 'slug' => $b->slug, 'name' => $b->name, 'city' => $b->city, 'state' => $b->state,
                'region' => $b->region, 'type' => $b->type, 'address' => $b->address, 'phone' => $b->phone, 'hours' => $b->hours,
                'pincodes' => $b->pincodes_served, 'sqft' => $b->area_sqft, 'x' => $x, 'y' => $y,
                'url' => lroute('branches.show', $b->slug),
            ];
        })->all());

        return collect($rows)->map(fn ($r) => (object) $r);
    }
}
