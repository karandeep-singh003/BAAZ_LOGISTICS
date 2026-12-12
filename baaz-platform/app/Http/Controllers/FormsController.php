<?php

namespace App\Http\Controllers;

use App\Http\Middleware\CaptureAttribution;
use App\Models\DataRequest;
use App\Models\Industry;
use App\Models\JobApplication;
use App\Models\JobOpening;
use App\Models\Lead;
use App\Models\PickupRequest;
use App\Models\Service;
use App\Models\VehicleType;
use App\Models\VendorApplication;
use App\Services\ConsentRecorder;
use App\Services\Integrations\Connectors;
use App\Services\LeadScorer;
use App\Services\Notifier;
use App\Support\Reference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Every public form: RFQ, quote request, pickup, vendor onboarding, careers, contact, DPDP requests.
 * Each one: validates, blocks bots (honeypot + rate limit), records purpose-specific consent,
 * stores the record with first-touch attribution, notifies (placeholder channel) and syncs to CRM.
 */
class FormsController extends Controller
{
    private const PHONE = ['required', 'string', 'regex:/^(\+91[\s-]?)?[6-9]\d{4}[\s-]?\d{5}$/'];

    private const PHONE_MESSAGE = ['phone.regex' => 'Please enter a valid 10-digit Indian mobile number.'];

    public function __construct(
        private ConsentRecorder $consents,
        private Notifier $notifier,
        private Connectors $connectors,
    ) {}

    // ------------------------------------------------------------------ pages

    public function rfq(): View
    {
        return view('forms.rfq', [
            'services' => Service::where('is_active', true)->orderBy('sort')->get(),
            'industries' => Industry::where('is_active', true)->orderBy('sort')->get(),
        ]);
    }

    public function pickup(): View
    {
        return view('forms.pickup');
    }

    public function partner(): View
    {
        return view('forms.partner', ['vehicles' => VehicleType::where('is_active', true)->orderBy('sort')->get()]);
    }

    public function careers(): View
    {
        $jobs = JobOpening::where('is_active', true)->orderByRaw("FIELD(category, 'driver', 'warehouse', 'operations', 'corporate')")->latest('posted_on')->get();

        return view('forms.careers.index', ['jobs' => $jobs, 'byCategory' => $jobs->groupBy('category')]);
    }

    public function job(JobOpening $job): View
    {
        abort_unless($job->is_active, 404);

        return view('forms.careers.show', ['job' => $job]);
    }

    public function contact(): View
    {
        return view('forms.contact');
    }

    public function dataRequest(): View
    {
        return view('forms.data-request');
    }

    // ------------------------------------------------------------------ submissions

    public function storeRfq(Request $request, LeadScorer $scorer): RedirectResponse
    {
        $this->rejectBots($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'company' => ['required', 'string', 'max:160'],
            'designation' => ['nullable', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:160'],
            'phone' => self::PHONE,
            'industry' => ['required', 'string', 'max:60'],
            'service_code' => ['required', Rule::in(Service::pluck('code')->all())],
            'lanes' => ['required', 'array', 'min:1', 'max:6'],
            'lanes.*.from' => ['nullable', 'string', 'max:80'],
            'lanes.*.to' => ['nullable', 'string', 'max:80'],
            'weight_per_shipment' => ['nullable', 'numeric', 'min:1', 'max:100000'],
            'monthly_volume' => ['required', Rule::in(['<5', '5-20', '20-100', '100-500', '500+'])],
            'frequency' => ['required', Rule::in(['one-time', 'monthly', 'weekly', 'daily'])],
            'timeline' => ['required', Rule::in(['immediate', '1-month', '3-months', 'exploring'])],
            'needs_temperature_control' => ['nullable', 'boolean'],
            'needs_insurance' => ['nullable', 'boolean'],
            'message' => ['nullable', 'string', 'max:2000'],
            'consent' => ['accepted'],
            'marketing' => ['nullable', 'boolean'],
        ], self::PHONE_MESSAGE);

        $lanes = collect($data['lanes'])->filter(fn ($l) => ! empty($l['from']) && ! empty($l['to']))
            ->map(fn ($l) => trim($l['from']).' → '.trim($l['to']))->values()->all();
        abort_if(empty($lanes), 422, 'Please add at least one route.');

        $data['lanes'] = $lanes;
        $lead = $this->createLead($request, 'rfq', $scorer, Arr::except($data, ['consent', 'marketing']) + [
            'origin' => explode(' → ', $lanes[0])[0],
            'destination' => explode(' → ', $lanes[0])[1] ?? null,
            'load_type' => $data['service_code'] === 'ftl' ? 'ftl' : 'ptl',
        ]);

        return redirect(lroute('rfq'))->with('submitted', [
            'reference' => $lead->reference, 'grade' => $lead->grade, 'event' => 'rfq_submitted',
            'message' => __('Thank you! Your RFQ :ref is with our sales team. A specialist will call you within 2 working hours.', ['ref' => $lead->reference]),
        ]);
    }

    public function storeQuote(Request $request, LeadScorer $scorer): RedirectResponse
    {
        $this->rejectBots($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:160'],
            'email' => ['nullable', 'email:rfc', 'max:160'],
            'phone' => self::PHONE,
            'quote_payload' => ['required', 'json', 'max:6000'],
            'consent' => ['accepted'],
        ], self::PHONE_MESSAGE);

        $payload = json_decode($data['quote_payload'], true) ?: [];
        $in = $payload['input'] ?? [];
        $lead = $this->createLead($request, 'quote', $scorer, [
            'name' => $data['name'], 'company' => $data['company'] ?? null, 'email' => $data['email'] ?? null, 'phone' => $data['phone'],
            'service_code' => in_array($in['service'] ?? '', ['ptl', 'express', 'ftl', 'cold-chain'], true) ? $in['service'] : 'ptl',
            'origin' => preg_replace('/\D/', '', (string) ($in['origin'] ?? '')) ?: null,
            'destination' => preg_replace('/\D/', '', (string) ($in['destination'] ?? '')) ?: null,
            'weight_per_shipment' => is_numeric($in['weight'] ?? null) ? $in['weight'] : null,
            'details' => ['quote' => Arr::only($payload['result'] ?? [], ['total', 'lines', 'zone', 'transit_days', 'distance_km'])],
            'timeline' => 'immediate', 'frequency' => 'one-time',
        ]);

        return redirect(lroute('quote'))->with('submitted', [
            'reference' => $lead->reference, 'event' => 'generate_lead',
            'message' => __('Booked! Our team will call you shortly to confirm the pickup for quote :ref.', ['ref' => $lead->reference]),
        ]);
    }

    public function storePickup(Request $request): RedirectResponse
    {
        $this->rejectBots($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:160'],
            'phone' => self::PHONE,
            'email' => ['nullable', 'email:rfc', 'max:160'],
            'pickup_address' => ['required', 'string', 'max:300'],
            'pickup_pincode' => ['required', 'digits:6'],
            'destination_pincode' => ['nullable', 'digits:6'],
            'pickup_date' => ['required', 'date', 'after_or_equal:today', 'before:+30 days'],
            'slot' => ['required', Rule::in(['09-12', '12-15', '15-18'])],
            'service_code' => ['required', Rule::in(['ptl', 'express', 'ftl', 'cold-chain'])],
            'pieces' => ['required', 'integer', 'min:1', 'max:5000'],
            'weight' => ['nullable', 'numeric', 'min:0.1', 'max:40000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'whatsapp_opt_in' => ['nullable', 'boolean'],
            'consent' => ['accepted'],
        ], self::PHONE_MESSAGE);

        $consent = $this->consents->record($request, 'pickup', $data['email'] ?? null, $data['phone']);
        $pickup = PickupRequest::create(Arr::except($data, ['consent']) + [
            'reference' => Reference::next('PU', 'pickup_requests'),
            'whatsapp_opt_in' => $request->boolean('whatsapp_opt_in'),
            'consent_id' => $consent->id,
            'utm' => CaptureAttribution::forLead($request),
        ]);
        if ($pickup->whatsapp_opt_in) {
            $this->consents->record($request, 'whatsapp_updates', $data['email'] ?? null, $data['phone']);
            $this->notifier->whatsapp($pickup->phone, 'pickup_confirmed', ['reference' => $pickup->reference, 'date' => $pickup->pickup_date->format('d M'), 'slot' => $pickup->slot], $pickup);
        }

        return redirect(lroute('pickup'))->with('submitted', [
            'reference' => $pickup->reference, 'event' => 'pickup_booked',
            'message' => __('Pickup :ref requested for :date (:slot). Our executive will call before arriving.', ['ref' => $pickup->reference, 'date' => $pickup->pickup_date->format('d M Y'), 'slot' => str_replace('-', ':00–', $pickup->slot).':00']),
        ]);
    }

    public function storePartner(Request $request): RedirectResponse
    {
        $this->rejectBots($request);
        $data = $request->validate([
            'applicant_type' => ['required', Rule::in(['fleet_owner', 'transporter', 'owner_driver', 'broker'])],
            'name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:160'],
            'phone' => self::PHONE,
            'email' => ['nullable', 'email:rfc', 'max:160'],
            'city' => ['required', 'string', 'max:80'],
            'state' => ['required', 'string', 'max:60'],
            'pan' => ['nullable', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/i'],
            'gstin' => ['nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/i'],
            'vehicle_count' => ['required', 'integer', 'min:1', 'max:5000'],
            'vehicle_types' => ['required', 'array', 'min:1'],
            'vehicle_types.*' => ['string', 'exists:vehicle_types,code'],
            'preferred_routes' => ['nullable', 'string', 'max:300'],
            'has_gps' => ['nullable', 'boolean'],
            'documents' => ['nullable', 'array', 'max:5'],
            'documents.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'consent' => ['accepted'],
        ], self::PHONE_MESSAGE + ['pan.regex' => 'PAN format: ABCDE1234F', 'gstin.regex' => 'Please check the GSTIN (15 characters).']);

        $consent = $this->consents->record($request, 'vendor_onboarding', $data['email'] ?? null, $data['phone']);
        $paths = [];
        foreach ($request->file('documents', []) as $file) {
            $paths[] = $file->store('vendor-documents', 'local'); // private disk: never web-accessible
        }
        $vendor = VendorApplication::create(Arr::except($data, ['consent', 'documents', 'preferred_routes', 'pan', 'gstin']) + [
            'reference' => Reference::next('VN', 'vendor_applications'),
            'pan' => isset($data['pan']) ? strtoupper($data['pan']) : null,
            'gstin' => isset($data['gstin']) ? strtoupper($data['gstin']) : null,
            'preferred_routes' => array_values(array_filter(array_map('trim', explode(',', (string) ($data['preferred_routes'] ?? ''))))),
            'has_gps' => $request->boolean('has_gps'),
            'documents' => $paths,
            'locale' => app()->getLocale(),
            'consent_id' => $consent->id,
        ]);

        return redirect(lroute('partner'))->with('submitted', [
            'reference' => $vendor->reference, 'event' => 'vendor_application',
            'message' => __('Application :ref received. Our fleet team will verify your documents and call you within 2 working days.', ['ref' => $vendor->reference]),
        ]);
    }

    public function storeApplication(Request $request): RedirectResponse
    {
        $this->rejectBots($request);
        $data = $request->validate([
            'job_opening_id' => ['nullable', 'exists:job_openings,id'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => self::PHONE,
            'city' => ['required', 'string', 'max:80'],
            'license_type' => ['nullable', Rule::in(['LMV', 'HMV', 'HGMV', 'HPMV', 'HTV'])],
            'experience_years' => ['required', 'integer', 'min:0', 'max:45'],
            'preferred_routes' => ['nullable', 'string', 'max:200'],
            'resume' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:5120'],
            'message' => ['nullable', 'string', 'max:1000'],
            'whatsapp_opt_in' => ['nullable', 'boolean'],
            'consent' => ['accepted'],
        ], self::PHONE_MESSAGE);

        $consent = $this->consents->record($request, 'careers', null, $data['phone']);
        $application = JobApplication::create(Arr::except($data, ['consent', 'resume']) + [
            'reference' => Reference::next('JB', 'job_applications'),
            'resume' => $request->file('resume')?->store('resumes', 'local'),
            'language' => app()->getLocale(),
            'whatsapp_opt_in' => $request->boolean('whatsapp_opt_in'),
            'consent_id' => $consent->id,
        ]);
        if ($application->whatsapp_opt_in) {
            $this->notifier->whatsapp($application->phone, 'application_received', ['name' => $application->name, 'reference' => $application->reference], $application);
        }

        $back = $application->job_opening_id ? lroute('careers.show', $application->jobOpening->slug) : lroute('careers.index');

        return redirect($back)->with('submitted', [
            'reference' => $application->reference, 'event' => 'job_application',
            'message' => __('Application :ref received. Our HR team will call you within 3 working days.', ['ref' => $application->reference]),
        ]);
    }

    public function storeContact(Request $request, LeadScorer $scorer): RedirectResponse
    {
        $this->rejectBots($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:160'],
            'email' => ['required', 'email:rfc', 'max:160'],
            'phone' => self::PHONE,
            'topic' => ['required', Rule::in(['sales', 'support', 'billing', 'partnership', 'media', 'other'])],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'callback' => ['nullable', 'boolean'],
            'consent' => ['accepted'],
        ], self::PHONE_MESSAGE);

        $lead = $this->createLead($request, $request->boolean('callback') ? 'callback' : 'contact', $scorer, Arr::only($data, ['name', 'company', 'email', 'phone', 'message']) + ['details' => ['topic' => $data['topic']]]);

        return redirect(lroute('contact'))->with('submitted', [
            'reference' => $lead->reference, 'event' => 'contact_submitted',
            'message' => __('Thanks, :name. We have your message (:ref) and will reply within one working day.', ['name' => $data['name'], 'ref' => $lead->reference]),
        ]);
    }

    public function storeDataRequest(Request $request): RedirectResponse
    {
        $this->rejectBots($request);
        $data = $request->validate([
            'request_type' => ['required', Rule::in(['access', 'correction', 'erasure', 'withdraw', 'grievance', 'nominate'])],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:160'],
            'phone' => ['nullable', 'string', 'max:20'],
            'details' => ['required', 'string', 'min:10', 'max:3000'],
            'declaration' => ['accepted'],
        ]);

        $dr = DataRequest::create(Arr::except($data, ['declaration']) + [
            'reference' => Reference::next('DP', 'data_requests'),
            'due_at' => now()->addDays(config('baaz.company.grievance_officer.response_days')),
        ]);

        return redirect(lroute('data-request'))->with('submitted', [
            'reference' => $dr->reference, 'event' => 'privacy_request',
            'message' => __('Request :ref received. We will verify your identity and respond by :date.', ['ref' => $dr->reference, 'date' => $dr->due_at->format('d M Y')]),
        ]);
    }

    // ------------------------------------------------------------------ helpers

    private function createLead(Request $request, string $type, LeadScorer $scorer, array $data): Lead
    {
        $consent = $this->consents->record($request, 'lead_contact', $data['email'] ?? null, $data['phone']);
        if ($request->boolean('marketing')) {
            $this->consents->record($request, 'marketing', $data['email'] ?? null, $data['phone']);
        }
        $score = $scorer->score($data);
        $prefix = ['rfq' => 'RFQ', 'quote' => 'QTE', 'contact' => 'CON', 'callback' => 'CBK'][$type];

        $lead = Lead::create(array_merge($data, CaptureAttribution::forLead($request), [
            'reference' => Reference::next($prefix, 'leads'),
            'type' => $type,
            'score' => $score['score'],
            'grade' => $score['grade'],
            'details' => array_merge($data['details'] ?? [], ['score_reasons' => $score['reasons']]),
            'locale' => app()->getLocale(),
            'consent_id' => $consent->id,
        ]));

        $this->notifier->whatsapp($lead->phone, 'lead_received', ['name' => $lead->name, 'reference' => $lead->reference], $lead);
        $this->connectors->pushLead($lead);

        return $lead;
    }

    /** Honeypot: humans never fill the hidden "website" field; a form posted in under 2 s is a bot. */
    private function rejectBots(Request $request): void
    {
        $started = (int) $request->input('_t', 0);
        if (filled($request->input('website')) || ($started && (time() - $started) < 2)) {
            abort(422, 'Please try again.');
        }
    }
}
