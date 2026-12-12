<?php

use App\Http\Controllers\FormsController;
use App\Http\Controllers\PagesController;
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
    Route::get('/photo-credits', [PagesController::class, 'credits'])->name('credits');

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
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'show'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.attempt');
    });

    Route::middleware(['auth', 'portal'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', [PortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/shipments', [PortalController::class, 'shipments'])->name('shipments');
        Route::get('/shipments/{shipment}', [PortalController::class, 'shipment'])->name('shipments.show');
        Route::get('/shipments/{shipment}/pod', [PortalController::class, 'pod'])->name('shipments.pod');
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
