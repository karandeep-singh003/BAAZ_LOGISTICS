<?php

/*
|--------------------------------------------------------------------------
| BAAZ Logistics: business configuration
|--------------------------------------------------------------------------
| Company facts, languages, the PTL/express rate card and integration switches.
| Marketing copy lives in the database (admin panel → Content); these values are
| things a developer or finance owner changes, not the marketing team.
*/

return [

    'company' => [
        'name' => 'BAAZ Logistics',
        'legal_name' => 'BAAZ Logistics Private Limited',
        'tagline' => 'Built for the long road.',
        'cin' => 'U63030HR2009PTC000000', // demo values: replace with the real registration,
        'gstin' => '06ABCDE1234F1Z5',
        'founded' => 2009,
        'hq_city' => 'Gurugram',
        'address' => 'BAAZ House, Plot 42, Sector 37, Pace City II, Gurugram, Haryana 122001',
        'phone' => env('CALL_TRACKING_NUMBER', '1800 210 2229'),
        'phone_hours' => 'Mon–Sat, 8 AM – 9 PM',
        'email' => 'hello@baazlogistics.in',
        'sales_email' => 'sales@baazlogistics.in',
        'careers_email' => 'careers@baazlogistics.in',
        'whatsapp' => env('WHATSAPP_BUSINESS_NUMBER', '+91 98100 00000'),
        'grievance_officer' => [
            'name' => 'Ritu Malhotra',
            'title' => 'Grievance Officer & Data Protection Contact',
            'email' => 'privacy@baazlogistics.in',
            'phone' => '+91 124 400 0199',
            'response_days' => 30,
        ],
        'social' => [
            'linkedin' => '#',
            'youtube' => '#',
            'instagram' => '#',
        ],
    ],

    /* UI languages. Long-form marketing copy is written in English + Hindi; the other
       languages translate the interface, forms and the driver careers pages, and fall
       back to English for the rest until the copy is translated in the admin panel. */
    'locales' => [
        'en' => ['name' => 'English', 'native' => 'English', 'script' => 'latin'],
        'hi' => ['name' => 'Hindi', 'native' => 'हिन्दी', 'script' => 'devanagari'],
        'pa' => ['name' => 'Punjabi', 'native' => 'ਪੰਜਾਬੀ', 'script' => 'gurmukhi'],
        'mr' => ['name' => 'Marathi', 'native' => 'मराठी', 'script' => 'devanagari'],
        'gu' => ['name' => 'Gujarati', 'native' => 'ગુજરાતી', 'script' => 'gujarati'],
    ],

    /* Version of the privacy notice; every consent record stores the version the person saw. */
    'privacy_notice_version' => '2026.1',

    /* Rate card used by the instant quote (₹). Mirrors a typical Indian surface/air PTL card. */
    'rates' => [
        'gst_percent' => 18,
        'fuel_surcharge_percent' => 12.5,
        'docket_charge' => 150,
        'oda_charge' => 850,              // out-of-delivery-area pincodes
        'fov_percent' => 0.10,            // freight-on-value (carrier risk), on declared value
        'fov_minimum' => 100,
        'cold_chain_multiplier' => 1.85,
        'volumetric_divisor' => ['ptl' => 4500, 'express' => 5000, 'cold-chain' => 4500], // cm³ per kg
        'minimum_weight' => ['ptl' => 20, 'express' => 1, 'cold-chain' => 10],
        'zones' => [
            // zone => [label, ptl ₹/kg, express ₹/kg, transit days ptl, transit days express]
            'A' => ['Within city', 9.5, 38, '1', '1'],
            'B' => ['Within region', 12.0, 52, '2–3', '1–2'],
            'C' => ['Metro to metro', 14.5, 64, '3–4', '1–2'],
            'D' => ['Rest of India', 17.0, 78, '4–6', '2–3'],
            'E' => ['North-East, J&K, islands', 23.5, 96, '6–9', '3–4'],
        ],
        'ftl' => [
            'road_factor' => 1.22,        // straight-line → road km
            'km_per_day' => 380,
            'toll_per_km' => 3.4,
            'loading_hours' => 6,
        ],
    ],

    'integrations' => [
        'payment_driver' => env('PAYMENT_DRIVER', 'demo'),
        'razorpay' => [
            'key_id' => env('RAZORPAY_KEY_ID'),
            'key_secret' => env('RAZORPAY_KEY_SECRET'),
            'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
        ],
        'notify_driver' => env('NOTIFY_DRIVER', 'log'),
        'whatsapp' => [
            'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
            'token' => env('WHATSAPP_ACCESS_TOKEN'),
        ],
        'sms' => [
            'provider' => env('SMS_PROVIDER', 'msg91'),
            'auth_key' => env('SMS_AUTH_KEY'),
            'sender_id' => env('SMS_SENDER_ID', 'BAAZLG'),
            'dlt_entity_id' => env('SMS_DLT_ENTITY_ID'),
        ],
        'crm_driver' => env('CRM_DRIVER', 'none'),
        'erp_driver' => env('ERP_DRIVER', 'none'),
        'tms_driver' => env('TMS_DRIVER', 'none'),
    ],

    'analytics' => [
        'ga4' => env('GA4_MEASUREMENT_ID'),
        'gtm' => env('GTM_CONTAINER_ID'),
    ],
];
