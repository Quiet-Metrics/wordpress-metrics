# Quiet Metrics for WordPress

![Quiet Metrics: WordPress plugin](art/banner.png)

> 🇫🇷 [Version française](README.fr.md)

Official WordPress plugin for Quiet Metrics (QuietSystems): audience measurement with no identification or tracking cookies, a lightweight script in the browser by default, server-side sending as an advanced option. No Composer dependency for the end user: the PHP SDK and the JS tracker are embedded.

## Installation

Manual installation (developers, agencies):

```bash
cp -R packages/wordpress-plugin /path/to/site/wp-content/plugins/quiet-metrics
```

Then:

1. Activate "Quiet Metrics" in Plugins.
2. Open Settings > Quiet Metrics and paste the site's public key (`qm_pub_...`).
3. Leave the collection mode on `script`, the default.

No `composer install`: `includes/Client.php` and `includes/Tracker.php` are embedded copies of the core SDK ([php-metrics](https://github.com/Quiet-Metrics/php-metrics)) and `assets/qm.js` a copy of the tracker ([tracker-js](https://github.com/Quiet-Metrics/tracker-js)).

## Configuration

Everything lives in Settings > Quiet Metrics (single `quiet_metrics_settings` option):

| Setting | Default | Role |
|---|---|---|
| Site public key | empty | identifies the site (`qm_pub_...`); nothing is sent without it |
| Secret key | empty | signed server mode (HMAC): the visitor's IP, User-Agent and timestamp are trusted |
| Service URL | `https://quietmetrics.dev` | Quiet Metrics instance receiving hits on `/api/v1/collect` |
| Collection mode | script | `script`, `server` or `both` |
| Excluded roles | administrator, editor | logged-in users never counted (both modes) |
| Excluded paths | empty | URL prefixes, one per line (e.g. `/staging`) |

## Usage

### Script mode (default)

The plugin enqueues the local copy `assets/qm.js` with `defer` and the `data-site` and `data-endpoint` attributes. The `data-endpoint` points to `{service}/api/v1/collect`: the visitor's browser sends straight to the service, which therefore sees the visitor's own IP and browser, with no signature needed. An ad blocker can stop it. If the site sets a Content-Security-Policy, add the service address to `connect-src`.

Events declared in the HTML: `data-qm-event="Name"` on an element counts a click on it, on a `<form>` counts a submission, without reading any field. Properties come from `data-qm-event-<key>` attributes.

Custom event in the browser (built-in queue, callable before the script loads):

```html
<script>
  qm('signup', { plan: 'pro' });
</script>
```

### Server mode (advanced option)

Every page view from a non-excluded visitor is sent by PHP: decision on `template_redirect`, sending on `shutdown` through the embedded SDK (fire-and-forget socket, 400 ms cURL fallback, silent errors). Zero JavaScript, nothing to block browser-side. Its cost: it counts every page served, including to bots that do not run JavaScript. Our filters remove some of them, not all: on a site that bots visit a lot, the figures can be inflated, sometimes heavily.

Custom event in PHP, from a theme or a plugin:

```php
add_action( 'woocommerce_thankyou', function ( $order_id ) {
    quiet_metrics_event( 'purchase', array( 'order' => $order_id ) );
} );
```

The embedded SDK remains directly usable for advanced options (same signatures as `quiet-metrics/php-metrics`):

```php
$client = quiet_metrics_client(); // \QuietMetrics\Client|null
if ( $client !== null ) {
    $client->pageview( array( 'url' => 'https://mysite.com/virtual-page' ) );
}
```

## Opting out of measurement

A visitor can ask to stop being counted, with no account and without writing to anyone: they visit a page of your site with `?qm_ignore=1`, and `?qm_ignore=0` puts them back into measurement.

```
https://mysite.com/?qm_ignore=1     stop being counted
https://mysite.com/?qm_ignore=0     be counted again
```

The marker is a **first-party cookie of your own site**, named `qm_ignore` with the value `1` (`path=/`, `samesite=lax`, `secure` over https, five years). The plugin takes care of it, with no setting to touch: it stores or clears the marker, and nothing is sent while it is there.

It holds no identifier (its value is the same for everyone), it is never transmitted to Quiet Metrics, and it exists only to stop measurement: it is an opt-out marker, not a tracker. The JS tracker additionally writes the same value to `localStorage`, but a server-side SDK only ever reads the cookie: one visit therefore covers all three collection modes of the plugin: script, server, or both.

This does not replace the excluded roles and paths in the settings: those belong to the site administrator, the marker belongs to the visitor.

## Visit continuity

When the visitor fingerprint changes mid-visit (4G, then wifi), the same person would otherwise be counted as two unique visitors on the same day. A second **first-party cookie of your own site** closes that gap: `qm_visit`, value `1` (`path=/`, `samesite=lax`, `secure` over https), on a sliding ten-minute window pushed back by every measured hit. Each hit reports whether it was already there as the `c` key of the payload.

Its value is a constant, the same for everyone, so it identifies nobody: it only says that a visit is already under way in this browser. It is never written to someone who has set the opt-out marker, and never written when nothing is measured. The plugin takes care of it with no setting to touch, in server mode as in script mode.

Note for cached sites: a measured response now carries a `Set-Cookie` header, which some reverse proxies and CDNs treat as a reason not to store the response.

## SEO crawl

The SEO tab of Quiet Metrics only crawls a site that proves it belongs to the account that declared it. With the public and secret keys filled in the settings, turn the crawl on and the plugin serves that proof automatically at `/.well-known/quietmetrics.json`, either in `wp-config.php`:

```php
define( 'QUIET_METRICS_SEO_CRAWL', true );
```

or through the server environment: `QUIET_METRICS_SEO_CRAWL=true`. The constant wins when both exist. The document is `{"site_verification":["<token>"]}`, where the token is an HMAC-SHA256 computed with the **secret** key (never the key itself; the public key would not do, since it can be read in your pages' HTML).

It is answered early, on `init`, to `GET` and `HEAD` on that exact path only, with `Content-Type: application/json` and `Cache-Control: no-store`. Off by default: without the constant or the variable, or without a secret key, the plugin serves nothing there, WordPress handles the URL as usual, and no crawl happens. The switch lives outside the admin screens on purpose: exposing the proof is the host's decision, not an editorial one. A web server rule that blocks paths starting with a dot must let `/.well-known/` through.

## Dashboard widget (0.7.0)

With a read token, the plugin shows the site's figures in the WordPress dashboard: daily visitors (summed), page views and sessions over the last 30 days with their change on the previous period, a visitors trend, the five most viewed pages, and a link to Quiet Metrics.

The read API, and so the widget, is reserved for the Pro and Agency plans and ongoing trials: on another plan, the widget says that access was refused.

1. In Quiet Metrics, **Dashboard → API tokens**, create a token restricted to this site. It only reads statistics and is separate from the collection keys.
2. Paste it in Settings > Quiet Metrics > "Jeton de lecture". The field is masked and never prints the saved token: leave it empty to keep it, or tick the box to delete it.

The token lives in its own option, `quiet_metrics_read_token`, not autoloaded, and is only sent server side to the configured service URL (`wp_remote_get()`, five-second timeout). Responses are kept ten minutes in a transient whose name is a hash. A previous value that is `null` or zero reads "Pas de comparaison", never a drop; a refused token or an unreachable service shows a neutral message. The widget is shown to users with `manage_options`; change it with the `quiet_metrics_dashboard_capability` filter.

## How it works

- Ignored in server mode: admin, AJAX, cron, REST, XML-RPC requests, previews, feeds, robots, excluded roles and excluded paths. In script mode, excluded roles never receive the script and excluded paths are passed to the tracker via `data-exclude`.
- With the secret key, the SDK signs every hit: `X-QM-Timestamp` and `X-QM-Signature` headers (HMAC SHA-256 of `{timestamp}.{body}`), per the monorepo spec `docs/05-api-et-sdk.md`.
- Uninstalling (`uninstall.php`) removes the `quiet_metrics_settings` option, multisite included. The plugin creates no table.

## wordpress.org directory assets

The [`.wordpress-org/`](.wordpress-org/) folder holds the visuals in the plugin directory's official formats, ready for the SVN `assets/` folder at submission time: `banner-1544x500.png` (retina), `banner-772x250.png`, `icon-256x256.png`, `icon-128x128.png` (source `icon.svg`).

## License

GPLv2 or later (a wordpress.org directory requirement). The embedded SDK comes from the `quiet-metrics/php-metrics` package, published under the MIT license, GPL-compatible.

A [QuietSystems](https://quietsystems.dev) plugin for [Quiet Metrics](https://quietmetrics.dev).

## Pageviews and errors (0.4.0)

Automatic pageviews are HTML/XHTML documents rendered in response to a `GET`, including 404/500 errors. Redirects, empty responses (204/205), PDFs, JSON and attachments are excluded, along with AJAX, announced prefetches and opted-out visitors.

From version **0.4.0**, `Pages introuvables` also emits a `404` event with the page path. This option is off by default: each additional event consumes quota. Enable it server-side or through the script’s `data-404` on a given page to avoid duplicate events. Server tracking cannot see pages served by a cache that bypasses PHP.
