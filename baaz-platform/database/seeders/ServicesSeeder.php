<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

/** Demo marketing copy (English + Hindi; titles/taglines also in Punjabi, Marathi, Gujarati). */
class ServicesSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->services() as $i => $s) {
            Service::updateOrCreate(['slug' => $s['slug']], $s + ['sort' => $i + 1, 'is_active' => true]);
        }
    }

    private function services(): array
    {
        return [
            [
                'slug' => 'full-truck-load', 'code' => 'ftl', 'icon' => 'truck-front', 'image' => 'fleet-front',
                'title' => ['en' => 'Full Truck Load (FTL)', 'hi' => 'फुल ट्रक लोड (FTL)', 'pa' => 'ਫੁੱਲ ਟਰੱਕ ਲੋਡ (FTL)', 'mr' => 'फुल ट्रक लोड (FTL)', 'gu' => 'ફુલ ટ્રક લોડ (FTL)'],
                'tagline' => ['en' => 'A dedicated truck, door to door, on your schedule.', 'hi' => 'आपके शेड्यूल पर, डोर-टू-डोर, सिर्फ आपका ट्रक।', 'pa' => 'ਤੁਹਾਡੇ ਸਮੇਂ ਤੇ, ਦਰਵਾਜ਼ੇ ਤੋਂ ਦਰਵਾਜ਼ੇ ਤੱਕ, ਸਿਰਫ਼ ਤੁਹਾਡਾ ਟਰੱਕ।', 'mr' => 'तुमच्या वेळेनुसार, दारापासून दारापर्यंत, फक्त तुमचा ट्रक.', 'gu' => 'તમારા સમયે, ઘરથી ઘર સુધી, ફક્ત તમારો ટ્રક.'],
                'summary' => [
                    'en' => 'From a 14 ft truck to a 40 ft trailer, BAAZ moves full loads across 650+ lanes with GPS-tracked vehicles, verified drivers and a placement guarantee: if we confirm a truck, it reports at your dock.',
                    'hi' => '14 फीट ट्रक से लेकर 40 फीट ट्रेलर तक, BAAZ 650+ रूट्स पर GPS-ट्रैक्ड गाड़ियों और वेरिफाइड ड्राइवरों के साथ फुल लोड पहुँचाता है। ट्रक कन्फर्म किया तो वह आपके डॉक पर पहुँचेगा: यह हमारी प्लेसमेंट गारंटी है।',
                ],
                'body' => [
                    'en' => "<p>Full Truck Load is the backbone of BAAZ. Our own fleet of 1,250+ vehicles is backed by 3,800 vetted partner trucks, so we can place the right body type within 6 hours on most trunk routes.</p><p>Every trip is planned by our control tower in Gurugram: route, driver hours, toll and fuel stops, and an e-way bill check before the truck leaves your gate. You see the live location, ETA and every halt on your portal, and receive a WhatsApp alert at pickup, at every state border and on delivery.</p><p>Need trucks every day? Our dedicated-fleet contracts lock vehicles, drivers and rates for 12 months, with a monthly service review.</p>",
                    'hi' => '<p>फुल ट्रक लोड BAAZ की रीढ़ है। हमारे 1,250+ अपने वाहन और 3,800 वेरिफाइड पार्टनर ट्रक हैं, इसलिए ज़्यादातर मुख्य रूट्स पर हम 6 घंटे के अंदर सही बॉडी टाइप का ट्रक लगा देते हैं।</p><p>हर ट्रिप गुरुग्राम के कंट्रोल टावर से प्लान होती है: रूट, ड्राइवर के घंटे, टोल और फ्यूल स्टॉप, और ट्रक निकलने से पहले ई-वे बिल की जाँच। पोर्टल पर आप लाइव लोकेशन, ETA और हर स्टॉप देखते हैं, और पिकअप, हर स्टेट बॉर्डर और डिलीवरी पर WhatsApp अलर्ट पाते हैं।</p>',
                ],
                'features' => [
                    'en' => [
                        ['title' => 'Placement in 6 hours', 'text' => 'On 120+ trunk routes, guaranteed or the detention is on us.'],
                        ['title' => '14 ft to 40 ft', 'text' => 'Open, closed, container, high-cube and reefer bodies.'],
                        ['title' => 'Live GPS + geofencing', 'text' => 'Stoppage, route-deviation and border alerts in real time.'],
                        ['title' => 'Verified drivers', 'text' => 'Licence, background and alcohol checks before every contract.'],
                        ['title' => 'Digital POD', 'text' => 'Signed proof of delivery in your portal within 2 hours.'],
                        ['title' => 'Transit insurance', 'text' => 'Carrier-risk and owner-risk cover up to ₹5 crore per load.'],
                    ],
                    'hi' => [
                        ['title' => '6 घंटे में ट्रक', 'text' => '120+ मुख्य रूट्स पर गारंटी, वरना डिटेंशन हमारी ज़िम्मेदारी।'],
                        ['title' => '14 फीट से 40 फीट', 'text' => 'ओपन, क्लोज़्ड, कंटेनर, हाई-क्यूब और रीफर बॉडी।'],
                        ['title' => 'लाइव GPS + जियोफेंसिंग', 'text' => 'रुकने, रूट बदलने और बॉर्डर पार करने पर तुरंत अलर्ट।'],
                        ['title' => 'वेरिफाइड ड्राइवर', 'text' => 'हर कॉन्ट्रैक्ट से पहले लाइसेंस, बैकग्राउंड और अल्कोहल जाँच।'],
                        ['title' => 'डिजिटल POD', 'text' => 'डिलीवरी के 2 घंटे के अंदर साइन किया हुआ POD पोर्टल पर।'],
                        ['title' => 'ट्रांज़िट बीमा', 'text' => 'हर लोड पर ₹5 करोड़ तक कैरियर-रिस्क और ओनर-रिस्क कवर।'],
                    ],
                ],
                'stats' => ['en' => [['value' => '650+', 'label' => 'active lanes'], ['value' => '96.4%', 'label' => 'on-time delivery'], ['value' => '6 hrs', 'label' => 'average placement']], 'hi' => [['value' => '650+', 'label' => 'सक्रिय रूट'], ['value' => '96.4%', 'label' => 'समय पर डिलीवरी'], ['value' => '6 घंटे', 'label' => 'औसत प्लेसमेंट']]],
                'faqs' => ['en' => [
                    ['q' => 'How quickly can you place a truck?', 'a' => 'Within 6 hours on our 120+ trunk routes; within 24 hours anywhere in India.'],
                    ['q' => 'Do you handle e-way bills?', 'a' => 'Yes. We validate the e-way bill before dispatch and extend it automatically if the transit runs longer.'],
                    ['q' => 'Can I get a dedicated fleet?', 'a' => 'Yes. Dedicated contracts run 12 months with fixed vehicles, drivers and rates.'],
                ], 'hi' => [
                    ['q' => 'ट्रक कितनी जल्दी लग सकता है?', 'a' => '120+ मुख्य रूट्स पर 6 घंटे में; भारत में कहीं भी 24 घंटे में।'],
                    ['q' => 'क्या आप ई-वे बिल संभालते हैं?', 'a' => 'हाँ। डिस्पैच से पहले ई-वे बिल जाँचते हैं और ट्रांज़िट लंबा हो तो अपने आप बढ़ाते हैं।'],
                ]],
                'meta_title' => ['en' => 'Full Truck Load (FTL) Transport Across India | BAAZ Logistics'],
                'meta_description' => ['en' => 'Dedicated FTL trucks from 14 ft to 40 ft across 650+ lanes. GPS tracking, verified drivers, 6-hour placement and digital POD.'],
            ],
            [
                'slug' => 'part-truck-load', 'code' => 'ptl', 'icon' => 'boxes', 'image' => 'svc-ptl',
                'title' => ['en' => 'Part Truck Load (PTL)', 'hi' => 'पार्ट ट्रक लोड (PTL)', 'pa' => 'ਪਾਰਟ ਟਰੱਕ ਲੋਡ (PTL)', 'mr' => 'पार्ट ट्रक लोड (PTL)', 'gu' => 'પાર્ટ ટ્રક લોડ (PTL)'],
                'tagline' => ['en' => 'Pay only for the space your cargo uses.', 'hi' => 'सिर्फ उतनी जगह का भुगतान, जितना आपका माल ले।', 'pa' => 'ਸਿਰਫ਼ ਓਨੀ ਥਾਂ ਦਾ ਭੁਗਤਾਨ ਜਿੰਨੀ ਤੁਹਾਡਾ ਮਾਲ ਲਵੇ।', 'mr' => 'तुमच्या मालाने घेतलेल्या जागेचेच पैसे द्या.', 'gu' => 'તમારા માલ જેટલી જગ્યા, એટલું જ ભાડું.'],
                'summary' => [
                    'en' => 'Scheduled surface network with 48 hubs and fixed transit times. Ship from 20 kg to 5 tonnes, track every docket, and get your POD online.',
                    'hi' => '48 हब वाला शेड्यूल्ड सरफेस नेटवर्क, तय ट्रांज़िट टाइम के साथ। 20 किलो से 5 टन तक भेजें, हर डॉकेट ट्रैक करें और POD ऑनलाइन पाएं।',
                ],
                'body' => [
                    'en' => '<p>Our PTL network runs on fixed departures between 48 hubs, with line-haul trucks leaving every evening on every trunk route. Your cargo is barcoded at pickup, scanned at every handover and delivered against an OTP or signature.</p><p>Ideal for distributors, manufacturers and D2C brands shipping 20 kg to 5 tonnes. Rates are per kilogram by zone, with transparent fuel, ODA and FOV charges: use our instant quote to see the exact price.</p>',
                    'hi' => '<p>हमारा PTL नेटवर्क 48 हब के बीच तय डिपार्चर पर चलता है; हर मुख्य रूट पर रोज़ शाम लाइन-हॉल ट्रक निकलते हैं। माल पिकअप पर बारकोड होता है, हर हैंडओवर पर स्कैन होता है और OTP या साइन पर डिलीवर होता है।</p><p>20 किलो से 5 टन भेजने वाले डिस्ट्रीब्यूटर, मैन्युफैक्चरर और D2C ब्रांड्स के लिए सबसे सही।</p>',
                ],
                'features' => [
                    'en' => [
                        ['title' => 'Fixed transit times', 'text' => 'Published TAT for every pincode pair, before you book.'],
                        ['title' => 'Barcoded handling', 'text' => 'Every carton scanned at pickup, hub and delivery.'],
                        ['title' => '19,000+ pincodes', 'text' => 'Direct delivery to 11,400; partner network for the rest.'],
                        ['title' => 'Appointment delivery', 'text' => 'For modern trade, e-commerce FCs and hospitals.'],
                        ['title' => 'COD & to-pay', 'text' => 'Collect on delivery with remittance in 3 working days.'],
                        ['title' => 'OTP-based POD', 'text' => 'No disputes: every delivery is OTP- or signature-confirmed.'],
                    ],
                    'hi' => [
                        ['title' => 'तय ट्रांज़िट टाइम', 'text' => 'बुकिंग से पहले हर पिनकोड जोड़ी का TAT।'],
                        ['title' => 'बारकोड हैंडलिंग', 'text' => 'हर कार्टन पिकअप, हब और डिलीवरी पर स्कैन।'],
                        ['title' => '19,000+ पिनकोड', 'text' => '11,400 पर सीधी डिलीवरी; बाकी पार्टनर नेटवर्क से।'],
                        ['title' => 'अपॉइंटमेंट डिलीवरी', 'text' => 'मॉडर्न ट्रेड, ई-कॉमर्स FC और अस्पतालों के लिए।'],
                        ['title' => 'COD और टू-पे', 'text' => '3 कार्य दिवस में रेमिटेंस के साथ कैश ऑन डिलीवरी।'],
                        ['title' => 'OTP वाला POD', 'text' => 'कोई विवाद नहीं: हर डिलीवरी OTP या साइन से कन्फर्म।'],
                    ],
                ],
                'stats' => ['en' => [['value' => '48', 'label' => 'sorting hubs'], ['value' => '19,000+', 'label' => 'pincodes'], ['value' => '0.08%', 'label' => 'damage ratio']], 'hi' => [['value' => '48', 'label' => 'सॉर्टिंग हब'], ['value' => '19,000+', 'label' => 'पिनकोड'], ['value' => '0.08%', 'label' => 'डैमेज रेशियो']]],
                'faqs' => ['en' => [
                    ['q' => 'What is the minimum weight?', 'a' => '20 kg chargeable weight per docket.'],
                    ['q' => 'How is chargeable weight calculated?', 'a' => 'The higher of actual weight and volumetric weight (L×W×H in cm ÷ 4,500).'],
                ]],
                'meta_title' => ['en' => 'Part Truck Load (PTL) Shipping | 19,000+ Pincodes | BAAZ Logistics'],
                'meta_description' => ['en' => 'Scheduled PTL surface network across 48 hubs. Fixed transit times, barcoded handling, COD and OTP-based proof of delivery.'],
            ],
            [
                'slug' => 'express-delivery', 'code' => 'express', 'icon' => 'lightning-charge', 'image' => 'svc-express',
                'title' => ['en' => 'Express & Air Cargo', 'hi' => 'एक्सप्रेस और एयर कार्गो', 'pa' => 'ਐਕਸਪ੍ਰੈਸ ਅਤੇ ਏਅਰ ਕਾਰਗੋ', 'mr' => 'एक्सप्रेस आणि एअर कार्गो', 'gu' => 'એક્સપ્રેસ અને એર કાર્ગો'],
                'tagline' => ['en' => 'Metro to metro by tomorrow.', 'hi' => 'मेट्रो से मेट्रो, कल तक।', 'pa' => 'ਮੈਟਰੋ ਤੋਂ ਮੈਟਰੋ, ਕੱਲ੍ਹ ਤੱਕ।', 'mr' => 'मेट्रो ते मेट्रो, उद्यापर्यंत.', 'gu' => 'મેટ્રો થી મેટ્રો, આવતીકાલ સુધી.'],
                'summary' => [
                    'en' => 'Next-day delivery between 22 metros and 2-day delivery to 2,600 cities, using scheduled airline capacity and our own first- and last-mile vans.',
                    'hi' => '22 मेट्रो के बीच अगले दिन डिलीवरी और 2,600 शहरों में 2 दिन में, तय एयरलाइन कैपेसिटी और हमारी अपनी पिकअप-डिलीवरी वैन से।',
                ],
                'body' => ['en' => '<p>When a production line is waiting or a hospital needs stock tonight, BAAZ Express moves documents, spares and samples on the first available flight. Shipments booked by 6 PM are picked up the same evening and delivered the next working day in all metros.</p><p>Dangerous-goods (DGR) trained staff handle lithium batteries, chemicals and diagnostics samples to IATA rules.</p>',
                    'hi' => '<p>जब प्रोडक्शन लाइन रुकी हो या अस्पताल को आज रात स्टॉक चाहिए, BAAZ एक्सप्रेस अगली उपलब्ध फ्लाइट से माल भेजता है। शाम 6 बजे तक बुक हुआ माल उसी शाम उठता है और सभी मेट्रो में अगले कार्य दिवस डिलीवर होता है।</p>'],
                'features' => [
                    'en' => [
                        ['title' => 'Next-day metros', 'text' => 'Book by 6 PM, delivered next working day.'],
                        ['title' => 'Same-day intra-city', 'text' => 'In 12 cities, within 4 hours.'],
                        ['title' => 'DGR certified', 'text' => 'IATA-trained staff for batteries, chemicals and samples.'],
                        ['title' => 'Priority handling', 'text' => 'Dedicated express lane at every hub.'],
                    ],
                    'hi' => [
                        ['title' => 'मेट्रो में अगले दिन', 'text' => 'शाम 6 बजे तक बुक करें, अगले कार्य दिवस डिलीवरी।'],
                        ['title' => 'शहर के अंदर उसी दिन', 'text' => '12 शहरों में 4 घंटे के अंदर।'],
                        ['title' => 'DGR सर्टिफाइड', 'text' => 'बैटरी, केमिकल और सैंपल के लिए IATA-प्रशिक्षित स्टाफ।'],
                        ['title' => 'प्रायोरिटी हैंडलिंग', 'text' => 'हर हब पर अलग एक्सप्रेस लेन।'],
                    ],
                ],
                'stats' => ['en' => [['value' => '22', 'label' => 'next-day metros'], ['value' => '2,600', 'label' => 'cities in 48 hrs'], ['value' => '98.1%', 'label' => 'on-time (air)']]],
                'meta_title' => ['en' => 'Express & Air Cargo | Next-Day Metro Delivery | BAAZ Logistics'],
                'meta_description' => ['en' => 'Next-day air express between 22 Indian metros, same-day intra-city in 12 cities and DGR-certified handling.'],
            ],
            [
                'slug' => 'warehousing-3pl', 'code' => 'warehousing', 'icon' => 'buildings', 'image' => 'svc-warehousing',
                'title' => ['en' => 'Warehousing & 3PL', 'hi' => 'वेयरहाउसिंग और 3PL', 'pa' => 'ਵੇਅਰਹਾਊਸਿੰਗ ਅਤੇ 3PL', 'mr' => 'वेअरहाउसिंग आणि 3PL', 'gu' => 'વેરહાઉસિંગ અને 3PL'],
                'tagline' => ['en' => '4.2 million sq ft, run on one WMS.', 'hi' => '42 लाख वर्ग फीट, एक ही WMS पर।', 'pa' => '42 ਲੱਖ ਵਰਗ ਫੁੱਟ, ਇੱਕ WMS ਤੇ।', 'mr' => '42 लाख चौरस फूट, एकाच WMS वर.', 'gu' => '42 લાખ ચોરસ ફૂટ, એક જ WMS પર.'],
                'summary' => [
                    'en' => 'Grade-A, GST-compliant warehouses in 21 cities with inventory visibility down to the bin. Storage, pick-pack, kitting, returns and B2B + B2C fulfilment from the same stock.',
                    'hi' => '21 शहरों में ग्रेड-A, GST-अनुपालन वेयरहाउस, बिन लेवल तक इन्वेंटरी विज़िबिलिटी के साथ। स्टोरेज, पिक-पैक, किटिंग, रिटर्न और एक ही स्टॉक से B2B + B2C फुलफिलमेंट।',
                ],
                'body' => ['en' => '<p>BAAZ operates 4.2 million sq ft of warehousing across 21 cities, from multi-client fulfilment centres near Bhiwandi and Bilaspur (Haryana) to dedicated plants for auto and pharma clients. Every site runs the same warehouse management system, so you see real-time stock, ageing and order status across all your locations on one screen.</p><p>Our 3PL contracts cover inbound, storage, value-added services, dispatch and reverse logistics, with SLAs on dock-to-stock time, order accuracy and inventory accuracy.</p>',
                    'hi' => '<p>BAAZ 21 शहरों में 42 लाख वर्ग फीट वेयरहाउसिंग चलाता है। हर साइट एक ही वेयरहाउस मैनेजमेंट सिस्टम पर चलती है, इसलिए आप अपने सभी लोकेशन का रियल-टाइम स्टॉक, एजिंग और ऑर्डर स्टेटस एक ही स्क्रीन पर देखते हैं।</p>'],
                'features' => [
                    'en' => [
                        ['title' => 'Grade-A facilities', 'text' => 'FM2-rated, 12 m clear height, fire NOC and 24×7 CCTV.'],
                        ['title' => 'Bin-level visibility', 'text' => 'Live stock, batch and expiry in your portal.'],
                        ['title' => '99.8% order accuracy', 'text' => 'Barcode-driven picking with 2-step verification.'],
                        ['title' => 'Omnichannel', 'text' => 'B2B, marketplace and D2C orders from one inventory.'],
                        ['title' => 'Value-added services', 'text' => 'Kitting, labelling, re-packing and quality checks.'],
                        ['title' => 'Bonded & FTWZ', 'text' => 'Customs-bonded space in Chennai and Mumbai.'],
                    ],
                    'hi' => [
                        ['title' => 'ग्रेड-A वेयरहाउस', 'text' => 'FM2-रेटेड, 12 मीटर ऊँचाई, फायर NOC और 24×7 CCTV।'],
                        ['title' => 'बिन-लेवल विज़िबिलिटी', 'text' => 'पोर्टल पर लाइव स्टॉक, बैच और एक्सपायरी।'],
                        ['title' => '99.8% ऑर्डर एक्यूरेसी', 'text' => 'बारकोड से पिकिंग और 2-स्टेप वेरिफिकेशन।'],
                        ['title' => 'ओमनीचैनल', 'text' => 'एक ही इन्वेंटरी से B2B, मार्केटप्लेस और D2C ऑर्डर।'],
                    ],
                ],
                'stats' => ['en' => [['value' => '4.2M', 'label' => 'sq ft'], ['value' => '21', 'label' => 'cities'], ['value' => '99.8%', 'label' => 'order accuracy']]],
                'meta_title' => ['en' => 'Warehousing & 3PL Services in 21 Indian Cities | BAAZ Logistics'],
                'meta_description' => ['en' => '4.2 million sq ft of Grade-A warehousing with bin-level visibility, 99.8% order accuracy and omnichannel fulfilment.'],
            ],
            [
                'slug' => 'cold-chain', 'code' => 'cold-chain', 'icon' => 'thermometer-snow', 'image' => 'svc-cold-chain',
                'title' => ['en' => 'Cold Chain Logistics', 'hi' => 'कोल्ड चेन लॉजिस्टिक्स', 'pa' => 'ਕੋਲਡ ਚੇਨ ਲੌਜਿਸਟਿਕਸ', 'mr' => 'कोल्ड चेन लॉजिस्टिक्स', 'gu' => 'કોલ્ડ ચેઇન લોજિસ્ટિક્સ'],
                'tagline' => ['en' => '−25 °C to +25 °C, logged every minute.', 'hi' => '−25 °C से +25 °C, हर मिनट रिकॉर्ड।', 'pa' => '−25 °C ਤੋਂ +25 °C, ਹਰ ਮਿੰਟ ਰਿਕਾਰਡ।', 'mr' => '−25 °C ते +25 °C, दर मिनिटाला नोंद.', 'gu' => '−25 °C થી +25 °C, દર મિનિટે નોંધ.'],
                'summary' => [
                    'en' => 'GDP-compliant reefer trucks and cold rooms for vaccines, biologics, dairy and frozen foods, with continuous temperature logging and excursion alerts.',
                    'hi' => 'वैक्सीन, बायोलॉजिक्स, डेयरी और फ्रोज़न फूड के लिए GDP-अनुपालन रीफर ट्रक और कोल्ड रूम, लगातार तापमान रिकॉर्डिंग और अलर्ट के साथ।',
                ],
                'body' => ['en' => '<p>Our cold chain division runs 180 reefer vehicles and 6 temperature-controlled warehouses, validated for 2–8 °C, 15–25 °C and frozen (−18 to −25 °C) ranges. Each vehicle carries calibrated dual data-loggers that report to our control tower every minute; a deviation of more than 0.5 °C triggers a call to the driver and an alert to you.</p><p>We provide the temperature report for every shipment with the POD, ready for your QA release.</p>',
                    'hi' => '<p>हमारे कोल्ड चेन डिवीज़न में 180 रीफर वाहन और 6 तापमान-नियंत्रित वेयरहाउस हैं, जो 2–8 °C, 15–25 °C और फ्रोज़न रेंज के लिए वैलिडेटेड हैं। हर वाहन के डेटा-लॉगर हर मिनट कंट्रोल टावर को रिपोर्ट करते हैं; 0.5 °C से ज़्यादा फर्क होते ही ड्राइवर को कॉल और आपको अलर्ट जाता है।</p>'],
                'features' => [
                    'en' => [
                        ['title' => 'GDP compliant', 'text' => 'Validated lanes and SOPs audited by pharma clients.'],
                        ['title' => 'Minute-level logging', 'text' => 'Dual calibrated loggers on every reefer.'],
                        ['title' => 'Excursion alerts', 'text' => 'Driver call + customer alert within 2 minutes.'],
                        ['title' => 'Temperature report', 'text' => 'Delivered with the POD for QA release.'],
                    ],
                    'hi' => [
                        ['title' => 'GDP अनुपालन', 'text' => 'फार्मा क्लाइंट्स द्वारा ऑडिट किए गए रूट और SOP।'],
                        ['title' => 'हर मिनट रिकॉर्डिंग', 'text' => 'हर रीफर पर दो कैलिब्रेटेड लॉगर।'],
                        ['title' => 'तुरंत अलर्ट', 'text' => '2 मिनट में ड्राइवर को कॉल और ग्राहक को अलर्ट।'],
                        ['title' => 'तापमान रिपोर्ट', 'text' => 'QA रिलीज़ के लिए POD के साथ।'],
                    ],
                ],
                'stats' => ['en' => [['value' => '180', 'label' => 'reefer vehicles'], ['value' => '0.3%', 'label' => 'excursion rate'], ['value' => '6', 'label' => 'cold warehouses']]],
                'meta_title' => ['en' => 'GDP-Compliant Cold Chain & Reefer Transport | BAAZ Logistics'],
                'meta_description' => ['en' => 'Reefer trucks and cold rooms from −25 °C to +25 °C with minute-level temperature logging and excursion alerts.'],
            ],
            [
                'slug' => 'freight-forwarding', 'code' => 'forwarding', 'icon' => 'globe-central-south-asia', 'image' => 'svc-forwarding',
                'title' => ['en' => 'Freight Forwarding', 'hi' => 'फ्रेट फॉरवर्डिंग', 'pa' => 'ਫ੍ਰੇਟ ਫਾਰਵਰਡਿੰਗ', 'mr' => 'फ्रेट फॉरवर्डिंग', 'gu' => 'ફ્રેટ ફોરવર્ડિંગ'],
                'tagline' => ['en' => 'Ocean and air freight, one partner end to end.', 'hi' => 'समुद्री और हवाई माल, शुरू से अंत तक एक ही पार्टनर।', 'pa' => 'ਸਮੁੰਦਰੀ ਅਤੇ ਹਵਾਈ ਮਾਲ, ਇੱਕ ਹੀ ਸਾਥੀ।', 'mr' => 'सागरी आणि हवाई माल, एकच भागीदार.', 'gu' => 'દરિયાઈ અને હવાઈ માલ, એક જ ભાગીદાર.'],
                'summary' => [
                    'en' => 'FCL, LCL and air freight from Nhava Sheva, Mundra, Chennai and Delhi to 140 countries, with door delivery handled by our own trucks in India.',
                    'hi' => 'न्हावा शेवा, मुंद्रा, चेन्नई और दिल्ली से 140 देशों तक FCL, LCL और एयर फ्रेट; भारत में डोर डिलीवरी हमारे अपने ट्रकों से।',
                ],
                'body' => ['en' => '<p>BAAZ Global Forwarding books ocean and air capacity with leading carriers and manages the full chain: factory stuffing, inland haulage to port, customs, consolidation and destination delivery through our agent network in 140 countries.</p>',
                    'hi' => '<p>BAAZ ग्लोबल फॉरवर्डिंग प्रमुख कैरियर्स के साथ समुद्री और हवाई कैपेसिटी बुक करता है और पूरी चेन संभालता है: फैक्ट्री स्टफिंग, पोर्ट तक ढुलाई, कस्टम्स और 140 देशों में डेस्टिनेशन डिलीवरी।</p>'],
                'features' => [
                    'en' => [
                        ['title' => 'FCL & LCL', 'text' => 'Weekly consolidations to the Gulf, Europe, USA and SE Asia.'],
                        ['title' => 'Air freight', 'text' => 'Consol and charter options for urgent cargo.'],
                        ['title' => 'Inland haulage', 'text' => 'Port connections with our own container trailers.'],
                        ['title' => 'Single visibility', 'text' => 'Container and flight milestones in the same portal.'],
                    ],
                    'hi' => [
                        ['title' => 'FCL और LCL', 'text' => 'खाड़ी, यूरोप, अमेरिका और दक्षिण-पूर्व एशिया के लिए साप्ताहिक कंसोलिडेशन।'],
                        ['title' => 'एयर फ्रेट', 'text' => 'जल्दी वाले माल के लिए कंसोल और चार्टर।'],
                    ],
                ],
                'stats' => ['en' => [['value' => '140', 'label' => 'countries'], ['value' => '18,500', 'label' => 'TEUs a year'], ['value' => '4', 'label' => 'gateway ports']]],
                'meta_title' => ['en' => 'International Freight Forwarding: Ocean & Air | BAAZ Logistics'],
                'meta_description' => ['en' => 'FCL, LCL and air freight from Indian gateways to 140 countries, with inland haulage and customs handled in-house.'],
            ],
            [
                'slug' => 'customs-clearance', 'code' => 'customs', 'icon' => 'file-earmark-check', 'image' => 'svc-customs',
                'title' => ['en' => 'Customs Clearance', 'hi' => 'कस्टम्स क्लीयरेंस', 'pa' => 'ਕਸਟਮਜ਼ ਕਲੀਅਰੈਂਸ', 'mr' => 'कस्टम्स क्लिअरन्स', 'gu' => 'કસ્ટમ્સ ક્લિયરન્સ'],
                'tagline' => ['en' => 'Licensed brokers, AEO-certified, cleared in hours.', 'hi' => 'लाइसेंस्ड ब्रोकर, AEO-सर्टिफाइड, घंटों में क्लीयरेंस।', 'pa' => 'ਲਾਇਸੰਸਸ਼ੁਦਾ ਬ੍ਰੋਕਰ, AEO-ਪ੍ਰਮਾਣਿਤ।', 'mr' => 'परवानाधारक ब्रोकर, AEO-प्रमाणित.', 'gu' => 'લાઇસન્સ બ્રોકર, AEO-પ્રમાણિત.'],
                'summary' => [
                    'en' => 'Licensed customs brokers at 9 ports, ICDs and air cargo complexes. Import and export filings on ICEGATE, duty optimisation and AEO-T2 facilitation.',
                    'hi' => '9 पोर्ट, ICD और एयर कार्गो कॉम्प्लेक्स पर लाइसेंस्ड कस्टम्स ब्रोकर। ICEGATE पर इम्पोर्ट-एक्सपोर्ट फाइलिंग, ड्यूटी ऑप्टिमाइज़ेशन और AEO-T2 सुविधा।',
                ],
                'body' => ['en' => '<p>Our in-house customs team files bills of entry and shipping bills on ICEGATE, classifies goods under the correct HSN, and advises on duty drawback, RoDTEP and FTA benefits. As an AEO-certified operator, eligible shipments move through green-channel facilitation.</p>',
                    'hi' => '<p>हमारी इन-हाउस कस्टम्स टीम ICEGATE पर बिल ऑफ एंट्री और शिपिंग बिल फाइल करती है, सही HSN में वर्गीकरण करती है, और ड्यूटी ड्रॉबैक, RoDTEP और FTA लाभों पर सलाह देती है।</p>'],
                'features' => [
                    'en' => [
                        ['title' => 'AEO-T2 certified', 'text' => 'Faster clearance with fewer physical inspections.'],
                        ['title' => '9 locations', 'text' => 'Nhava Sheva, Mundra, Chennai, Kolkata, ICD Tughlakabad and more.'],
                        ['title' => 'Duty optimisation', 'text' => 'HSN reviews, FTA origin claims and drawback.'],
                        ['title' => 'Compliance desk', 'text' => 'BIS, FSSAI, CDSCO and WPC licences coordinated.'],
                    ],
                    'hi' => [
                        ['title' => 'AEO-T2 सर्टिफाइड', 'text' => 'कम जाँच के साथ तेज़ क्लीयरेंस।'],
                        ['title' => '9 लोकेशन', 'text' => 'न्हावा शेवा, मुंद्रा, चेन्नई, कोलकाता, ICD तुगलकाबाद और अन्य।'],
                    ],
                ],
                'stats' => ['en' => [['value' => '9', 'label' => 'customs locations'], ['value' => '26 hrs', 'label' => 'avg import clearance'], ['value' => '42,000', 'label' => 'filings a year']]],
                'meta_title' => ['en' => 'Customs Clearance & Brokerage | AEO-Certified | BAAZ Logistics'],
                'meta_description' => ['en' => 'Licensed customs brokers at 9 Indian ports and ICDs. ICEGATE filings, HSN classification and duty optimisation.'],
            ],
        ];
    }
}
