# Snipr Affiliate Links — Complete Functions Reference

> Every capability in the plugin, grouped by area. Each admin page section maps to a function ID (see `data-function` attributes in the UI).

---

## 1. Dual-link system (Core)

| ID | Function | Description |
|----|----------|-------------|
| `dual-url` | **Dual URL publishing** | One slug → `yoursite.com/go/slug` + `snipr.sh/r/slug` |
| `sync-create` | **Create & sync** | Save locally + `POST /api/links` on Snipr |
| `sync-update` | **Update & sync** | Edit in WP → `PUT /api/links/:id` |
| `sync-delete` | **Delete & sync** | Remove from WP + Snipr |
| `sync-resync` | **Re-sync single link** | Retry failed Snipr sync |
| `sync-resync-all` | **Bulk re-sync** | Sync all pending/error links |
| `sync-duplicate` | **Duplicate link** | Copy locally + push new slug to Snipr |

---

## 2. WordPress redirects

| ID | Function | Description |
|----|----------|-------------|
| `wp-redirect` | **Pretty URL redirect** | `/go/{slug}` rewrite → destination |
| `wp-clicks` | **WP click counting** | Increments `wp_clicks` per redirect |
| `url-prefix` | **Custom URL prefix** | Settings: `go`, `recommends`, `out`, etc. |
| `link-expiry` | **Link expiration** | Returns HTTP 410 after `expires_at` |
| `link-disable` | **Enable / disable** | Disabled links return 404 |
| `amazon-uncloak` | **Amazon compliance** | Direct redirect for Amazon URLs |
| `cloak-routing` | **Cloak via Snipr** | WP redirect → snipr.sh when cloaked |

---

## 3. Snipr API integration

| ID | Function | Description |
|----|----------|-------------|
| `api-key` | **API key auth** | Encrypted storage, `X-API-Key` header |
| `api-test` | **Connection test** | Verify key against `GET /api/links` |
| `api-clicks` | **Pull click stats** | `GET /api/links/clicks` → `snipr_clicks` |
| `api-qr` | **QR code** | Link to `GET /api/links/:id/qr` |
| `api-slug-check` | **Slug availability** | `GET /api/links/check-slug` (client ready) |

---

## 4. Link management (Admin)

| ID | Function | Description |
|----|----------|-------------|
| `link-crud` | **Create / edit / delete** | Full link lifecycle |
| `link-search` | **Search & filter** | By text, category, sync status |
| `link-pagination` | **Paginated list** | 20 links per page |
| `link-categories` | **Categories** | Organize links by category |
| `link-notes` | **Internal notes** | Private notes per link |
| `link-copy-url` | **Copy URLs** | One-click WP + Snipr URL copy |
| `dashboard-stats` | **Overview stats** | Totals, clicks, sync health |

---

## 5. Tracking & UTM

| ID | Function | Description |
|----|----------|-------------|
| `utm-per-link` | **Per-link UTM** | source, medium, campaign on destination |
| `utm-defaults` | **Global UTM defaults** | Settings fallback when link has no UTM |
| `destination-utm` | **UTM append** | Applied on redirect and Snipr sync |

---

## 6. Auto-linking (ThirstyAffiliates-style)

| ID | Function | Description |
|----|----------|-------------|
| `autolink-keywords` | **Keyword → link rules** | Map phrases to Snipr links |
| `autolink-max` | **Max replacements** | Limit per keyword per post |
| `autolink-case` | **Case sensitivity** | Optional exact-case matching |
| `autolink-priority` | **Longest match first** | Longer keywords matched before shorter |
| `autolink-disable-post` | **Per-post disable** | Metabox: skip auto-link on one post |
| `autolink-global` | **Global toggle** | Enable/disable in Settings |

---

## 7. Content insertion

| ID | Function | Description |
|----|----------|-------------|
| `shortcode` | **`[snipr_link]`** | Insert link by slug or id |
| `shortcode-alias` | **`[snipr]`** | Alias shortcode |
| `shortcode-use` | **URL choice** | `use="wp"` or `use="snipr"` |
| `gutenberg-block` | **Gutenberg block** | `snipr/affiliate-link` with inspector |
| `metabox-insert` | **Post metabox** | Shortcode picker in editor sidebar |
| `rel-nofollow` | **nofollow + sponsored** | Per-link or shortcode override |
| `new-tab` | **Open in new tab** | Per-link default + block option |

---

## 8. Import & bulk

| ID | Function | Description |
|----|----------|-------------|
| `csv-import` | **CSV bulk import** | slug, destination, title, category |
| `import-dual` | **Import + sync** | Each row creates dual link |

---

## 9. Analytics & cron

| ID | Function | Description |
|----|----------|-------------|
| `cron-stats` | **Hourly stats sync** | WP-Cron pulls Snipr clicks |
| `unique-clicks` | **Unique click count** | From Snipr `unique` field |
| `dash-widget` | **WP Dashboard widget** | Quick stats on wp-admin home |

---

## 10. REST API & CLI

| ID | Function | Endpoint / Command |
|----|----------|-------------------|
| `rest-list` | List links | `GET /wp-json/snipr/v1/links` |
| `rest-get` | Get link | `GET /wp-json/snipr/v1/links/:id` |
| `rest-create` | Create link | `POST /wp-json/snipr/v1/links` |
| `rest-delete` | Delete link | `DELETE /wp-json/snipr/v1/links/:id` |
| `cli-sync` | CLI bulk sync | `wp snipr sync` |
| `cli-stats` | CLI refresh stats | `wp snipr stats` |

---

## 11. Security & storage

| ID | Function | Description |
|----|----------|-------------|
| `crypto-api-key` | **Encrypted API key** | AES-256-GCM at rest |
| `capability-gate` | **Capability checks** | `edit_posts` / `manage_options` |
| `nonce-forms` | **CSRF nonces** | All admin forms |
| `uninstall-clean` | **Clean uninstall** | Drops tables + options |

---

## 12. WordPress hooks (extensibility)

| Hook | Type | Purpose |
|------|------|---------|
| `snipr_affiliate_redirect_status` | filter | HTTP status code (default 302) |
| `snipr_affiliate_destination_url` | filter | Modify redirect destination |
| `snipr_affiliate_short_url` | filter | Modify shortcode/block URL |
| `snipr_affiliate_link_created` | action | After local create |
| `snipr_affiliate_link_updated` | action | After update |
| `snipr_affiliate_link_deleted` | action | After delete |
| `snipr_affiliate_link_synced` | action | After Snipr sync |
| `snipr_affiliate_click` | action | On WP redirect click |

---

## Admin pages → sections map

| Page | Theme | Sections (function IDs) |
|------|-------|-------------------------|
| **Dashboard** | `analytics` | `dashboard-stats`, `dual-url`, `recent-links`, `quick-actions` |
| **All Links** | `datagrid` | `link-search`, `link-crud` (table), `shortcode-help` |
| **Link Editor** | `studio` | `dual-url-live`, `link-details`, `tracking-utm`, `behavior-options` |
| **Import** | `pipeline` | `csv-import`, `import-format`, `dual-url` |
| **Auto-Link** | `matrix` | `autolink-keywords`, `autolink-rules-help` |
| **Settings** | `vault` | `api-key`, `wp-url-prefix`, `utm-defaults`, `autolink-global`, `amazon-uncloak` |

---

## Snipr plan requirements

| Feature | Minimum Snipr plan |
|---------|-------------------|
| API key / sync | Pro+ |
| Cloaking | Growth+ |
| QR codes | Platform feature flag |
| Conversion API | Pro+ (separate from plugin) |
