# Changelog

All notable changes to the Quiet Metrics WordPress plugin are documented here.
Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versioning: [SemVer](https://semver.org).

## [0.8.1] - 2026-12-10

### Changed
- The settings screen and the plugin listing now say which mode to pick: script is the recommended mode and stays the default; server mode and *Both* are labelled advanced. Each mode states its cost: an ad blocker can stop script mode; server mode also counts bots that do not run JavaScript, which can inflate the figures of a site that bots visit a lot.
- No behaviour change: nothing is sent differently, and updating does not change the mode of a site that is already configured.
- Embeds tracker 0.6.0 and PHP client 0.8.0. The plugin does not offer render proof: nothing changes for WordPress sites.

## [0.8.0] - 2026-12-09

### Changed
- **Script mode now measures.** The local `qm.js` sends visits from the visitor's browser straight to `{service}/api/v1/collect`, as a manual installation does, so the service sees the visitor's own IP and browser with no signature. The relay through the site's REST route (`/wp-json/quiet-metrics/v1/collect`), which never sent anything because it could not be signed, is removed, along with the admin notice that said script mode was unavailable. An ad blocker can stop script mode; server mode is unaffected. If the site sets a Content-Security-Policy, add the service address to `connect-src`.
- *Both* mode is now real, and a page view can count twice there: the service keeps one only when the browser and server hits arrive less than 2 seconds apart with the same IP (secret key filled in, no proxy or CDN in front of the server). The settings and documentation now recommend a single mode.

### Added
- **Events declared in the HTML** (embedded tracker 0.5.0, script mode): `data-qm-event="Name"` on an element counts a click on it, and on a `<form>` counts a submission attempt, without reading any field name or value. Properties come from the element's `data-qm-event-<key>` attributes.

## [0.7.0] - 2026-10-26

### Changed
- **Breaking: PHP 8.3 minimum** (versions below are no longer security-supported: PHP 8.1 since 31 December 2025, PHP 8.2 from 31 December 2026). `Requires PHP: 8.3` in the plugin header and `readme.txt`: WordPress marks the update as incompatible and refuses activation on an older PHP. A copy uploaded by hand, or updated outside WordPress, stays inactive there and shows an admin notice instead of breaking the site.
- Embedded PHP client updated to 0.7.0.

### Added
- **Dashboard widget**: daily visitors (summed), page views and sessions over the last 30 days with their change on the previous period, a visitors trend, the five most viewed pages, and a link to Quiet Metrics. Shown to users with `manage_options`, filterable through `quiet_metrics_dashboard_capability`.
- **Read token** setting, in its own option `quiet_metrics_read_token` (not autoloaded), separate from the collection keys. The field is masked and never prints the saved token; leaving it empty keeps it, a checkbox deletes it. Calls go through `wp_remote_get()` with a five-second timeout, and responses are cached ten minutes in a transient whose name is a hash. Uninstall deletes the option and the widget transients.
- The widget tells an invalid or expired token (401) from a refusal (403: the read API requires the Pro or Agency plan or an ongoing trial, and the token must cover the site). It only sends the token over https (localhost excepted), never follows a redirect, keeps a failure one minute so a down service does not slow every dashboard load, and treats a malformed response as unavailable.

## [0.6.0] - 2026-09-28

### Added
- **SEO crawl.** Defining `QUIET_METRICS_SEO_CRAWL` as `true` in `wp-config.php`, or setting the environment variable of the same name, makes the plugin serve the site ownership proof the Quiet Metrics SEO tab requires before crawling, at `/.well-known/quietmetrics.json`, answered on `init` before WordPress parses the request. It needs the public and secret keys in the settings. Off by default: nothing is served and WordPress handles the URL as usual. The constant wins over the environment variable.

### Changed
- Embedded PHP client updated to 0.6.0 (`seo_crawl` option, `siteVerificationDocument()`, `serveSiteVerification()`).

## [0.5.0] - 2026-09-24

### Changed
- Embedded PHP client updated to 0.5.0, with its new `Tracker` interface (`includes/Tracker.php`, loaded before the client). Server mode now sends only what Quiet Metrics reads: the page address reduced to its origin, its path and its campaign parameters, and the referrer reduced to its origin.
- Embedded tracker updated to 0.4.0: script mode applies the same rule, and outbound link and download events no longer carry the link's query string.

## [0.4.0] - 2026-09-15

### Documentation
- Platform 1.8.0 now lists the top ten paths reported by events named `404`, with counts and previous-period changes. The dashboard uses the event URL's normalized path, dashboard filters and retained history; enabling tracking does not reconstruct older errors. The collection diagnostic keeps rejection and quota counts visible when collapsed.

### Fixed
- Automatic server tracking excludes non-GET requests, announced prefetches, redirects, empty responses, non-HTML content and attachments. Rendered HTML/XHTML 4xx/5xx error pages count as pageviews.

### Added
- Optional “Pages introuvables” setting: records a `404` event alongside the pageview in server mode. Disabled by default; each additional event consumes quota. Do not also enable JavaScript `data-404` on the same page.

### Changed
- Embedded PHP client updated to 0.4.0. The script relay remains unavailable; this release does not enable it.

## [0.3.0] - 2026-08-28

### Added
- **Visit continuity cookie.** The visitor fingerprint is recomputed on every hit from the subscriber network and the browser. When that network changes MID-VISIT (switching from mobile data to wifi), the fingerprint changes and the same person was counted as two unique visitors on the same day. `qm_visit` closes that: a first-party cookie of the tracked site, value `1`, sliding ten-minute window refreshed on each hit (`path=/`, `samesite=lax`, `secure` over https). It holds no identifier, its value being the same for everyone, and it is never set for someone who has opted out. Only its presence travels, as the `c` boolean of the payload.

### Changed
- The visit window is opened on `template_redirect`, before any output, and its previous state is carried to the hit sent on `shutdown`.
- `QUIET_METRICS_VERSION` had stayed at `0.1.1` while the plugin header announced `0.2.0`. That constant is the cache-busting key of `assets/qm.js`: browsers kept serving the tracker they already had. The three declarations now agree and a test holds them together.

## [0.2.0] - 2026-08-28

Full pre-publication review pending (the core PHP SDK and the Laravel bridge already went through theirs); the embedded tracker copy must be resynchronised with its source as part of it.

### Added
- Opt-out marker: a visitor loading any page of the site with `?qm_ignore=1` stops being counted, and `?qm_ignore=0` puts them back into measurement. The marker is a first-party `qm_ignore` cookie of the site (`path=/`, `samesite=lax`, `secure` over https, five years), doubled in `localStorage` by the embedded tracker; it holds no identifier, is never transmitted to Quiet Metrics, and exists only to stop measurement. One visit covers all three collection modes, script, server, or both. It does not replace the excluded roles and paths: those belong to the administrator, this one belongs to the visitor.

### Changed
- The published promise is now "no identification or tracking cookies" rather than "cookie-free". Nothing is stored on the visitor's device in order to measure them; the one exception is the opt-out marker, which they store themselves and which is exempt from consent as an expression of refusal.

## [0.1.1] - 2026-08-27

Artwork only. The plugin code is unchanged since 0.1.0.

### Changed
- Banner redrawn to the current brand, and its tagline now states what the plugin actually offers: server-side, first-party script, or both.
- Directory assets regenerated (`banner-1544x500`, `banner-772x250`, icons). The icon now uses the brand seal, the Q in reserve on a filled square, instead of the bare mark whose tail disappears at icon sizes.

### Fixed
- `readme.txt` announced its first release as `= 1.0.0 =` while the plugin header and the stable tag both said `0.1.0`.

## [0.1.0] - 2026-07-24

First tagged snapshot (private beta).

### Added
- Three collection modes: first-party script (local `qm.js` relayed through the site's own REST route), unblockable server-side tracking (decision on `template_redirect`, send on `shutdown`), or both.
- Settings page (single `quiet_metrics_settings` option): keys, service URL, mode, excluded roles and paths; `quiet_metrics_event()` and `quiet_metrics_client()` helpers; clean uninstall, multisite included.
- wordpress.org directory assets in `.wordpress-org/` (banners 1544x500 and 772x250, icons 256 and 128).

### Fixed
- Default service URL now `https://quietmetrics.dev` (embedded SDK default endpoint aligned too).
