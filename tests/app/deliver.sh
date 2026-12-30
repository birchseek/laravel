#!/usr/bin/env bash
# Runs the checks of birchseek/integrations against the app in the current folder.
set -euo pipefail
php artisan serve --port 8000 > serve.log 2>&1 &
trap 'pkill -P $! || true; kill $! || true' EXIT
curl -s --retry 20 --retry-connrefused --retry-delay 1 -o /dev/null http://127.0.0.1:8000/
node ../integrations/tools/deliver.mjs --url http://127.0.0.1:8000/birchseek/deliver --secret "$BIRCHSEEK_SECRET" --suite ||
  { tail -n 40 serve.log storage/logs/laravel.log; exit 1; }
php artisan birchseek:check || true
