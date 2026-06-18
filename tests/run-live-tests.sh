#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

echo "▸ Starting WordPress test stack…"
docker compose -f docker-compose.test.yml up -d db wordpress

echo "▸ Waiting for WordPress…"
for i in $(seq 1 60); do
  if curl -sf http://localhost:9080 >/dev/null 2>&1; then
    break
  fi
  sleep 2
done

if ! curl -sf http://localhost:9080 >/dev/null 2>&1; then
  echo "✗ WordPress did not start on :9080"
  exit 1
fi

echo "▸ Installing WordPress (if needed)…"
docker compose -f docker-compose.test.yml run --rm wpcli wp core is-installed 2>/dev/null || \
  docker compose -f docker-compose.test.yml run --rm wpcli wp core install \
    --url="http://localhost:9080" \
    --title="Snipr Links Test" \
    --admin_user=admin \
    --admin_password=admin \
    --admin_email=admin@example.com \
    --skip-email

docker compose -f docker-compose.test.yml run --rm wpcli wp plugin activate snipr-affiliate-links
docker compose -f docker-compose.test.yml run --rm wpcli wp rewrite structure '/%postname%/' --hard
docker compose -f docker-compose.test.yml run --rm wpcli wp rewrite flush --hard

echo "▸ Running live tests…"
set +e
docker compose -f docker-compose.test.yml run --rm \
  -e SNIPR_API_KEY="${SNIPR_API_KEY:-}" \
  wpcli wp eval-file wp-content/plugins/snipr-affiliate-links/tests/live-tests.php
CODE=$?
set -e

echo "▸ HTTP redirect smoke test…"
TEST_SLUG="smoke$(date +%s | tail -c 5)"
docker compose -f docker-compose.test.yml run --rm wpcli wp eval "
  \$r = Snipr_Affiliate_Links_Sync_Service::create(array(
    'slug' => '$TEST_SLUG',
    'destination' => 'https://httpbin.org/redirect-to?url=https%3A%2F%2Fexample.com',
    'title' => 'Smoke',
  ));
  echo \$r['ok'] ? 'created' : 'fail';
"
HTTP=$(curl -sI "http://localhost:9080/go/${TEST_SLUG}" | head -1)
echo "  Redirect response: $HTTP"
echo "$HTTP" | grep -qE '30[127]' && echo "  ✓ HTTP redirect works" || echo "  ✗ HTTP redirect failed"

exit $CODE
