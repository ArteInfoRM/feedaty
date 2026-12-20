# Feedaty 9.1.0 for PrestaShop 8.x and 9.x (9.0 to 9.2)

This is an independently modified edition of the Feedaty reviews module, maintained by Tecnoacquisti.com®. We based it on the **Feedaty.com 8.3.12** code we examined. Version 9.1.0 continues our 8.5.0 release line. Feedaty.com maintains its own releases. We have not tested migration from the official 9.0.5 package.

> **Review official updates before installing them.** Both editions use the technical name `feedaty`. Installing another package over this one can replace the outage handling and stop queued orders from reaching Feedaty. The warning in Module Manager does not block updates.

**Deployment requires a scheduled task.** Set up the [order worker](#installation-and-upgrades) for every enabled shop. Without it, order notifications remain queued.

## Why we changed the module

On one production shop, external monitoring reported timeouts for about 41 minutes. The monitor gave up after 30 seconds without receiving a byte. Apache eventually recorded HTTP 200 for many of those requests. From the order in which requests finished, we could establish that some had already taken close to a minute. Seven catalogue requests ended in HTTP 504 after approximately three minutes. A second shop on the same host continued answering its monitor normally.

We also found invalid review cache entries, including responses containing “Bad Gateway”. This was separate evidence that the cache could store upstream error pages. It does not establish that the same errors caused the entire incident.

The diagnostic cache was refreshed seconds before monitoring recovered. In the 8.3.12 code, fetching widget definitions calls `sendPluginInfo()` even when those definitions are cached. Once the separate diagnostic cache expires, the rendering request can wait up to 60 seconds for an external POST. If it fails, later visitors can trigger the same wait. That timing made diagnostics a plausible contributor. We had no per-call trace to confirm the root cause or identify which external system was unavailable.

The following findings apply to the **8.3.12 implementation we inspected**. We also reviewed the widget cache and refresh behaviour in the 9.0.5 archive when preparing this update.

## What changed and why

### Keep storefront requests short

| Behaviour observed in 8.3.12 | Behaviour in this edition |
| --- | --- |
| The widget list request could wait 60 seconds. Individual product review requests could wait three seconds. | Connections have a one-second limit. Each server-side widget or rating request has a two-second total limit. |
| The module normally retained data for 24 hours. Expiry cleanup and opening the settings page could discard the last usable copy. | A valid response stays fresh for 36 hours. If refreshing fails, the module may reuse it for up to seven days **from the original fetch**. Opening settings preserves it. |
| Some paths accepted a response based on its length. An HTML gateway error could replace product data. | The client requires HTTP 200, decodable JSON and the expected fields. A failed refresh leaves the previous entry untouched. |
| Concurrent requests could repeat the same slow operation. | A non-blocking database lock limits simultaneous refreshes. Connection errors, rate limits and server errors pause that request category for 15 minutes. Other invalid responses pause the affected key. |

When no usable copy exists, review content may be absent. The timeouts apply per outbound call. They do not guarantee a maximum page load time. When widgets are allowed, the browser downloads the Feedaty SDK separately. A failure there can leave an interactive widget unavailable even when the shop responds normally.

### Refreshing widgets, ratings and reviews

For 36 hours, requests use the validated database response. The module also shares the widget list across hooks during a single page request. The list is scoped to the current shop and merchant. No new cache directory or permanent widget file is required.

Between 36 hours and seven days from the original fetch, the storefront serves the last usable response and requests a background refresh. The existing [order worker](#installation-and-upgrades) handles up to five refreshes per run after processing orders. Duplicate requests share a pending entry. The worker's `--check` mode skips refreshes. If a refresh has been pending for five minutes, the next request can retry synchronously under the same lock and timeout limits. Check the worker schedule if this happens frequently.

A first request or an entry older than seven days can require a synchronous fetch. During a cooldown the module skips the remote call. A failed refresh never extends the original seven-day limit.

In the module settings, **Refresh widget list** requests current definitions for the saved merchant account. Save account changes first. This action bypasses the widget cooldown, respects the refresh lock and preserves the previous list on failure. It does not submit settings, send diagnostics or clear ratings and reviews.

### External media consent

**Respect external media consent** defaults to **Yes**, including on upgrade. When Art Cookie Choices Pro is active in the current shop, enable its external media category. The module uses the existing media preference, including a valid saved choice. Review the category description and consent version before deployment.

- With no choice, a refusal, or an unavailable media signal, the module keeps widgets inactive. Analytics consent alone does not activate them.
- With media consent, the local loader creates widgets from selected attributes and loads the external SDK once on pages containing widgets. Requests to the provider expose the visitor's network address. SDK availability and cookie behaviour depend on the provider.
- Withdrawing consent after loading the SDK reopens the page to stop its scripts. Unsaved form entries may be lost. This cannot undo previous requests or erase third-party cookies.
- With the banner module disabled or absent, or the option set to **No**, the standard widget path loads independently of that preference.

This setting covers browser widgets generated by this module. Local ratings, review text, server-side API calls and order delivery remain independent. Check theme overrides, tag managers and any separately embedded widgets. Clear page and asset caches after changing the integration and verify network requests in a fresh browser session.

### Keep the order API out of checkout

In the inspected version, order hooks performed authentication and submission inline. Both order POSTs allowed 60 seconds each, and the OAuth calls had no explicit total timeout. This made checkout and order status changes depend on external response times.

The modified hooks save identifiers locally. A CLI worker reads the order in its shop context and submits it separately. Each OAuth call has a three-second limit and each order POST has a five-second limit. A unique order and event key suppresses duplicate hook deliveries.

An authentication failure or a confirmed failure to connect can be retried after 15 minutes. A timeout after a POST is different. Feedaty may already have processed the order. The worker marks ambiguous outcomes for review to avoid sending another invitation unnecessarily. Operators must reconcile these entries.

### Protect credentials and customer data

- The diagnostic payload included the merchant secret, shop details and configuration. It used an HTTP URL. We disabled automatic and manual diagnostic uploads. We found no evidence that a third party intercepted the data.
- The OAuth and order endpoints also used HTTP URLs. Orders include customer email addresses. The modified client connects directly over HTTPS, verifies the certificate and host, and disables redirects. This also addresses disabled certificate checks on some widget requests.
- The original settings form displayed the stored secret. This edition masks it. Merchants upgrading from the inspected version should review credential exposure and arrange rotation with Feedaty.
- The export function previously wrote customer CSVs to the module directory. This edition streams the download without leaving a named export there. **Check for old exports separately.** An upgrade does not remove existing files or copies in backups.

## Compatibility and scope

Feedaty 9.1.0 supports **PrestaShop 8.x and 9.x (9.0 through 9.2)**. The declared minimum is 8.0. The upper bound of 9.2.999 includes patches in the 9.2 series. PrestaShop 9.3 and later are outside this release's scope.

| PrestaShop | PHP | Local verification |
| --- | --- | --- |
| 8.2.5 | 8.1.34 | Native module upgrade from 8.5.0 |
| 9.0.3 | 8.4.27 | Upgrade from 8.5.0, two shops |
| 9.1.0 | 9.1.02 | Upgrade from 8.5.0, one shop |
| 9.2.1 | 9.1.02 | Upgrade from 8.5.0, two shops |

We tested the module files in isolated copies of the shops. Checks covered 18 registered hooks, settings, review counts, store widgets, cached ratings, fallback data, duplicate order events and the worker in check mode. Chromium tests used the banner code and a simulated SDK. Other patch versions and combinations of PHP and PrestaShop were not tested.

Use a PHP version compatible with your shop, with cURL, a working CA trust store, DOM for consent-controlled widgets, JSON and database support for InnoDB and named locks. Use the same PHP environment for the scheduled task.

We exercised the configuration screens and used simulated API responses with MariaDB to test cache expiry, HTTP 502/503/504 responses, concurrency, retries and duplicate suppression. Installation and upgrade from the final ZIP and authenticated delivery to a live merchant account still require verification.

## Installation and upgrades

1. Back up files and database. Check for an existing Feedaty cron job, pending orders, local overrides and historical CSV exports. Keep exports outside the web root.
2. Install this edition or upgrade the existing module through PrestaShop. Both paths create the prefixed `feedaty_responses` and `feedaty_delivery` tables if absent. Existing queue rows are retained. The official legacy cache is not imported. Previously patched installations keep their response cache.
3. Configure the merchant account in the correct shop context. Re-enter the secret when switching accounts. Resolve pending deliveries before changing credentials to another account.
4. Configure one CLI worker per enabled shop. Use the shop's PHP binary and filesystem user. From the shop root, replace `1` with the actual shop ID.

```sh
php modules/feedaty/bin/worker.php --check 1
```

The check verifies the module and database access without sending orders. Schedule the following command every minute with absolute paths adapted to the installation. Replace any previous external Feedaty worker. Avoid running two schedules for the same shop.

```sh
php /path/to/shop/modules/feedaty/bin/worker.php --run 1
```

**Orders remain queued until the worker runs.** Verify receipt of a controlled order in Feedaty after deployment. Monitor worker failures and examine queue counts grouped by status and reason. Verify the shop and order in Feedaty before resolving a `review` record. Never replay an uncertain submission blindly. Stop the worker before uninstalling or reverting. The two added tables survive uninstall to preserve pending jobs and duplicate protection. Review retention and reconcile the queue before removing them.

## Maintenance and reporting

Before upgrading, compare the proposed package with [the web service](lib/FeedatyWebservice.php), [the worker](bin/worker.php) and [the storage upgrade](upgrade/upgrade-8.4.0.php). Preserve the queue, reconcile pending deliveries and check the schedule after deploying. A version number alone cannot establish compatibility across the two editions.

See [the changelog](CHANGELOG.md), [security policy](SECURITY.md), [third-party notices](THIRD-PARTY-NOTICES.md) and [AFL 3.0 license](LICENSE.txt). For help with this edition contact [Tecnoacquisti.com® support](mailto:helpdesk@tecnoacquisti.com).
