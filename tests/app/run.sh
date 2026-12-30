#!/usr/bin/env bash
# Follows the README in a new Laravel app that has this package, and sends it the events of birchseek/integrations.
# With Filament in the app, it also opens the resource. Run it in the folder of the app.
# Usage: [PORT=8000] run.sh <folder of birchseek/integrations>
set -euo pipefail
port=${PORT:-8000}
integrations=$(realpath "$1")
here=$(dirname "$(realpath "$0")")
export BIRCHSEEK_SECRET=whsec_test APP_URL=http://127.0.0.1:$port

for tag in config starter; do php artisan vendor:publish --tag=birchseek-$tag; done
php artisan storage:link --force
php artisan migrate --force
sed -i "s|'handler' => null|'handler' => App\\\\BirchSeek\\\\SaveBlogPost::class|" config/birchseek.php
cp "$here/routes.php" routes/web.php

for publish in false true; do
  sed -i "s/'publish' => .*,/'publish' => $publish,/" config/birchseek.php
  php artisan optimize
  php artisan serve --port "$port" > serve.log 2>&1 &
  server=$!
  curl -s --retry 20 --retry-connrefused --retry-delay 1 -o /dev/null "http://127.0.0.1:$port/"
  node "$integrations/tools/deliver.mjs" --url "http://127.0.0.1:$port/birchseek/deliver" --secret "$BIRCHSEEK_SECRET" --suite ||
    { tail -n 40 serve.log storage/logs/laravel.log; kill $server; exit 1; }
  kill $server
  wait $server || true
done
# The app has a local address, so the command names one problem.
php artisan birchseek:check | tee check.log || true
grep -q 'published' check.log
ls storage/app/public/birchseek

php artisan optimize:clear
if [ -d vendor/filament ]; then
  php artisan filament:install --panels --no-interaction
  php artisan vendor:publish --tag=birchseek-filament
  cp "$here/FilamentTest.php" tests/Feature/
  php artisan test --filter=FilamentTest
fi
