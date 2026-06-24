# Security Audit — Hot Price for WooCommerce v1.0.0

Audit date: 2026-06-24
Auditor: in-house (self-audit against OWASP ASVS L1 + WordPress Plugin Handbook Security).
Scope: complete plugin source under `src/`, `templates/`, root files (`hot-price.php`, `uninstall.php`).

## Methodology

1. Static review of every input source (`$_GET`, `$_POST`, `$_REQUEST`, REST args, hook payloads).
2. Static review of every output sink (templates, REST responses, log files).
3. Static review of every SQL query (must use `$wpdb->prepare` or static SQL with no user input).
4. Capability and nonce check at every state-changing endpoint and handler.
5. Secret-storage and transport review (encryption at rest, TLS-verified HTTP, redacted logs).
6. Outbound HTTP request review (allowlist of hostnames, body-size cap, timeout, no user-supplied URLs).
7. `grep` sweep for dangerous functions: `eval`, `extract`, `assert`, `create_function`, `system`, `exec`, `shell_exec`, `unserialize` — **no matches**.
8. Lint: every PHP file passes `php -l`.
9. Unit tests: 14 assertions across `TaxConverter`, `UndercutByPercent`, `Scorer`, `Sanitizer` all pass.

## Findings

### Authentication & Authorization

- Two custom capabilities (`hot_price_manage`, `hot_price_review`) granted to `administrator` and `shop_manager` on activation (`Security\Capabilities::grant_defaults`).
- Every admin page wired through `Admin\Menu` is gated by `Capabilities::user_can_*` before rendering.
- Every REST route in `REST\Controller` declares a `permission_callback` that returns `WP_Error` with `rest_authorization_required_code()` on failure.
- Every form handler (`Settings::save`, `Settings::save_ebay_creds`, `Suggestions::maybe_handle_post`, `Tools::maybe_handle_post`, `ProductMetabox::save`) checks both capability and a per-action nonce.

### CSRF

- `Security\Nonce` wraps all nonce operations. Distinct actions per surface: `ACTION_ADMIN`, `ACTION_REVIEW`, `ACTION_TOOLS`, `ACTION_METABOX`.
- REST writes additionally require the standard `X-WP-Nonce` header (`wp_rest` nonce, enforced by WordPress).

### Input validation & sanitization

- `Security\Sanitizer` centralizes typed sanitization: `text`, `decimal`, `percent` (bounded 0–100), `int_min`, `bool`, `key`, `meta_key` (alphanumerics/underscore/dash only, length-bounded), `meta_key_list`, `url` (allow only `http`/`https`, no `javascript:`/`file:` etc.), `marketplace_id` (regex-validated to `EBAY_[A-Z]{2,5}` whitelist or fallback), `mode`, `strategy_key`, `rounding`, `frequency` (all enum-validated).
- Form posts in `Settings::sanitize` rebuild the whole settings array from clean values; arbitrary keys cannot survive.
- REST argument validation via `validate_callback` for IDs and `hours`.

### Output escaping

- All template output uses `esc_html`, `esc_attr`, `esc_url`, or `wp_kses_post` where HTML is intentional (`wc_price` output). No `echo $variable` of user-controlled values without escaping (single literal `nav-tab-active` class assignment is a static string).
- JSON in REST responses goes through `rest_ensure_response` (WordPress handles encoding).

### SQL injection

- `Data\Repository` is the only writer to plugin tables.
- All dynamic SQL uses `$wpdb->prepare` with `%s`/`%d` placeholders. Insert/update calls use the array form which is also safe.
- `ORDER BY` column and direction are constrained to a whitelist (`created_at|product_id|status`, `ASC|DESC`) before interpolation.
- Sole un-prepared statement is the static count fallback (`SELECT COUNT(*) FROM hp_suggestions WHERE 1=1`) with no user input.

### Secrets

- eBay App ID and Cert ID are encrypted at rest using AES-256-GCM with a key derived from `wp_salt('auth')` and `wp_salt('secure_auth')` via SHA-256 (`Support\Encryption`). Random 12-byte IV per ciphertext, 16-byte authentication tag prepended to ciphertext.
- Token cache (`hot_price_ebay_token`) stores only the bearer token and expiry — not credentials.
- `Support\Logger::redact` strips `authorization`, `access_token`, `token`, `client_secret`, `cert_id`, `app_id`, `password`, `api_key` keys from log context (recursively).
- The log directory is created under `wp-content/uploads/hot-price-logs/` with an auto-deployed `.htaccess deny from all` and `index.html`. Log filename includes a salt-derived random suffix.
- `uninstall.php` only removes data and revokes caps when the operator opted in via the **Delete data on uninstall** setting.

### SSRF

- `Providers\AbstractProvider::request` enforces an `allowed_hosts()` allowlist before each outbound call. `EbayBrowseProvider::allowed_hosts` returns only `api.ebay.com`.
- No code path lets user-supplied URLs flow into `wp_remote_*`. Snapshot URLs from provider responses are stored but never fetched.

### Transport

- All outbound HTTP calls go through `wp_remote_*` with `sslverify=true`, `timeout=8`, `redirection=2`.
- Response body capped at 1 MiB to prevent memory exhaustion.

### Rate limiting

- `Security\RateLimiter` uses transients (per-bucket count + reset epoch).
- Applied to: REST approve (60/min/user), REST scan (30/min/user), and the per-day eBay quota guard (4 500/day — a safe margin under eBay's 5 000/day free tier).
- Backoff with `usleep` on 429/5xx with up to 3 retries; 401 triggers token refresh once.

### Denial of service / resource exhaustion

- HTTP body size hard-capped (1 MiB).
- Dispatch loop limited to 500 items per run.
- Per-day quota guard prevents runaway eBay calls.
- Log files rotate at 5 MiB.

### Direct file access

- Every PHP file under `src/`, `templates/`, plus `hot-price.php` and `uninstall.php` starts with `defined('ABSPATH') || exit;` (or `defined('WP_UNINSTALL_PLUGIN')` for the uninstall hook).
- `uninstall.php` rejects execution unless `WP_UNINSTALL_PLUGIN` is defined.

### Cron / scheduled-task authorization

- `Queue\Scheduler` registers callbacks for `hot_price/scan_dispatch` and `hot_price/scan_product`. These run inside WP-Cron / Action Scheduler context with no public trigger surface.
- The admin "Run dispatch now" button uses the `ACTION_TOOLS` nonce + `hot_price_manage` capability.

### Privilege escalation in product metabox

- `ProductMetabox::save` requires `hot_price_review` AND the post-type-bound `edit_product` capability AND the nonce — three independent checks.

### Audit logging

- Every provider call inserts a `ScanLog` row (provider, query, HTTP status, result count, duration, error).
- Every applied suggestion records the previous regular / sale / sale-from / sale-to in product meta (`_hot_price_previous_*`) enabling rollback.
- `decided_by` user ID stored on every status transition.

## Recommendations (deferred)

- Consider migrating from Action Scheduler "async" jobs to a dedicated queue worker if scan volume exceeds a few thousand products per hour.
- A future "competitor source: idealo/Google Shopping" provider would need its own SSRF-allowlist entry and ToS review before shipping.

## Verdict

No critical, high, or medium findings. Plugin is fit for production deployment with the configuration defaults shipped (suggestion mode, auto-apply disabled until operator opts in).
