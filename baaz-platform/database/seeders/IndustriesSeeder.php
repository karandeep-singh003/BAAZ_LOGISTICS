<?php

namespace Database\Seeders;

use App\Models\CaseStudy;
use App\Models\Industry;
use App\Models\Service;
use Illuminate\Database\Seeder;

class IndustriesSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->industries() as $i => $row) {
            Industry::updateOrCreate(['slug' => $row['slug']], $row + ['sort' => $i + 1, 'is_active' => true]);
        }

        $ind = Industry::pluck('id', 'slug');
        $svc = Service::pluck('id', 'code');
        foreach ($this->caseStudies() as $c) {
            $c['industry_id'] = $ind[$c['industry']];
            $c['service_id'] = $svc[$c['service']];
            unset($c['industry'], $c['service']);
            CaseStudy::updateOrCreate(['slug' => $c['slug']], $c + ['is_active' => true]);
        }
    }

    private function industries(): array
    {
        return [
            [
                'slug' => 'pharma-healthcare', 'icon' => 'capsule', 'image' => 'ind-pharma',
                'title' => ['en' => 'Pharma & Healthcare', 'hi' => 'फार्मा और हेल्थकेयर', 'pa' => 'ਫਾਰਮਾ ਅਤੇ ਹੈਲਥਕੇਅਰ', 'mr' => 'फार्मा आणि हेल्थकेअर', 'gu' => 'ફાર્મા અને હેલ્થકેર'],
                'tagline' => ['en' => 'Every degree accounted for. Every batch traceable.', 'hi' => 'हर डिग्री का हिसाब। हर बैच ट्रेस करने योग्य।'],
                'summary' => [
                    'en' => 'We move temperature-sensitive medicines, vaccines, APIs and medical devices for 60+ pharma companies, under GDP-validated processes that pass client and regulatory audits.',
                    'hi' => 'हम 60+ फार्मा कंपनियों के लिए तापमान-संवेदनशील दवाइयाँ, वैक्सीन, API और मेडिकल डिवाइस GDP-वैलिडेटेड प्रक्रियाओं से पहुँचाते हैं।',
                ],
                'body' => ['en' => '<p>Pharma logistics leaves no room for "almost". A single excursion can write off a batch worth crores and a late delivery can mean a stock-out at a hospital. BAAZ Pharma runs on validated lanes, qualified packaging, trained handlers and a QA team that speaks your language: deviations, CAPAs, change control and audit trails.</p>'],
                'challenges' => [
                    'en' => [
                        ['title' => 'Temperature excursions', 'text' => 'Summer peaks above 45 °C on North India highways.'],
                        ['title' => 'Regulatory audits', 'text' => 'Every handover must be documented and retrievable.'],
                        ['title' => 'Near-expiry stock', 'text' => 'FEFO dispatch and batch recall readiness.'],
                        ['title' => 'Hospital delivery windows', 'text' => 'Tight receiving slots at hospitals and C&F agents.'],
                    ],
                    'hi' => [
                        ['title' => 'तापमान में बदलाव', 'text' => 'उत्तर भारत के हाईवे पर गर्मी में 45 °C से ज़्यादा।'],
                        ['title' => 'रेगुलेटरी ऑडिट', 'text' => 'हर हैंडओवर का रिकॉर्ड होना ज़रूरी।'],
                        ['title' => 'जल्द एक्सपायर होने वाला स्टॉक', 'text' => 'FEFO डिस्पैच और बैच रिकॉल की तैयारी।'],
                        ['title' => 'अस्पताल की डिलीवरी विंडो', 'text' => 'अस्पतालों और C&F एजेंट्स पर कम समय की रिसीविंग।'],
                    ],
                ],
                'solutions' => [
                    'en' => [
                        ['title' => 'Validated reefer lanes', 'text' => 'Mapped and qualified for 2–8 °C and 15–25 °C.'],
                        ['title' => 'Batch-level WMS', 'text' => 'FEFO picking, quarantine bins and recall in minutes.'],
                        ['title' => 'Temperature report with POD', 'text' => 'Ready for your QA release.'],
                        ['title' => 'Dedicated pharma desk', 'text' => 'QA-trained coordinators for deviations and CAPAs.'],
                    ],
                    'hi' => [
                        ['title' => 'वैलिडेटेड रीफर रूट', 'text' => '2–8 °C और 15–25 °C के लिए क्वालिफाइड।'],
                        ['title' => 'बैच-लेवल WMS', 'text' => 'FEFO पिकिंग, क्वारंटीन बिन और मिनटों में रिकॉल।'],
                        ['title' => 'POD के साथ तापमान रिपोर्ट', 'text' => 'आपकी QA रिलीज़ के लिए तैयार।'],
                        ['title' => 'अलग फार्मा डेस्क', 'text' => 'डेविएशन और CAPA के लिए QA-प्रशिक्षित टीम।'],
                    ],
                ],
                'stats' => ['en' => [['value' => '60+', 'label' => 'pharma clients'], ['value' => '0.3%', 'label' => 'excursion rate'], ['value' => '100%', 'label' => 'audit pass rate (FY25)']]],
                'compliance' => ['GDP', 'Schedule M', 'WHO-GDP', 'CDSCO', '21 CFR Part 11 data loggers'],
                'meta_title' => ['en' => 'Pharma & Healthcare Logistics | GDP Cold Chain | BAAZ Logistics'],
                'meta_description' => ['en' => 'GDP-compliant pharma logistics: validated reefer lanes, batch-level warehousing and temperature reports for QA release.'],
            ],
            [
                'slug' => 'fmcg', 'icon' => 'basket2', 'image' => 'ind-fmcg',
                'title' => ['en' => 'FMCG & Consumer Goods', 'hi' => 'FMCG और कंज़्यूमर गुड्स', 'pa' => 'FMCG ਅਤੇ ਖਪਤਕਾਰ ਸਮਾਨ', 'mr' => 'FMCG आणि ग्राहक वस्तू', 'gu' => 'FMCG અને ગ્રાહક વસ્તુઓ'],
                'tagline' => ['en' => 'Full shelves, lean inventory, on-time to every distributor.', 'hi' => 'भरी शेल्फ, कम इन्वेंटरी, हर डिस्ट्रीब्यूटर तक समय पर।'],
                'summary' => [
                    'en' => 'Primary and secondary distribution for food, beverage, personal-care and home-care brands: plant to depot, depot to distributor and direct to modern trade.',
                    'hi' => 'फूड, बेवरेज, पर्सनल-केयर और होम-केयर ब्रांड्स के लिए प्राइमरी और सेकेंडरी डिस्ट्रीब्यूशन: प्लांट से डिपो, डिपो से डिस्ट्रीब्यूटर और सीधे मॉडर्न ट्रेड तक।',
                ],
                'body' => ['en' => '<p>FMCG supply chains win on availability and lose on cost. BAAZ combines dedicated primary fleets, multi-client depots and milk-run secondary routes so your stock reaches 4,000+ distributors without carrying weeks of inventory.</p>'],
                'challenges' => [
                    'en' => [
                        ['title' => 'Festive-season peaks', 'text' => 'Volumes double between Navratri and Diwali.'],
                        ['title' => 'Modern trade appointments', 'text' => 'Strict DC slots with penalties for misses.'],
                        ['title' => 'Low ticket, high volume', 'text' => 'Cost per case decides margins.'],
                    ],
                    'hi' => [
                        ['title' => 'त्योहारों में पीक', 'text' => 'नवरात्रि से दिवाली के बीच वॉल्यूम दोगुना।'],
                        ['title' => 'मॉडर्न ट्रेड अपॉइंटमेंट', 'text' => 'DC पर तय स्लॉट, चूकने पर पेनल्टी।'],
                        ['title' => 'कम कीमत, ज़्यादा वॉल्यूम', 'text' => 'प्रति केस लागत से मार्जिन तय होता है।'],
                    ],
                ],
                'solutions' => [
                    'en' => [
                        ['title' => 'Surge capacity', 'text' => '3,800 partner trucks on call for peak season.'],
                        ['title' => 'Appointment desk', 'text' => '97% modern-trade slot adherence.'],
                        ['title' => 'Milk-run routing', 'text' => 'Multi-drop routes optimised daily.'],
                    ],
                    'hi' => [
                        ['title' => 'पीक कैपेसिटी', 'text' => 'त्योहारों के लिए 3,800 पार्टनर ट्रक तैयार।'],
                        ['title' => 'अपॉइंटमेंट डेस्क', 'text' => 'मॉडर्न ट्रेड स्लॉट का 97% पालन।'],
                        ['title' => 'मिल्क-रन रूटिंग', 'text' => 'मल्टी-ड्रॉप रूट रोज़ ऑप्टिमाइज़।'],
                    ],
                ],
                'stats' => ['en' => [['value' => '4,000+', 'label' => 'distributors served'], ['value' => '97%', 'label' => 'slot adherence'], ['value' => '−14%', 'label' => 'avg. cost per case']]],
                'compliance' => ['FSSAI', 'Legal Metrology', 'GST e-way bill'],
                'meta_title' => ['en' => 'FMCG Logistics & Distribution | BAAZ Logistics'],
                'meta_description' => ['en' => 'Primary and secondary FMCG distribution with surge capacity, modern-trade appointment management and milk-run routing.'],
            ],
            [
                'slug' => 'e-commerce', 'icon' => 'bag-check', 'image' => 'ind-ecommerce',
                'title' => ['en' => 'E-commerce & D2C', 'hi' => 'ई-कॉमर्स और D2C', 'pa' => 'ਈ-ਕਾਮਰਸ ਅਤੇ D2C', 'mr' => 'ई-कॉमर्स आणि D2C', 'gu' => 'ઈ-કોમર્સ અને D2C'],
                'tagline' => ['en' => 'From warehouse to doorstep, and back again.', 'hi' => 'वेयरहाउस से दरवाज़े तक, और वापस भी।'],
                'summary' => [
                    'en' => 'Fulfilment, line-haul to marketplace FCs, B2B replenishment and reverse logistics for D2C brands and marketplaces, integrated with Shopify, Unicommerce and your OMS.',
                    'hi' => 'D2C ब्रांड्स और मार्केटप्लेस के लिए फुलफिलमेंट, FC तक लाइन-हॉल, B2B रीप्लेनिशमेंट और रिवर्स लॉजिस्टिक्स; Shopify, Unicommerce और आपके OMS से जुड़ा।',
                ],
                'body' => ['en' => '<p>Sale days are won in the warehouse. BAAZ fulfilment centres ship marketplace and website orders from the same inventory, cut-off at 9 PM, with returns graded and restocked within 48 hours.</p>'],
                'challenges' => [
                    'en' => [
                        ['title' => 'Sale-day spikes', 'text' => '8–10× order volume in 72 hours.'],
                        ['title' => 'FC appointment rules', 'text' => 'Marketplace inbound slots and labelling norms.'],
                        ['title' => 'Returns', 'text' => 'High RTO and customer returns eat margins.'],
                    ],
                    'hi' => [
                        ['title' => 'सेल के दिन', 'text' => '72 घंटों में 8–10 गुना ऑर्डर।'],
                        ['title' => 'FC अपॉइंटमेंट नियम', 'text' => 'मार्केटप्लेस इनबाउंड स्लॉट और लेबलिंग नियम।'],
                        ['title' => 'रिटर्न', 'text' => 'ज़्यादा RTO और रिटर्न से मार्जिन कम।'],
                    ],
                ],
                'solutions' => [
                    'en' => [
                        ['title' => 'Elastic fulfilment', 'text' => 'Pre-trained seasonal workforce and extra shifts.'],
                        ['title' => 'FC line-haul', 'text' => 'Scheduled trucks to major marketplace FCs.'],
                        ['title' => '48-hour returns', 'text' => 'Graded, refurbished and back in stock.'],
                    ],
                    'hi' => [
                        ['title' => 'लचीला फुलफिलमेंट', 'text' => 'पहले से प्रशिक्षित सीज़नल टीम और अतिरिक्त शिफ्ट।'],
                        ['title' => 'FC लाइन-हॉल', 'text' => 'बड़े मार्केटप्लेस FC तक तय ट्रक।'],
                        ['title' => '48 घंटे में रिटर्न', 'text' => 'जाँच, सुधार और फिर से स्टॉक में।'],
                    ],
                ],
                'stats' => ['en' => [['value' => '1.1M', 'label' => 'orders a month'], ['value' => '9 PM', 'label' => 'same-day cut-off'], ['value' => '48 hrs', 'label' => 'returns to stock']]],
                'compliance' => ['GST e-invoicing', 'Marketplace FC SOPs'],
                'meta_title' => ['en' => 'E-commerce Fulfilment & D2C Logistics | BAAZ Logistics'],
                'meta_description' => ['en' => 'Omnichannel fulfilment, marketplace FC line-haul and 48-hour returns processing for D2C brands.'],
            ],
            [
                'slug' => 'automotive', 'icon' => 'gear-wide-connected', 'image' => 'ind-auto',
                'title' => ['en' => 'Automotive & Engineering', 'hi' => 'ऑटोमोटिव और इंजीनियरिंग', 'pa' => 'ਆਟੋਮੋਟਿਵ ਅਤੇ ਇੰਜੀਨੀਅਰਿੰਗ', 'mr' => 'ऑटोमोटिव्ह आणि इंजिनिअरिंग', 'gu' => 'ઓટોમોટિવ અને એન્જિનિયરિંગ'],
                'tagline' => ['en' => 'Just-in-time, every time the line needs it.', 'hi' => 'जस्ट-इन-टाइम, जब भी लाइन को ज़रूरत हो।'],
                'summary' => [
                    'en' => 'Inbound milk-runs, JIT and JIS supply to assembly lines, aftermarket spares distribution and finished-vehicle support for OEMs and tier-1 suppliers.',
                    'hi' => 'OEM और टियर-1 सप्लायर्स के लिए इनबाउंड मिल्क-रन, असेंबली लाइन तक JIT/JIS सप्लाई, आफ्टरमार्केट स्पेयर्स डिस्ट्रीब्यूशन।',
                ],
                'body' => ['en' => '<p>A stopped assembly line costs lakhs per minute. BAAZ runs 140 dedicated milk-run routes for auto clients in the Manesar–Bawal, Chakan–Pune, Sanand and Chennai–Sriperumbudur belts, with two-hour delivery windows and returnable-packaging management.</p>'],
                'challenges' => [
                    'en' => [
                        ['title' => 'Line-stoppage risk', 'text' => 'A missed slot can halt production.'],
                        ['title' => 'Returnable packaging', 'text' => 'Bins and pallets lost across suppliers.'],
                        ['title' => 'Spare-parts reach', 'text' => 'Thousands of SKUs to dealers nationwide.'],
                    ],
                    'hi' => [
                        ['title' => 'लाइन रुकने का खतरा', 'text' => 'एक स्लॉट चूका तो प्रोडक्शन रुक सकता है।'],
                        ['title' => 'रिटर्नेबल पैकेजिंग', 'text' => 'सप्लायर्स के बीच बिन और पैलेट गुम।'],
                        ['title' => 'स्पेयर पार्ट्स पहुँच', 'text' => 'हज़ारों SKU देशभर के डीलर्स तक।'],
                    ],
                ],
                'solutions' => [
                    'en' => [
                        ['title' => 'Milk-run control tower', 'text' => 'Live ETA to the line-side store.'],
                        ['title' => 'Packaging pool', 'text' => 'RFID-tagged bins with weekly reconciliation.'],
                        ['title' => 'Dealer network', 'text' => 'Next-day spares to 2,300 dealers.'],
                    ],
                    'hi' => [
                        ['title' => 'मिल्क-रन कंट्रोल टावर', 'text' => 'लाइन-साइड स्टोर तक लाइव ETA।'],
                        ['title' => 'पैकेजिंग पूल', 'text' => 'RFID वाले बिन, हर हफ्ते मिलान।'],
                        ['title' => 'डीलर नेटवर्क', 'text' => '2,300 डीलर्स तक अगले दिन स्पेयर्स।'],
                    ],
                ],
                'stats' => ['en' => [['value' => '140', 'label' => 'milk-run routes'], ['value' => '99.6%', 'label' => 'JIT slot adherence'], ['value' => '2,300', 'label' => 'dealers served']]],
                'compliance' => ['IATF 16949 supplier norms', 'OEM packaging standards'],
                'meta_title' => ['en' => 'Automotive Logistics: JIT, Milk-Run & Spares | BAAZ Logistics'],
                'meta_description' => ['en' => 'JIT and milk-run inbound supply for auto OEMs and tier-1 suppliers, returnable packaging management and dealer spares distribution.'],
            ],
        ];
    }

    private function caseStudies(): array
    {
        return [
            [
                'slug' => 'generics-maker-cuts-transit-time', 'industry' => 'pharma-healthcare', 'service' => 'cold-chain', 'image' => 'svc-cold-chain', 'is_featured' => true,
                'title' => ['en' => 'A generics maker cut North-South transit from 3 days to 2, with zero excursions', 'hi' => 'एक जेनेरिक दवा निर्माता का उत्तर-दक्षिण ट्रांज़िट 3 दिन से 2 दिन, बिना किसी तापमान चूक के'],
                'client_alias' => 'Top-10 Indian generics manufacturer',
                'summary' => ['en' => 'Re-engineering the Baddi → Hyderabad → Chennai reefer lane with team drivers and a pre-cooled relay at our Nagpur hub.', 'hi' => 'टीम ड्राइवर और नागपुर हब पर प्री-कूल्ड रिले से बद्दी → हैदराबाद → चेन्नई रीफर रूट को नए सिरे से बनाया।'],
                'challenge' => ['en' => 'Products from the Baddi plant took 72+ hours to reach southern C&F agents, and 4 temperature excursions in a summer quarter had cost two batches.'],
                'solution' => ['en' => 'We put two-driver crews on the lane, added a pre-cooled relay dock in Nagpur so vehicles never wait with doors open, and gave the client\'s QA team live logger access.'],
                'results' => [
                    ['label' => 'Transit time', 'before' => '3 days', 'after' => '2 days', 'better' => 'lower'],
                    ['label' => 'Temperature excursions / quarter', 'before' => '4', 'after' => '0', 'better' => 'lower'],
                    ['label' => 'Freight cost per pallet', 'before' => '₹6,850', 'after' => '₹6,210', 'better' => 'lower'],
                ],
                'quote' => ['en' => 'BAAZ gave our QA team the data before we even asked for it. Two summers, zero excursions.'],
                'quote_by' => 'Head of Distribution, Generics Manufacturer',
                'published_on' => '2026-08-14',
            ],
            [
                'slug' => 'fmcg-festive-peak', 'industry' => 'fmcg', 'service' => 'ftl', 'image' => 'ind-fmcg', 'is_featured' => true,
                'title' => ['en' => 'An FMCG brand shipped 2.1× festive volume without a single stock-out', 'hi' => 'एक FMCG ब्रांड ने त्योहारी सीज़न में 2.1 गुना वॉल्यूम बिना किसी स्टॉक-आउट के भेजा'],
                'client_alias' => 'National packaged-foods brand',
                'summary' => ['en' => 'Surge capacity planning across 11 depots for the Navratri–Diwali peak.'],
                'challenge' => ['en' => 'Every Diwali the brand lost an estimated 6% of sales to depot stock-outs because trucks could not be placed fast enough.'],
                'solution' => ['en' => 'Six weeks before the season we locked 420 partner trucks, pre-positioned stock in 11 depots based on last year\'s sell-out, and ran a daily S&OP call with the client\'s planners.'],
                'results' => [
                    ['label' => 'Peak volume handled', 'before' => '1×', 'after' => '2.1×', 'better' => 'higher'],
                    ['label' => 'Depot stock-outs', 'before' => '37', 'after' => '0', 'better' => 'lower'],
                    ['label' => 'Truck placement time', 'before' => '19 hrs', 'after' => '5 hrs', 'better' => 'lower'],
                ],
                'quote' => ['en' => 'For the first Diwali in five years, sales was not calling supply chain at midnight.'],
                'quote_by' => 'VP Supply Chain, Packaged-Foods Brand',
                'published_on' => '2026-01-20',
            ],
            [
                'slug' => 'd2c-returns-48-hours', 'industry' => 'e-commerce', 'service' => 'warehousing', 'image' => 'ind-ecommerce', 'is_featured' => true,
                'title' => ['en' => 'A D2C fashion label got returns back on sale in 48 hours instead of 11 days', 'hi' => 'एक D2C फैशन ब्रांड के रिटर्न 11 दिन की जगह 48 घंटे में फिर से बिक्री के लिए तैयार'],
                'client_alias' => 'Fast-growing D2C apparel brand',
                'summary' => ['en' => 'Moving fulfilment and returns into one BAAZ centre near Bhiwandi.'],
                'challenge' => ['en' => 'Returned stock sat with three courier partners for up to 11 days, so sizes went out of stock while units waited in transit.'],
                'solution' => ['en' => 'We consolidated forward and reverse flows into one fulfilment centre, graded returns on arrival (A: resell, B: refurbish, C: liquidate) and synced inventory back to Shopify within an hour.'],
                'results' => [
                    ['label' => 'Returns to sellable', 'before' => '11 days', 'after' => '48 hrs', 'better' => 'lower'],
                    ['label' => 'Order accuracy', 'before' => '98.2%', 'after' => '99.8%', 'better' => 'higher'],
                    ['label' => 'Fulfilment cost per order', 'before' => '₹61', 'after' => '₹47', 'better' => 'lower'],
                ],
                'quote' => ['en' => 'Our sell-through on returned stock went up the month we moved.'],
                'quote_by' => 'Co-founder, D2C Apparel Brand',
                'published_on' => '2026-05-03',
            ],
            [
                'slug' => 'auto-milk-run-jit', 'industry' => 'automotive', 'service' => 'ftl', 'image' => 'ind-auto', 'is_featured' => false,
                'title' => ['en' => 'A tier-1 supplier reached 99.6% JIT slot adherence at a Manesar assembly plant', 'hi' => 'एक टियर-1 सप्लायर ने मानेसर प्लांट पर 99.6% JIT स्लॉट पालन हासिल किया'],
                'client_alias' => 'Tier-1 auto components supplier',
                'summary' => ['en' => 'A control-tower-run milk-run network of 24 suppliers feeding one line.'],
                'challenge' => ['en' => 'Late inbound parts caused 9 line-stoppage warnings in a quarter, each risking penalties from the OEM.'],
                'solution' => ['en' => 'We replaced ad-hoc trucks with 18 fixed milk-run loops, live ETA feeds to the line-side store and an RFID-tagged returnable bin pool.'],
                'results' => [
                    ['label' => 'Slot adherence', 'before' => '91.3%', 'after' => '99.6%', 'better' => 'higher'],
                    ['label' => 'Line-stoppage warnings / quarter', 'before' => '9', 'after' => '0', 'better' => 'lower'],
                    ['label' => 'Bin losses / month', 'before' => '310', 'after' => '22', 'better' => 'lower'],
                ],
                'quote' => ['en' => 'The milk-run now runs like a metronome.'],
                'quote_by' => 'Plant Logistics Manager, Tier-1 Supplier',
                'published_on' => '2025-11-08',
            ],
            [
                'slug' => 'hospital-chain-express', 'industry' => 'pharma-healthcare', 'service' => 'express', 'image' => 'svc-express', 'is_featured' => false,
                'title' => ['en' => 'A hospital chain cut emergency stock-outs by 82% with next-day express', 'hi' => 'एक अस्पताल चेन के इमरजेंसी स्टॉक-आउट नेक्स्ट-डे एक्सप्रेस से 82% कम'],
                'client_alias' => 'Multi-city hospital chain (34 hospitals)',
                'summary' => ['en' => 'Central pharmacy replenishment to 34 hospitals with next-day air express.'],
                'challenge' => ['en' => 'Critical consumables ran out at satellite hospitals twice a week on average.'],
                'solution' => ['en' => 'Daily replenishment from the central pharmacy in Gurugram via BAAZ Express with 6 PM cut-off and hospital-dock appointments.'],
                'results' => [
                    ['label' => 'Emergency stock-outs / month', 'before' => '34', 'after' => '6', 'better' => 'lower'],
                    ['label' => 'Replenishment lead time', 'before' => '3 days', 'after' => '1 day', 'better' => 'lower'],
                ],
                'quote' => ['en' => 'Our pharmacists stopped making panic calls.'],
                'quote_by' => 'Director – Supply Chain, Hospital Chain',
                'published_on' => '2026-03-11',
            ],
            [
                'slug' => 'exporter-customs-clearance', 'industry' => 'automotive', 'service' => 'customs', 'image' => 'svc-customs', 'is_featured' => false,
                'title' => ['en' => 'An engineering exporter cut port dwell time from 5.5 days to 2', 'hi' => 'एक इंजीनियरिंग एक्सपोर्टर का पोर्ट पर रुकने का समय 5.5 दिन से 2 दिन'],
                'client_alias' => 'Engineering goods exporter, Pune',
                'summary' => ['en' => 'Pre-filed shipping bills, AEO facilitation and our own port trailers at Nhava Sheva.'],
                'challenge' => ['en' => 'Containers waited an average of 5.5 days at the port for documentation and trailer availability.'],
                'solution' => ['en' => 'We pre-filed shipping bills before stuffing, used AEO green-channel facilitation and dedicated two BAAZ trailers to the client\'s factory–port shuttle.'],
                'results' => [
                    ['label' => 'Port dwell time', 'before' => '5.5 days', 'after' => '2 days', 'better' => 'lower'],
                    ['label' => 'Demurrage per month', 'before' => '₹3.4 lakh', 'after' => '₹0.4 lakh', 'better' => 'lower'],
                ],
                'quote' => ['en' => 'We stopped paying the port to store our containers.'],
                'quote_by' => 'Head of Exports, Engineering Exporter',
                'published_on' => '2025-09-22',
            ],
        ];
    }
}
