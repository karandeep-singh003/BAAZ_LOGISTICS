<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Models\DriverPayslip;
use App\Models\DriverTrip;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Driver portal (phone-first). A driver only ever sees their own trips, pay and documents:
 * every lookup goes through $request->user()->trips() / payslips(), so another driver's record is a 404.
 * The owner can open it to check what drivers see (a driver is picked with ?driver=<employee code>).
 */
class DriverController extends Controller
{
    private function driver(Request $request): User
    {
        $u = $request->user();
        if ($u->isAdmin()) {
            $q = User::where('role', 'driver');

            return ($code = $request->query('driver')) ? $q->where('employee_code', $code)->firstOrFail() : $q->orderBy('id')->firstOrFail();
        }

        return $u;
    }

    public function today(Request $request): View
    {
        $d = $this->driver($request)->load('driverProfile.homeBranch:id,name,phone', 'driverProfile.vehicleType:id,name');
        $now = Carbon::now();
        $today = $d->trips()->whereDate('scheduled_at', $now->toDateString())->orderBy('scheduled_at')->get();
        $month = $d->trips()->where('status', 'completed')->where('completed_at', '>=', $now->copy()->startOfMonth());
        $slip = $d->payslips()->where('month', $now->copy()->startOfMonth()->toDateString())->first();

        $alerts = [];
        $p = $d->driverProfile;
        if ($p && $p->licence_valid_until->lte($now->copy()->addDays(60))) {
            $alerts[] = __('Your driving licence expires on :date. Renew it and upload the new copy at the hub.', ['date' => $p->licence_valid_until->format('d M Y')]);
        }
        if ($p && $p->medical_valid_until && $p->medical_valid_until->lte($now->copy()->addDays(45))) {
            $alerts[] = __('Medical fitness certificate due on :date.', ['date' => $p->medical_valid_until->format('d M Y')]);
        }

        return view('internal.driver.today', [
            'title' => __('Today'),
            'd' => $d,
            'today' => $today,
            'next' => $d->trips()->where('status', 'planned')->where('scheduled_at', '>', $now->copy()->endOfDay())->orderBy('scheduled_at')->first(),
            'monthTrips' => (clone $month)->count(),
            'monthKm' => (int) (clone $month)->sum('distance_km'),
            'slip' => $slip,
            'alerts' => $alerts,
            'week' => $d->trips()->where('status', 'completed')->where('completed_at', '>=', $now->copy()->subDays(6)->startOfDay())
                ->selectRaw('date(completed_at) d, sum(distance_km) km')->groupBy('d')->pluck('km', 'd'),
        ]);
    }

    public function trips(Request $request): View
    {
        $d = $this->driver($request);
        $q = $d->trips()->with('shipment:id,awb');
        if ($s = $request->query('status')) {
            $q->where('status', $s);
        }

        return view('internal.driver.trips', ['title' => __('My trips'), 'd' => $d, 'trips' => $q->orderByDesc('scheduled_at')->paginate(15)->withQueryString()]);
    }

    public function update(Request $request, string $trip): RedirectResponse
    {
        abort_if($request->user()->isAdmin(), 403, 'Only the driver updates a trip.');
        /** @var DriverTrip $t */
        $t = $request->user()->trips()->where('trip_code', $trip)->firstOrFail(); // someone else's trip: 404
        $data = $request->validate([
            'action' => ['required', Rule::in(['start', 'complete', 'note'])],
            'pod_received_by' => ['required_if:action,complete', 'nullable', 'string', 'max:80'],
            'driver_note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($data['action'] === 'start') {
            abort_unless($t->status === 'planned', 422, 'This trip cannot be started.');
            $t->forceFill(['status' => 'in_progress', 'started_at' => now()]);
        } elseif ($data['action'] === 'complete') {
            abort_unless($t->status === 'in_progress', 422, 'Start the trip first.');
            $t->forceFill(['status' => 'completed', 'completed_at' => now(), 'pod_received_by' => $data['pod_received_by']]);
        } else {
            $t->forceFill(['driver_note' => $data['driver_note']]);
        }
        $t->save();

        return back()->with('flash', ['start' => __('Trip started. Drive safe!'), 'complete' => __('Trip completed. POD saved.'), 'note' => __('Note saved.')][$data['action']]);
    }

    public function pay(Request $request): View
    {
        $d = $this->driver($request)->load('driverProfile');
        $slips = $d->payslips()->orderByDesc('month')->get();

        return view('internal.driver.pay', ['title' => __('My pay'), 'd' => $d, 'slips' => $slips,
            'ytd' => $slips->where('status', 'paid')->filter(fn ($s) => $s->month->year === now()->year)->sum('net')]);
    }

    public function payslip(Request $request, DriverPayslip $payslip): View
    {
        $d = $this->driver($request)->load('driverProfile');
        abort_unless($payslip->driver_id === $d->id, 404);

        return view('internal.driver.payslip', ['title' => __('Payslip'), 'd' => $d, 's' => $payslip,
            'trips' => $d->trips()->where('status', 'completed')->whereBetween('completed_at', [$payslip->month, $payslip->month->copy()->endOfMonth()])->orderBy('completed_at')->get()]);
    }

    public function profile(Request $request): View
    {
        $d = $this->driver($request)->load('driverProfile.homeBranch', 'driverProfile.vehicleType');

        return view('internal.driver.profile', ['title' => __('My documents'), 'd' => $d,
            'lifetime' => ['trips' => $d->trips()->where('status', 'completed')->count(), 'km' => (int) $d->trips()->where('status', 'completed')->sum('distance_km')]]);
    }

    public function apiTrips(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->driver($request)->trips()->latest('scheduled_at')->limit(50)
            ->get(['trip_code', 'from_city', 'to_city', 'distance_km', 'vehicle_number', 'status', 'scheduled_at', 'completed_at'])]);
    }
}
