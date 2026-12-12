# Content guide for the marketing team (admin panel)

Sign in at `/admin`. Everything on the website comes from the **Website content** and **Network & fleet** menus.

- **Languages:** every content form has tabs: English, हिन्दी, ਪੰਜਾਬੀ, मराठी, ગુજરાતી. English is required; an empty
  tab shows English on that language's page. Write driver job posts in all five languages.
- **Services / Industries:** title, tagline, summary (used on cards and Google), page body, features, headline
  numbers (max 4) and FAQs (shown on the page and as Google FAQ results).
- **Case studies:** keep the client anonymous ("Top-10 generics manufacturer") unless you have written permission.
  Results are before → after pairs; the first one is shown on the home page.
- **Branches:** each branch is a local-SEO page. Use the exact address and phone from the Google Business Profile.
  Get latitude/longitude from Google Maps (right-click → copy the coordinates).
- **Site settings & numbers:** headline numbers such as `stat_pincodes` = `{"value": "19,000+", "label": "pincodes served"}`;
  `announcement` is the top bar; `hero_captions` are the texts over the 3D film (from/to = scroll position 0–1).
- **Photos:** put a JPG named like the image key (e.g. `fleet-front.jpg`) in `assets/stock/`, run
  `python3 tools/web_images.py`, and it replaces the render everywhere. New names appear in the image picker.
- **Legal pages:** bump the *version* of the privacy notice when its meaning changes; new consents store the new version.
- **Leads:** Sales → Leads. "Hot" leads score 65+. Assign an owner, move the status along the pipeline; the dashboard
  shows which sources and landing pages bring leads.
- **Interface text** (buttons, form labels) lives in `baaz-platform/lang/*.json` and is changed by a developer.
