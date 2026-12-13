<?php

use App\Http\Controllers\FormsController;
use App\Http\Controllers\Internal\AuthController as TeamAuthController;
use App\Http\Controllers\Internal\DriverController;
use App\Http\Controllers\Internal\MarketingController;
use App\Http\Controllers\Internal\SalesController;
use App\Http\Controllers\PagesController;
use App\Http\Controllers\Portal\AccountController;
use App\Http\Controllers\Portal\AuthController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\ToolsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website: English at "/", other languages at /hi, /pa, /mr, /gu
|--------------------------------------------------------------------------
| Route names are the same in every language; use the lroute() helper in views.
*/
$public = function () {
    Route::get('/', [PagesController::class, 'home'])->name('home');

    Route::get('/services', [PagesController::class, 'services'])->name('services.index');
    Route::get('/services/{service}', [PagesController::class, 'service'])->name('services.show');
    Route::get('/industries', [PagesController::class, 'industries'])->name('industries.index');
    Route::get('/industries/{industry}', [PagesController::class, 'industry'])->name('industries.show');
    Route::get('/network', [PagesController::class, 'network'])->name('network');
    Route::get('/fleet-and-infrastructure', [PagesController::class, 'fleet'])->name('fleet');
    Route::get('/case-studies', [PagesController::class, 'caseStudies'])->name('case-studies.index');
    Route::get('/case-studies/{caseStudy}', [PagesController::class, 'caseStudy'])->name('case-studies.show');
    Route::get('/about', [PagesController::class, 'about'])->name('about');
    Route::get('/certifications', [PagesController::class, 'certifications'])->name('certifications');
    Route::get('/sustainability', [PagesController::class, 'sustainability'])->name('sustainability');
    Route::get('/branches', [PagesController::class, 'branches'])->name('branches.index');
    Route::get('/branches/{branch}', [PagesController::class, 'branch'])->name('branches.show');
    Route::get('/developers', [PagesController::class, 'developers'])->name('developers');
    Route::get('/legal/{page}', [PagesController::class, 'legal'])->name('legal');

    Route::get('/track', [ToolsController::class, 'track'])->name('track');
    Route::get('/quote', [ToolsController::class, 'quote'])->name('quote');

    Route::get('/rfq', [FormsController::class, 'rfq'])->name('rfq');
    Route::get('/pickup', [FormsController::class, 'pickup'])->name('pickup');
    Route::get('/partner-with-us', [FormsController::class, 'partner'])->name('partner');
    Route::get('/careers', [FormsController::class, 'careers'])->name('careers.index');
    Route::get('/careers/{job}', [FormsController::class, 'job'])->name('careers.show');
    Route::get('/contact', [FormsController::class, 'contact'])->name('contact');
    Route::get('/privacy-request', [FormsController::class, 'dataRequest'])->name('data-request');

    Route::middleware('throttle:forms')->group(function () {
        Route::post('/rfq', [FormsController::class, 'storeRfq'])->name('rfq.store');
        Route::post('/quote/request', [FormsController::class, 'storeQuote'])->name('quote.store');
        Route::post('/pickup', [FormsController::class, 'storePickup'])->name('pickup.store');
        Route::post('/partner-with-us', [FormsController::class, 'storePartner'])->name('partner.store');
        Route::post('/careers/apply', [FormsController::class, 'storeApplication'])->name('careers.apply');
        Route::post('/contact', [FormsController::class, 'storeContact'])->name('contact.store');
        Route::post('/privacy-request', [FormsController::class, 'storeDataRequest'])->name('data-request.store');
        Route::post('/track/subscribe', [ToolsController::class, 'subscribe'])->name('track.subscribe');
    });
};

Route::middleware('locale')->group($public);
Route::prefix('{locale}')->where(['locale' => 'hi|pa|mr|gu'])->middleware('locale')->name('l.')->group($public);

/* Short tracking link for SMS / WhatsApp / client emails: /t/BZ1234567890 (?lang=hi for Hindi …) */
Route::get('/t/{awb}', [ToolsController::class, 'shortTrack'])->where('awb', '[A-Za-z0-9-]{4,20}')->name('track.short');

/* JSON helpers used by the calculator / forms (language-neutral) */
Route::middleware('throttle:tools')->group(function () {
    Route::get('/tools/pincode/{pin}', [ToolsController::class, 'pincode'])->name('tools.pincode');
    Route::post('/tools/quote', [ToolsController::class, 'calculate'])->name('tools.quote');
});

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots']);

/*
|--------------------------------------------------------------------------
| Customer portal
|--------------------------------------------------------------------------
*/
Route::prefix('portal')->name('portal.')->group(function () {
    // not behind "guest": an admin who is signed in must still be able to open the customer login
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.attempt');

    Route::middleware(['auth', 'portal'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', [PortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/shipments', [PortalController::class, 'shipments'])->name('shipments');
        Route::get('/shipments/{shipment}', [PortalController::class, 'shipment'])->name('shipments.show');
        Route::get('/shipments/{shipment}/pod', [PortalController::class, 'pod'])->name('shipments.pod');
        Route::get('/shipments/{shipment}/edit', [PortalController::class, 'editShipment'])->name('shipments.edit');
        Route::patch('/shipments/{shipment}', [PortalController::class, 'updateShipment'])->name('shipments.update');
        Route::get('/pickups/{pickup:reference}', [PortalController::class, 'pickup'])->name('pickups.show');
        Route::get('/pickups/{pickup:reference}/edit', [PortalController::class, 'editPickup'])->name('pickups.edit');
        Route::patch('/pickups/{pickup:reference}', [PortalController::class, 'updatePickup'])->name('pickups.update');
        Route::get('/invoices/{invoice}', [PortalController::class, 'invoice'])->name('invoices.show');
        Route::get('/reports/lane', [PortalController::class, 'lane'])->name('reports.lane');
        Route::get('/account', [AccountController::class, 'show'])->name('account');
        Route::patch('/account', [AccountController::class, 'update'])->name('account.update');
        Route::patch('/account/password', [AccountController::class, 'password'])->name('account.password');
        Route::get('/book', [PortalController::class, 'book'])->name('book');
        Route::post('/book', [PortalController::class, 'storeBooking'])->name('book.store');
        Route::get('/pickups', [PortalController::class, 'pickups'])->name('pickups');
        Route::get('/invoices', [PortalController::class, 'invoices'])->name('invoices');
        Route::get('/invoices/{invoice}/pdf', [PortalController::class, 'invoicePdf'])->name('invoices.pdf');
        Route::post('/invoices/{invoice}/pay', [PortalController::class, 'pay'])->name('invoices.pay');
        Route::post('/payments/{payment}/confirm', [PortalController::class, 'confirmPayment'])->name('payments.confirm');
        Route::get('/eway-bills', [PortalController::class, 'ewayBills'])->name('eway');
        Route::get('/reports', [PortalController::class, 'reports'])->name('reports');
        Route::get('/reports/export', [PortalController::class, 'export'])->name('reports.export');
        Route::get('/api-keys', [PortalController::class, 'apiKeys'])->name('api');
        Route::post('/api-keys', [PortalController::class, 'createKey'])->name('api.create');
        Route::delete('/api-keys/{token}', [PortalController::class, 'revokeKey'])->name('api.revoke');
        Route::post('/locale', [PortalController::class, 'locale'])->name('locale');
    });
});

/*
|--------------------------------------------------------------------------
| Internal team portals: never linked from the public site, never in the sitemap
|--------------------------------------------------------------------------
| Sign-in is email + password + a 6-digit code by email. No sign-up route exists.
| Every page and JSON endpoint below goes through the "role" guard (401 signed out, 403 wrong role);
| controllers additionally scope every query to the signed-in user (a rep sees only their own leads,
| a driver only their own trips). The owner (admin) may open every portal.
*/
Route::prefix('portals')->name('internal.')->group(function () {
    Route::get('/login', [TeamAuthController::class, 'show'])->name('login');
    Route::post('/login', [TeamAuthController::class, 'login'])->middleware('throttle:login')->name('login.attempt');
    Route::get('/verify', [TeamAuthController::class, 'verifyForm'])->name('verify');
    Route::post('/verify', [TeamAuthController::class, 'verify'])->middleware('throttle:otp')->name('verify.attempt');
    Route::post('/logout', [TeamAuthController::class, 'logout'])->name('logout');
    Route::post('/locale', function (\Illuminate\Http\Request $request) {
        $request->validate(['locale' => ['required', \Illuminate\Validation\Rule::in(array_keys(config('baaz.locales')))]]);
        $request->session()->put('team_locale', $request->input('locale'));
        if ($request->user()?->hasRole('driver')) {
            $request->user()->forceFill(['locale' => $request->input('locale')])->save();
        }

        return back();
    })->middleware('role:driver')->name('locale');

    Route::middleware('role:sales')->prefix('sales')->name('sales.')->group(function () {
        Route::get('/', [SalesController::class, 'dashboard'])->name('dashboard');
        Route::get('/leads', [SalesController::class, 'leads'])->name('leads');
        Route::get('/leads/{lead:reference}', [SalesController::class, 'lead'])->name('leads.show');
        Route::patch('/leads/{lead:reference}', [SalesController::class, 'update'])->name('leads.update');
        Route::post('/leads/{lead:reference}/activity', [SalesController::class, 'activity'])->name('leads.activity');
        Route::get('/accounts', [SalesController::class, 'accounts'])->name('accounts');
    });

    Route::middleware('role:marketing')->prefix('marketing')->name('marketing.')->group(function () {
        Route::get('/', [MarketingController::class, 'dashboard'])->name('dashboard');
        Route::get('/campaigns', [MarketingController::class, 'campaigns'])->name('campaigns');
        Route::post('/campaigns', [MarketingController::class, 'store'])->name('campaigns.store');
        Route::patch('/campaigns/{campaign}', [MarketingController::class, 'update'])->name('campaigns.update');
        Route::get('/funnel', [MarketingController::class, 'funnel'])->name('funnel');
    });

    Route::middleware('role:driver')->prefix('driver')->name('driver.')->group(function () {
        Route::get('/', [DriverController::class, 'today'])->name('today');
        Route::get('/trips', [DriverController::class, 'trips'])->name('trips');
        Route::patch('/trips/{trip}', [DriverController::class, 'update'])->name('trips.update');
        Route::get('/pay', [DriverController::class, 'pay'])->name('pay');
        Route::get('/pay/{payslip}', [DriverController::class, 'payslip'])->name('payslip');
        Route::get('/profile', [DriverController::class, 'profile'])->name('profile');
    });

    // JSON endpoints (same guard; 401 JSON when signed out, 403 for another role)
    Route::prefix('api')->name('api.')->group(function () {
        Route::get('/sales/leads', [SalesController::class, 'apiLeads'])->middleware('role:sales')->name('sales.leads');
        Route::get('/marketing/summary', [MarketingController::class, 'apiSummary'])->middleware('role:marketing')->name('marketing.summary');
        Route::get('/driver/trips', [DriverController::class, 'apiTrips'])->middleware('role:driver')->name('driver.trips');
    });
});
