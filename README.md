# Taza Makani Lookup & Dubai Rent Cheques (WordPress Plugin)

Offline WordPress plugin providing two Dubai utility widgets as Gutenberg blocks, shortcodes, and stateless REST API routes — with zero external HTTP calls, zero API keys, and zero telemetry.

## Included Tools

- **`[taza_makani_lookup]`** — Offline 10-digit Dubai Makani code decoder/encoder (Krueger Transverse Mercator UTM Zone 40R / MGRS with mainland Dubai `CN` vs Hatta `DN` collision disambiguation and Western/Eastern Arabic digit support).
- **`[taza_dubai_rent_cheques]`** — Dubai rental cheque and upfront "cash before keys" calculator using published DLD Ejari, DEWA, and Dubai Municipality schedules.
- **REST API** — `/wp-json/taza-makani/v1/decode` and `/wp-json/taza-makani/v1/encode`.

See [readme.txt](readme.txt) for full WordPress.org documentation, installation instructions, and FAQ.

## Open Data & Links

- [Taza Open Data Portal](https://taza.ae/open-data/)
- [Taza Dubai Property Map](https://taza.ae/)
- [Canonical Makani Specification](https://github.com/taza-ae/makani)

## License

GPL-2.0-or-later — Copyright (c) 2026 Taza (<info@taza.ae>).
