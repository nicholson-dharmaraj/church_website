# New Life Fellowship Karwar

Three-page responsive static website: Home (`index.html`), Who We Are (`who-we-are.html`), and Contact (`contact.html`). Built with semantic HTML, CSS and small vanilla JavaScript; no build step or package dependencies. Relative links support subdirectory hosting, including GitHub Pages.

## Preview

Run `python3 -m http.server 8000` in this directory and open http://localhost:8000. Publish this directory on any static host. Pushing the code does not itself configure or publish hosting.

## Before launch

- Confirm Hindi/English service time. The old Home page says 8:30–10:00 AM; Contact says 9:00–10:30 AM. The new site intentionally says “Morning service” until confirmed.
- Reconfirm Kannada/Konkani 10:30 AM–12:00 PM from the old site.
- Supply official NLF logo and exact brand red. Current text wordmark is a temporary treatment; accent is #c62835.
- Supply church photos. The current Bible image is illustrative stock, not a photo of NLF Karwar.
- Supply public phone/WhatsApp, email and verified social URLs. No invented details or Wix social links are included.
- Configure a secure form receiver and privacy/retention wording before adding a contact/prayer form. The current Contact page deliberately provides directions and in-person connection instead of a nonfunctional form. No visitor data is collected.
- Confirm exact map pin; current directions link searches the published church address.
- Confirm 2027 theme; none has been assumed.
- Supply full doctrinal statements if desired. Only the Statement of Faith introduction was available on the old About page; no doctrine has been invented. Godly Character had no explanatory text.
- Add production canonical URLs, sitemap and social preview URL after choosing the hosting domain.

## Content and design

Church copy adapted from https://nicholsonlevi.wixsite.com/nlfkarwar and its `/about` and `/contact` pages. All five commitments and six values are retained on Who We Are. Participation advisory is retained in each footer. Design inspired by the user-selected https://gracevora.framer.website/ with a red, black and off-white palette and original implementation.

Illustrative Bible photograph: https://images.unsplash.com/photo-1504052434569-70ad5836ab65 (stored locally). Google Fonts supplies DM Sans and Manrope with local sans-serif fallbacks. Replace with church-owned imagery before final launch if preferred.

## Checks

Run `node --check script.js` for JavaScript syntax. Browser QA should cover all three pages, desktop/mobile navigation, keyboard focus, Contact disclosures, directions and all internal anchors. No backend or form service is required for this version.
