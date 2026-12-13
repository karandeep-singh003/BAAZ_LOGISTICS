<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\JobApplication;
use App\Models\Lead;
use App\Models\PickupRequest;
use App\Models\VendorApplication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Marketing portal: campaigns + the funnel in aggregate.
 * By design no query here selects a lead's name, phone, email or company: marketing sees counts, never people.
 */
class MarketingController extends Controller
{
    /** Leads per utm_campaign, plus how many of them were won. */
    private function campaignLeads(): array
    {
        return Lead::whereNotNull('utm_campaign')->groupBy('utm_campaign')
            ->selectRaw('utm_campaign, count(*) leads, sum(status = "won") won, sum(grade = "hot") hot')->get()->keyBy('utm_campaign')->all();
    }

    public function dashboard(): View
    {
        $now = Carbon::now();
        $since = $now->copy()->subDays(30);
        $per = $this->campaignLeads();
        $campaigns = Campaign::with('owner:id,name')->orderByRaw("field(status,'live','paused','draft','ended')")->orderByDesc('spend')->get();
        $spend = (int) Campaign::sum('spend');
        $paidLeads = collect($per)->only($campaigns->pluck('utm_campaign'))->sum('leads');

        return view('internal.marketing.dashboard', [
            'title' => __('Marketing dashboard'),
            'kpi' => [
                'leads_30' => Lead::where('created_at', '>=', $since)->count(),
                'leads_prev' => Lead::whereBetween('created_at', [$since->copy()->subDays(30), $since])->count(),
                'spend' => $spend,
                'cpl' => $paidLeads ? (int) round($spend / $paidLeads) : 0,
                'won' => Lead::where('status', 'won')->count(),
                'ctr' => ($imp = (int) Campaign::sum('impressions')) ? round(Campaign::sum('clicks') * 100 / $imp, 2) : 0,
            ],
            'sources' => Lead::selectRaw("coalesce(utm_source,'direct') src, count(*) c, sum(status = 'won') won")->groupBy('src')->orderByDesc('c')->get(),
            'weekly' => $this->weekly(8),
            'campaigns' => $campaigns,
            'per' => $per,
        ]);
    }

    public function funnel(): View
    {
        $statuses = Lead::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $reached = fn (array $s) => (int) collect($s)->sum(fn ($k) => $statuses[$k] ?? 0);

        return view('internal.marketing.funnel', [
            'title' => __('Funnel & forms'),
            'stages' => [
                ['Enquiries', $reached(array_keys(Lead::PIPELINE))],
                ['Contacted', $reached(['contacted', 'qualified', 'proposal', 'won', 'lost'])],
                ['Qualified', $reached(['qualified', 'proposal', 'won'])],
                ['Proposal', $reached(['proposal', 'won'])],
                ['Won', $reached(['won'])],
            ],
            'pages' => Lead::selectRaw("coalesce(landing_page,'/') page, count(*) c, sum(grade = 'hot') hot")->groupBy('page')->orderByDesc('c')->limit(10)->get(),
            'types' => Lead::selectRaw('type, count(*) c')->groupBy('type')->pluck('c', 'type'),
            'locales' => Lead::selectRaw('locale, count(*) c')->groupBy('locale')->pluck('c', 'locale'),
            'industries' => Lead::selectRaw("coalesce(industry,'other') ind, count(*) c")->groupBy('ind')->orderByDesc('c')->pluck('c', 'ind'),
            'forms' => [
                'Pickup requests' => PickupRequest::count(),
                'Job applications' => JobApplication::count(),
                'Vendor / partner' => VendorApplication::count(),
            ],
            'weekly' => $this->weekly(12),
        ]);
    }

    public function campaigns(): View
    {
        return view('internal.marketing.campaigns', [
            'title' => __('Campaigns'),
            'campaigns' => Campaign::with('owner:id,name')->orderByDesc('starts_on')->get(),
            'per' => $this->campaignLeads(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Campaign::create($this->validated($request) + ['owner_id' => $request->user()->id]);

        return redirect()->route('internal.marketing.campaigns')->with('flash', __('Campaign created.'));
    }

    public function update(Request $request, Campaign $campaign): RedirectResponse
    {
        $campaign->update($this->validated($request, $campaign));

        return back()->with('flash', __('Campaign updated.'));
    }

    private function validated(Request $request, ?Campaign $c = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'channel' => ['required', Rule::in(array_keys(Campaign::CHANNELS))],
            'utm_campaign' => ['required', 'alpha_dash', 'max:60', Rule::unique('campaigns', 'utm_campaign')->ignore($c?->id)],
            'budget' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'spend' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'impressions' => ['nullable', 'integer', 'min:0'],
            'clicks' => ['nullable', 'integer', 'min:0'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'status' => ['required', Rule::in(array_keys(Campaign::STATUSES))],
        ]) + ['spend' => 0, 'impressions' => 0, 'clicks' => 0];
    }

    /** Enquiries per week by form type (counts only). */
    private function weekly(int $weeks): array
    {
        $from = Carbon::now()->startOfWeek()->subWeeks($weeks - 1);
        $rows = Lead::where('created_at', '>=', $from)
            ->selectRaw('yearweek(created_at, 1) wk, type, count(*) c')->groupBy('wk', 'type')->get();
        $out = [];
        for ($i = 0; $i < $weeks; $i++) {
            $d = $from->copy()->addWeeks($i);
            $key = (int) $d->format('oW');
            $out[] = ['label' => $d->format('d M'), 'rfq' => 0, 'quote' => 0, 'contact' => 0, 'callback' => 0, 'key' => $key];
        }
        foreach ($rows as $r) {
            foreach ($out as &$w) {
                if ($w['key'] === (int) $r->wk) {
                    $w[$r->type] = (int) $r->c;
                }
            }
            unset($w);
        }

        return $out;
    }

    public function apiSummary(): JsonResponse
    {
        return response()->json([
            'sources' => Lead::selectRaw("coalesce(utm_source,'direct') source, count(*) leads")->groupBy('source')->get(),
            'campaigns' => Campaign::get(['name', 'channel', 'utm_campaign', 'status', 'budget', 'spend', 'impressions', 'clicks']),
        ]);
    }
}
