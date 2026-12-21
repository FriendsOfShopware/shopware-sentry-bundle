#!/usr/bin/env bash
# Creates a Shopware shop in tests/e2e/shop with this bundle installed from the working copy.
#
#   DATABASE_URL=mysql://root:root@127.0.0.1:3306/shopware SHOPWARE_VERSION='6.7.*' tests/e2e/setup.sh
set -euo pipefail

E2E_DIR=$(cd "$(dirname "$0")" && pwd)
BUNDLE_DIR=$(cd "$E2E_DIR/../.." && pwd)
SHOP_DIR="$E2E_DIR/shop"
SHOPWARE_VERSION=${SHOPWARE_VERSION:-6.7.*}
APP_URL=${APP_URL:-http://127.0.0.1:8000}
: "${DATABASE_URL:?Set DATABASE_URL, e.g. mysql://root:root@127.0.0.1:3306/shopware}"

rm -rf "$SHOP_DIR"
composer create-project "shopware/production:$SHOPWARE_VERSION" "$SHOP_DIR" --no-interaction --no-progress

cd "$SHOP_DIR"

composer config repositories.bundle '{"type": "path", "url": "'"$BUNDLE_DIR"'", "options": {"symlink": true}}'
composer config repositories.e2e '{"type": "path", "url": "'"$E2E_DIR"'/fixtures/e2e-bundle", "options": {"symlink": true}}'
composer require --no-interaction --no-progress 'frosh/sentry-bundle:*@dev' 'frosh/sentry-bundle-e2e:*@dev'

# Register the bundles; Symfony Flex only does this for bundles with a recipe, and the Sentry recipe enables it for prod only
php -r '
    $bundles = require "config/bundles.php";
    foreach (["Sentry\SentryBundle\SentryBundle", "Frosh\SentryBundle\ShopwareSentryBundle", "Frosh\SentryBundle\E2e\E2eBundle"] as $bundle) {
        $bundles[$bundle] = ["all" => true];
    }
    $code = "<?php\n\nreturn [\n";
    foreach ($bundles as $class => $envs) {
        $code .= "    " . $class . "::class => " . str_replace(["array (\n  ", ",\n)"], ["[", "]"], var_export($envs, true)) . ",\n";
    }
    file_put_contents("config/bundles.php", $code . "];\n");
'

rm -f config/packages/sentry.yaml
cp -R "$E2E_DIR/fixtures/shop/." .

cat > .env.local <<ENV
APP_ENV=prod
APP_URL=$APP_URL
DATABASE_URL=$DATABASE_URL
SHOPWARE_HTTP_CACHE_ENABLED=0
LOCK_DSN=flock
MAILER_DSN=null://null
ENV

bin/console system:install --basic-setup --create-database --drop-database --force --no-interaction
bin/console cache:clear --no-interaction
