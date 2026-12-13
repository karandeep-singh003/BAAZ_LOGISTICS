import json
from pathlib import Path

lang = Path(__file__).resolve().parent.parent / 'baaz-platform/lang'
hi = json.loads((lang / 'hi.json').read_text())
hi.update({'Shipment :awb': 'शिपमेंट :awb', 'Shipped by': 'भेजने वाला', 'Powered by': 'सेवा'})
(lang / 'hi.json').write_text(json.dumps(dict(sorted(hi.items(), key=lambda kv: kv[0].lower())), ensure_ascii=False, indent=4) + '\n')

src = json.loads((lang / 'source/regional.json').read_text())
src.update({
    'Shipment :awb': ['ਸ਼ਿਪਮੈਂਟ :awb', 'शिपमेंट :awb', 'શિપમેન્ટ :awb'],
    'Shipped by': ['ਭੇਜਣ ਵਾਲਾ', 'पाठवणारा', 'મોકલનાર'],
    'Powered by': ['ਸੇਵਾ', 'सेवा', 'સેવા'],
    'Tracking history': ['ਟਰੈਕਿੰਗ ਇਤਿਹਾਸ', 'ट्रॅकिंग इतिहास', 'ટ્રેકિંગ ઇતિહાસ'],
    'Track': ['ਟਰੈਕ', 'ट्रॅक', 'ટ્રેક'],
})
(lang / 'source/regional.json').write_text(json.dumps(src, ensure_ascii=False, indent=4) + '\n')
print('ok')
