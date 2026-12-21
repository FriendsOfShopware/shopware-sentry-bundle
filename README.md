# Shopware Sentry Bundle

This plugin integrates the [Sentry](https://sentry.io) error tracking service into Shopware 6.

## Installation

```bash
composer require "frosh/sentry-bundle:*" "sentry/sentry-symfony:*"
```

This version requires `sentry/sentry-symfony` 6. Use `frosh/sentry-bundle` 0.5 with `sentry/sentry-symfony` 4 or 5.

Then, in `config/bundles.php` add

```php
Sentry\SentryBundle\SentryBundle::class => ['all' => true],
Frosh\SentryBundle\ShopwareSentryBundle::class => ['all' => true],
```

at the end of the `$bundles` array.

Symfony Flex might have added the SentryBundle as `'dev' => true` already. Adapt this.

## Configuration

After installation, create a `config/packages/sentry.yaml` file in your Shopware installation and add the following configuration:

```yaml
parameters:
    env(SENTRY_DSN): ''
    env(SENTRY_RELEASE): ''
    env(SENTRY_ENVIRONMENT): '%kernel.environment%'

# Tells Shopware to forward traces to Sentry
shopware:
    profiler:
        integrations:
            - Sentry

sentry:
    dsn: "%env(SENTRY_DSN)%"
    tracing:
        enabled: true
        dbal:
            enabled: false
        cache:
            enabled: false
        twig:
            enabled: false
        http_client:
            enabled: true
    messenger:
        enabled: true
    options:
        # Do not sent deprecations to sentry
        error_types: E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED
        integrations:
          # Use default exception ignore list of Shopware 
          - 'Frosh\SentryBundle\Integration\UseShopwareExceptionIgnores'
        environment: '%env(SENTRY_ENVIRONMENT)%'
        release: '%env(SENTRY_RELEASE)%'
        # Trace 10% of requests
        traces_sample_rate: 0.1

frosh_sentry:
    # Optional: Report scheduled tasks status to Sentry. See https://docs.sentry.io/product/crons/ for more information and check pricing before enabling this feature.
    report_scheduled_tasks: false
    # Optional: Send the customer number of the logged-in customer as `user.username` with errors, traces and session replays. See "Customer number" below.
    report_customer_number: false
    scheduled_tasks:
        # Optional: minutes Sentry waits for a check-in after the expected time before the run is marked as missed. Defaults to Sentry's monitor default.
        checkin_margin: 5
        # Optional: minutes a run may take before Sentry marks it as timed out. Defaults to Sentry's monitor default.
        max_runtime: 30
        # Optional: consecutive failed check-ins before Sentry creates an issue. Defaults to Sentry's monitor default. Requires sentry/sentry >= 4.4.
        failure_issue_threshold: 3
        # Optional: consecutive successful check-ins before Sentry resolves the issue. Defaults to Sentry's monitor default. Requires sentry/sentry >= 4.4.
        recovery_threshold: 3
    storefront:
        # optional: if you want track errors occurs within the browser (javascript/cors/csp)
        enabled: true
        # optional: load the Sentry SDK with `defer`, so it does not block rendering. See "Deferred loading" below.
        defer: false
        # optional: if you want track errors only on specific urls/hosts
        allowUrls:
          - '"https://example.com"'
          - /https?:\/\/((cdn|www)\.)?example\.com/
        # optional: if you want to ignore errors for specific urls/hosts
        denyUrls:
          - '"https://example.com"'
          - /https?:\/\/((cdn|www)\.)?example\.com/
        # optional: if you want record the user sessions. Please aware the GDPR.
        replay_recording:
          enabled: true
          sample_rate: 0.1
        # optional: if you want measure the performance within the browser
        tracing:
          enabled: true
          sample_rate: 0.1
        # you should always specify a sdk version. If you do not provide any version, a hard-coded version got used. We try to keep the version up to date with the latest version, but cause the fast release-line of the javascript SDK it is recommend to update the version number regularly.
        javascript_sdk_version: "8.26.0"
```

### Customer number

With `report_customer_number: true`, the customer number of the logged-in customer is sent as `user.username`, so
errors, traces and replays can be searched with `user.username:<customer number>`:

* PHP errors and transactions carry it for every request of a logged-in customer.
* With `storefront.enabled`, the page calls `Sentry.setUser()` right after `Sentry.init()`, so browser errors, traces
  and session replays carry it as well. Sentry shows a replay with the user as soon as one page with the customer
  number was visited during the replay.

#### HTTP cache

The customer number is written into the HTML, so it is only rendered where the page cannot be served to another
customer. By default, Shopware never serves cached pages to logged-in customers (cache state `logged-in` in
`shopware.cache.invalidation.http_cache`), so every page gets the customer number and the cache hit rate does not
change.

If the `CACHE_REWORK` or `PERFORMANCE_TWEAKS` feature flag is active, or `logged-in` was removed from
`shopware.cache.invalidation.http_cache`, Shopware caches pages for logged-in customers and shares them between
customers. Then cacheable pages (home, listing, product detail, ...) do not get the customer number; uncached pages
like account, cart and checkout still do.

#### Data protection

The customer number is personal data and is transferred to Sentry. Before you enable it, make sure you have a legal
basis for it, mention it in your privacy policy, have a data processing agreement with Sentry (or host Sentry
yourself) and choose a suitable data retention.

### Deferred loading

By default, the Sentry SDK is loaded as a blocking script in the `<head>`, so errors are captured from the very start of
the page. With `storefront.defer: true`, the SDK is loaded with `defer` and does not block rendering anymore. Sentry is
initialized as soon as the SDK has loaded, before Shopware's own deferred storefront JavaScript runs, so errors in it
are still captured. Errors in inline or blocking scripts that run while the page is parsed are not captured, and
`window.Sentry` is not available to them.

`async` is not supported, as it does not guarantee that Sentry is initialized before the storefront JavaScript runs.

### Ignored exceptions

The bundle adds some noisy exceptions (sales channel mapping, rate limiting, OAuth errors, unknown console commands) to
`sentry.options.ignore_exceptions`. Your own `ignore_exceptions` entries are added to this list.

With the `UseShopwareExceptionIgnores` integration, exceptions that Shopware configures with log level `notice` are
not reported either. To filter events yourself, listen to `Frosh\SentryBundle\Integration\FilterExceptionEvent`: it
contains the thrown exception first, followed by its previous exceptions. Set an empty list to drop the event.

### Test

The sentry-symfony bundle provides a test command. Execute it!

```bash
bin/console sentry:test
```

## Development

### E2E tests

The Playwright tests in `tests/e2e` install a Shopware shop with this bundle and check what reaches Sentry, both from
PHP and from the storefront. Sentry is replaced by a [Sentry Local](https://cli.sentry.dev/commands/local) session, so
no Sentry account is needed. You need PHP, Composer, Node.js and a MySQL or MariaDB database:

```bash
docker run -d --name sentry-e2e-db -e MARIADB_ROOT_PASSWORD=root -p 127.0.0.1:3306:3306 mariadb:11

# Install the shop into tests/e2e/shop, SHOPWARE_VERSION defaults to 6.7.*
DATABASE_URL=mysql://root:root@127.0.0.1:3306/shopware tests/e2e/setup.sh

cd tests/e2e
npm ci
npx playwright install chromium
npm test
# With the deferred storefront SDK
E2E_DEFER=1 npm test
```

The bundle is symlinked into the shop, so changes are picked up without running `setup.sh` again. Run
`tests/e2e/shop/bin/console cache:clear` after changing templates or the container configuration.

## Pictures

![img](https://i.imgur.com/KUwUkxA.png)

![img](https://i.imgur.com/Jm7tjqB.png)
