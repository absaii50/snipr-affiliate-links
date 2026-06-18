#!/usr/bin/env bash
# Full test suite: live + deep + extra HTTP smoke tests
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

echo "══════════════════════════════════════════"
echo " Snipr Links — FULL DEEP TEST SUITE"
echo "══════════════════════════════════════════"

bash tests/run-live-tests.sh
LIVE=$?

echo ""
echo "▸ Running deep integration tests…"
set +e
docker compose -f docker-compose.test.yml run --rm \
  -e SNIPR_API_KEY="${SNIPR_API_KEY:-}" \
  -e SNIPR_TEST_BASE_URL="http://wordpress" \
  wpcli wp eval-file wp-content/plugins/snipr-affiliate-links/tests/deep-tests.php
DEEP=$?
set -e

echo ""
echo "▸ Extra HTTP flows…"

# 404 for missing slug
MISSING_CODE=$(curl -s -o /dev/null -w "%{http_code}" "http://localhost:9080/go/does-not-exist-$(date +%s)")
if [[ "$MISSING_CODE" == "404" ]]; then
  echo "  ✓ missing_slug_404 ($MISSING_CODE)"
else
  echo "  ✗ missing_slug_404 (got $MISSING_CODE)"
  DEEP=1
fi

# Meta redirect mode
META_SLUG="meta$(date +%s | tail -c 6)"
docker compose -f docker-compose.test.yml run --rm wpcli wp eval "
  \$r = Snipr_Affiliate_Links_Sync_Service::create(array(
    'slug' => '$META_SLUG',
    'destination' => 'https://example.com/meta',
    'wp_redirect_mode' => 'meta',
  ));
  echo \$r['ok'] ? 'ok' : 'fail';
" >/dev/null
META_BODY=$(curl -sL "http://localhost:9080/go/${META_SLUG}" 2>/dev/null | head -c 500)
if echo "$META_BODY" | grep -q 'refresh'; then
  echo "  ✓ meta_redirect_body"
else
  echo "  ✗ meta_redirect_body"
  DEEP=1
fi

# Bio page (from host, follow redirects)
BIO_CODE=$(curl -sL -o /dev/null -w "%{http_code}" "http://localhost:9080/bio")
if [[ "$BIO_CODE" == "200" ]]; then
  echo "  ✓ bio_page_200 ($BIO_CODE)"
else
  echo "  ✗ bio_page_200 (got $BIO_CODE)"
  DEEP=1
fi
BIO_HTML=$(curl -sL "http://localhost:9080/bio" | head -c 800)
if echo "$BIO_HTML" | grep -q 'snipr-afl-bio'; then
  echo "  ✓ bio_page_html"
else
  echo "  ✗ bio_page_html"
  DEEP=1
fi

REST_CODE=$(curl -s -o /dev/null -w "%{http_code}" "http://localhost:9080/wp-json/snipr/v1/links")
if [[ "$REST_CODE" == "401" || "$REST_CODE" == "200" ]]; then
  echo "  ✓ rest_route_registered ($REST_CODE)"
else
  echo "  ✗ rest_route_registered (got $REST_CODE)"
  DEEP=1
fi

echo ""
echo "══════════════════════════════════════════"
if [[ $LIVE -eq 0 && $DEEP -eq 0 ]]; then
  echo " ALL TESTS PASSED"
  exit 0
fi
echo " FAILURES: live=$LIVE deep=$DEEP"
exit 1
