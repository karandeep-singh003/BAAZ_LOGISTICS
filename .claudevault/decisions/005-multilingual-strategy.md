# [005] — English + full Hindi; Punjabi/Marathi/Gujarati UI first

parent:: [[context]]
date:: 2026-12-12
status:: accepted

## Context
The client required Hindi and regional languages. The user chose Punjabi, Marathi and Gujarati.
See [[context#Stack]] for project background.

## Research that informed this
- none

## Decision
Locale-prefixed URLs (/hi, /pa, /mr, /gu) with hreflang. UI strings live in lang/*.json: Hindi has 839, pa/mr/gu have 327 each, generated from `lang/source/regional.json` by `tools/build_lang.py`. Content is translatable JSON, written in EN and HI. Driver careers content exists in all five languages.

## Update 2026-12-13
All new public, customer-portal and driver strings translated: Hindi gained 175 strings and pa/mr/gu went to 990 each. The driver portal uses the driver's locale with a switcher; the sales and marketing portals and the admin stay English. Seeded long-form content (features, FAQs, case studies) is still English in pa/mr/gu.

## Consequences
Open gap: pa/mr/gu pages still show long content (features, summaries, FAQs, case studies) in English, and case-study result labels and client_alias are not translatable even in Hindi. This is the next task.

## Related decisions
- [[decisions/002-laravel-platform-stack]]

## Session
- [[logs/2026-12-12]]
