<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Sales portal. A sales rep sees only the leads they own and the accounts they manage;
 * the Head of Sales and the owner see the whole team. Marketing, drivers and operations never reach here (role guard).
 */
class SalesController extends Controller
{
    private function seesTeam(User $u): bool
    {
        return $u->isAdmin() || str_starts_with((string) $u->designation, 'Head');
    }

    /** Every lead query starts here: the scoping rule lives in one place. */
    private function scope(Request $request): Builder
    {
        $u = $request->user();
        $q = Lead::query();
        if (! $this->seesTeam($u) || $request->query('view') === 'mine') {
            $q->where('owner_id', $u->id);
        }

        return $q;
    }

    private function visible(Request $request, Lead $lead): void
    {
        abort_unless($this->seesTeam($request->user()) || $lead->owner_id === $request->user()->id, 404);
    }

    public function dashboard(Request $request): View
    {
        $u = $request->user();
        $base = fn () => $this->scope($request);
        $byStatus = $base()->selectRaw('status, count(*) c, coalesce(sum(deal_value),0) v')->groupBy('status')->get()->keyBy('status');
        $open = $base()->whereNotIn('status', ['won', 'lost']);
        $now = Carbon::now();

        $won = (int) ($byStatus['won']->c ?? 0);
        $lost = (int) ($byStatus['lost']->c ?? 0);

        $team = $this->seesTeam($u)
            ? User::where('role', 'sales')->withCount([
                'ownedLeads as total',
                'ownedLeads as won' => fn ($q) => $q->where('status', 'won'),
                'ownedLeads as open' => fn ($q) => $q->whereNotIn('status', ['won', 'lost']),
                'ownedLeads as hot' => fn ($q) => $q->where('grade', 'hot')->whereNotIn('status', ['won', 'lost']),
            ])->withSum(['ownedLeads as pipeline' => fn ($q) => $q->whereNotIn('status', ['won', 'lost'])], 'deal_value')->orderByDesc('won')->get()
            : collect();

        return view('internal.sales.dashboard', [
            'title' => __('Sales dashboard'),
            'byStatus' => $byStatus,
            'kpi' => [
                'open' => (clone $open)->count(),
                'pipeline' => (int) (clone $open)->sum('deal_value'),
                'won_value' => (int) ($byStatus['won']->v ?? 0),
                'win_rate' => ($won + $lost) ? round($won * 100 / ($won + $lost)) : 0,
                'new_week' => $base()->where('created_at', '>=', $now->copy()->subDays(7))->count(),
            ],
            'followUps' => (clone $open)->whereNotNull('next_follow_up_at')->where('next_follow_up_at', '<=', $now->copy()->endOfDay())->with('owner:id,name')->orderBy('next_follow_up_at')->limit(8)->get(),
            'hot' => (clone $open)->where('grade', 'hot')->with('owner:id,name')->orderByDesc('score')->limit(6)->get(),
            'recent' => LeadActivity::with(['lead:id,reference,company,name', 'user:id,name'])
                ->whereIn('lead_id', $base()->select('id'))->latest('happened_at')->limit(8)->get(),
            'team' => $team,
            'seesTeam' => $this->seesTeam($u),
        ]);
    }

    public function leads(Request $request): View
    {
        $q = $this->scope($request)->with('owner:id,name');
        if ($s = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('reference', 'like', "%$s%")->orWhere('company', 'like', "%$s%")->orWhere('name', 'like', "%$s%"));
        }
        foreach (['status', 'grade', 'type'] as $f) {
            if ($v = $request->query($f)) {
                $q->where($f, $v);
            }
        }
        if ($request->query('due') === 'today') {
            $q->whereNotIn('status', ['won', 'lost'])->where('next_follow_up_at', '<=', now()->endOfDay());
        }

        return view('internal.sales.leads', [
            'title' => __('Leads'),
            'leads' => $q->orderByRaw("field(status,'new','contacted','qualified','proposal','won','lost')")->orderByDesc('score')->paginate(15)->withQueryString(),
            'seesTeam' => $this->seesTeam($request->user()),
        ]);
    }

    public function lead(Request $request, Lead $lead): View
    {
        $this->visible($request, $lead);
        $lead->load(['owner:id,name,phone', 'activities.user:id,name']);

        return view('internal.sales.lead', ['title' => $lead->reference, 'lead' => $lead,
            'reps' => $this->seesTeam($request->user()) ? User::where('role', 'sales')->orderBy('name')->get(['id', 'name']) : collect()]);
    }

    public function update(Request $request, Lead $lead): RedirectResponse
    {
        $this->visible($request, $lead);
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Lead::PIPELINE))],
            'next_follow_up_at' => ['nullable', 'date'],
            'deal_value' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'owner_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'sales')],
        ]);
        if (! $this->seesTeam($request->user())) {
            unset($data['owner_id']); // only the head of sales re-assigns
        }
        $before = $lead->status;
        $lead->status = $data['status'];
        $lead->next_follow_up_at = in_array($data['status'], ['won', 'lost'], true) ? null : ($data['next_follow_up_at'] ?? null);
        $lead->deal_value = $data['deal_value'] ?? $lead->deal_value;
        if (! empty($data['owner_id'])) {
            $lead->owner_id = (int) $data['owner_id'];
            $lead->assigned_to = User::find($data['owner_id'])->name;
        }
        $lead->save();
        if ($before !== $lead->status) {
            LeadActivity::create(['lead_id' => $lead->id, 'user_id' => $request->user()->id, 'type' => 'status',
                'note' => 'Status: '.Lead::PIPELINE[$before].' → '.Lead::PIPELINE[$lead->status], 'happened_at' => now()]);
        }

        return back()->with('flash', __('Lead updated.'));
    }

    public function activity(Request $request, Lead $lead): RedirectResponse
    {
        $this->visible($request, $lead);
        $data = $request->validate(['type' => ['required', Rule::in(['call', 'email', 'meeting', 'whatsapp', 'note'])], 'note' => ['required', 'string', 'max:1000']]);
        LeadActivity::create($data + ['lead_id' => $lead->id, 'user_id' => $request->user()->id, 'happened_at' => now()]);

        return back()->with('flash', __('Activity logged.'));
    }

    public function accounts(Request $request): View
    {
        $u = $request->user();
        $q = Customer::query()->with('industry:id,title');
        if (! $this->seesTeam($u)) {
            $q->where('account_manager', $u->name);
        }
        $accounts = $q->orderBy('company_name')->get();
        $since = now()->subDays(90);
        $stats = Shipment::whereIn('customer_id', $accounts->pluck('id'))->where('booked_at', '>=', $since)
            ->selectRaw('customer_id, count(*) shipments, sum(freight_amount) revenue, sum(status = "delivered") delivered')
            ->groupBy('customer_id')->get()->keyBy('customer_id');

        return view('internal.sales.accounts', ['title' => __('My accounts'), 'accounts' => $accounts, 'stats' => $stats, 'seesTeam' => $this->seesTeam($u)]);
    }

    public function apiLeads(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->scope($request)->latest()->limit(100)->get(['reference', 'type', 'company', 'status', 'grade', 'score', 'deal_value', 'next_follow_up_at', 'owner_id', 'created_at']),
        ]);
    }
}
