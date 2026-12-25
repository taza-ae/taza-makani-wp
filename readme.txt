=== Taza Makani Lookup & Dubai Rent Cheques ===
Contributors: tazaae
Tags: dubai, uae, makani, coordinates, rent calculator
Requires at least: 6.2
Tested up to: 6.7
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Offline Dubai 10-digit Makani coordinate lookup and Dubai rental cheque move-in cost calculator — shortcodes, Gutenberg blocks, zero external calls.

== Description ==

**Taza Makani Lookup & Dubai Rent Cheques** adds two 100% offline Dubai utility widgets (shortcodes and Gutenberg blocks) to any WordPress site — without API keys, external HTTP requests, or user tracking.

### 1. Offline Dubai Makani Decoder (`[taza_makani_lookup]`)

Every building entrance in Dubai carries a 10-digit Makani plate (for example `26132 87899` or `30032 95320`). This plugin converts Makani numbers to WGS 84 latitude/longitude and full MGRS Zone 40R references locally in pure PHP using the Krueger Transverse Mercator series (sub-millimetre projection accuracy).

* Supports Western (`30032 95320`) and Eastern Arabic (`٣٠٠٣٢ ٩٥٣٢٠`) digits, hyphens, and `Makani No.` / `مكاني` prefixes.
* Automatically detects the ~100 km MGRS square overlap between mainland Dubai (`CN`) and Hatta (`DN`) and displays both readings.
* Exposes stateless REST API routes at `/wp-json/taza-makani/v1/decode` and `/wp-json/taza-makani/v1/encode`.

### 2. Dubai Rental Cheque & Move-In Cash Calculator (`[taza_dubai_rent_cheques]`)

Helps tenants and landlords estimate upfront "cash before keys" requirements in Dubai using official Dubai Land Department (Ejari), DEWA, and Dubai Municipality fee schedules:

* First rent cheque and remaining cheque schedule (1, 2, 4, 6, or 12 cheques).
* Refundable security deposit (5% unfurnished or 10% furnished) and DEWA deposit (AED 2,000 flat / AED 4,000 villa).
* Ejari registration (AED 177.75 online via Dubai REST or AED 220 at a Trustee centre), DEWA activation (AED 155 / AED 330), optional broker fee (5% + 5% VAT), and monthly 5% Dubai Municipality housing fee estimate.

### Privacy & Compliance

* **Zero telemetry:** no phone-home requests, no analytics, no external scripts or fonts.
* **No unsolicited links:** optional attribution (`show_credit="yes"`) is disabled by default.

### Open Data & Documentation

Maintained by [Taza Open Data](https://taza.ae/open-data/) based on the open-source [makani](https://github.com/taza-ae/makani) specification.

== Installation ==

1. Upload the `taza-makani-wp` folder to `/wp-content/plugins/` or install via the WordPress Plugins screen.
2. Activate the plugin through the **Plugins** menu.
3. Insert the **Dubai Makani Lookup** or **Dubai Rent Cheques Calculator** Gutenberg block, or use `[taza_makani_lookup]` and `[taza_dubai_rent_cheques]` in any post or page.

== Frequently Asked Questions ==

= Does this plugin make external API calls or send visitor data anywhere? =

No. All MGRS Zone 40R coordinate conversions and Dubai rental cheque calculations run entirely on your WordPress server in PHP.

= How does it handle Hatta Makani numbers? =

Because a 10-digit Makani code omits the 2-letter 100 km MGRS square prefix, codes in Hatta (`DN`) can overlap inland Dubai (`CN`) 100 km west. The plugin checks both coarse polygons and clearly displays both coordinates whenever a collision occurs.

= Can I hide or show the attribution link? =

Attribution is disabled by default (`show_credit="no"`). Site owners who wish to credit the open data catalog may opt in via the block sidebar toggle or `show_credit="yes"`.

== Screenshots ==

1. Offline `[taza_makani_lookup]` block decoding a 10-digit Makani number to WGS 84 and MGRS 40R.
2. `[taza_dubai_rent_cheques]` calculator breaking down upfront move-in cash and post-dated cheques.

== Changelog ==

= 1.0.0 =
* Initial release with offline Krueger UTM 40R Makani decoder/encoder, Hatta collision detection, Dubai rent cheques calculator, Gutenberg blocks, and REST API endpoints.
