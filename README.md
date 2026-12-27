# Yoctobe Consent

A light WordPress cookie banner that asks once.

- **Videos wait for consent, everywhere.** Embeds in posts, in popups that open later, and in sliders all show one message with one button. After a yes, on the banner or on a video, nobody is asked again.
- **Trackers wait too**: Google Analytics, Meta, LinkedIn, TikTok, Hotjar, Clarity and others, plus your own rules.
- **Google Consent Mode v2**, WP Consent API, Site Kit, WooCommerce order attribution.
- **Works with page caches** (LiteSpeed Cache, WP Super Cache, WP Fastest Cache, WP Rocket, Cloudflare): the page is the same for every visitor.
- **Polylang and WPML**: texts per language. English and French are built in.
- **Consent log without personal data**: time, choice and a random number, kept 13 months.
- Small: about 3 KB in the head and 1 KB for the banner, compressed. No jQuery, no outside service.

Settings are under **Settings > Cookie banner**. Shortcodes: `[yoctobe_cookie_settings]` (link that reopens the banner) and `[yoctobe_cookie_policy]` (cookie list and current choice).

## Moving from Kansleri Cookie Consent

Activate this plugin, then deactivate Kansleri. Texts, colours, the cookie list and the choices visitors already made are kept. The `[kncc_…]` shortcodes keep working.

## Releasing

Sites check `main` once an hour and install a higher version by themselves. **Whatever is on `main` goes live.**

1. Change the code in `assets/*.js`, then rebuild: `npx terser assets/guard.js -c -m -o assets/guard.min.js` and the same for `consent.js`.
2. Raise the version in `yoctobe-consent.php`, in both places.
3. Push to `main`. To skip the wait, open `/wp-json/ycc/v1/update` on a site.

## Licence

GPLv2 or later. The banner's class names and proportions come from [Kansleri Cookie Consent](https://wordpress.org/plugins/kansleri-cookie-consent/) by Kansleri.fi, also GPLv2 or later. The code is a new implementation.
