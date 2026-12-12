<?php

namespace App\Services;

use App\Models\Consent;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * DPDP Act 2023: every form that collects personal data records an itemised,
 * purpose-specific consent tied to the privacy-notice version the person saw.
 * Raw IP addresses are not stored, only a keyed hash (for abuse investigation).
 */
class ConsentRecorder
{
    public const PURPOSES = [
        'lead_contact' => 'Contact me about this enquiry (calls, email, WhatsApp)',
        'whatsapp_updates' => 'Send shipment updates on WhatsApp / SMS',
        'marketing' => 'Send me occasional offers and industry updates',
        'careers' => 'Process my job application',
        'vendor_onboarding' => 'Verify my documents for vendor onboarding',
        'pickup' => 'Contact me to arrange this pickup',
    ];

    public function record(Request $request, string $purpose, ?string $email, ?string $phone): Consent
    {
        return Consent::create([
            'uuid' => (string) Str::uuid(),
            'purpose' => $purpose,
            'notice_version' => config('baaz.privacy_notice_version'),
            'subject_email' => $email ? Str::lower($email) : null,
            'subject_phone' => $phone,
            'granted' => true,
            'channel' => 'web',
            'locale' => app()->getLocale(),
            'ip_hash' => hash_hmac('sha256', (string) $request->ip(), (string) config('app.key')),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            'granted_at' => now(),
        ]);
    }
}
