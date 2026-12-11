---
name: kinsta-staging-multisite-urls
description: >-
  Fixes WordPress multisite subsite URLs on a Kinsta staging environment after
  live is copied down to staging, when the main site loads on staging but
  subsites still redirect to live domains. Use when asked to fix staging
  multisite URLs, subsite links/redirects, or post-copy staging configuration
  on Furiosity Marketing Kinsta multisites (Kent Automation Systems / Kent
  Pultrusion, NDS / GB Hawk, Next Day Access). Always confirm the target site
  before editing.
---

# Kinsta Staging Multisite URLs

When a live WordPress multisite is copied down to Kinsta staging, the main site
usually loads on staging while subsites still point to their live domains.

## 1. Confirm the target site first

Never guess which multisite the user means — Furiosity Marketing hosts several
Kinsta multisites. If the request does not name the site, ask before connecting
or modifying anything.

| Client / Site | Kinsta site slug | Staging base domain | Subsites (live → staging) |
| --- | --- | --- | --- |
| Kent Automation Systems | `kaskentpultrusionautomation` | `stg-kaskentpultrusionautomation-staging.kinsta.cloud` | Blog 3: `kentautomation.com` → `kentautomation.stg-kaskentpultrusionautomation-staging.kinsta.cloud`<br>Blog 4: `kentpultrusion.com` → `kentpultrusion.stg-kaskentpultrusionautomation-staging.kinsta.cloud` |
| Neighborhood Development Services (NDS) | `neighborhooddevelopmentservice` | `stg-neighborhooddevelopmentservice-ndsohio.kinsta.cloud` | Blog 2: `ndsohio.org` → `ndsohio.stg-neighborhooddevelopmentservice-ndsohio.kinsta.cloud`<br>Blog 3: `gbhawkconstruction.com` → `gbhawk.stg-neighborhooddevelopmentservice-ndsohio.kinsta.cloud` |
| Next Day Access (NDA) | `nextdayaccess` | Resolve via Kinsta API | Subdirectory multisite (e.g. `/las-vegas/`); check `SUBDOMAIN_INSTALL` before changing domains |

Follow the `client-site-access` rule: resolve the **staging** environment's
current `ssh_ip.external_ip` and `ssh_port` via
`GET https://api.kinsta.com/v2/sites/<site_id>/environments` with
`KINSTA_API_KEY`. Confirm `is_primary` / environment name is staging before
making any writes.

## 2. Inspect before editing

From the staging WordPress root (`public/`):

```bash
wp site list --fields=blog_id,url,domain,path
wp db query "SELECT * FROM wp_site;"
wp db query "SELECT * FROM wp_blogs;"
grep -E "DOMAIN_CURRENT_SITE|BLOG_ID_CURRENT_SITE|SUBDOMAIN_INSTALL" wp-config.php
```

Check `siteurl`, `home`, and `blogname` in `wp_options` and each
`wp_<blog_id>_options`, plus `source_domain` in `wp_usermeta`:

```bash
wp db query "SELECT umeta_id, user_id, meta_key, meta_value FROM wp_usermeta WHERE meta_key = 'source_domain';"
```

Run `--dry-run` search-replace for each live subsite domain (both `www.` and
apex) to preview affected tables before writing.

## 3. Back up, update, and search-replace

1. Back up the staging database (and `wp-config.php` if editing it):

   ```bash
   wp db export ~/private/db-bak-$(date +%Y%m%d-%H%M%S).sql --quiet
   ```

2. If `DOMAIN_CURRENT_SITE` in `wp-config.php` still points to a live domain,
   update it to the staging base domain and confirm `BLOG_ID_CURRENT_SITE` is
   `1`.

3. Update each subsite's domain in `wp_blogs`:

   ```bash
   wp db query "UPDATE wp_blogs SET domain = '<staging-subsite-domain>' WHERE blog_id = <id>;"
   ```

4. Search-replace each subsite's live domain across all tables (cover `www.`,
   apex, and JSON-escaped `\/\/` forms; skip `guid`):

   ```bash
   wp search-replace "//www.<live-domain>" "//<staging-subsite-domain>" --all-tables --skip-columns=guid --report-changed-only
   wp search-replace "//<live-domain>" "//<staging-subsite-domain>" --all-tables --skip-columns=guid --report-changed-only
   wp search-replace "\/\/www.<live-domain>" "\/\/<staging-subsite-domain>" --all-tables --skip-columns=guid --report-changed-only
   wp search-replace "\/\/<live-domain>" "\/\/<staging-subsite-domain>" --all-tables --skip-columns=guid --report-changed-only
   ```

5. Flush object, Divi, and Kinsta caches:

   ```bash
   wp cache flush
   rm -rf wp-content/et-cache/* 2>/dev/null || true
   wp kinsta cache purge --all 2>&1 || wp kinsta cache purge 2>&1 || true
   ```

## 4. Verify

1. Check HTTP headers on the main staging URL, each subsite URL, each
   `/wp-admin/`, and `/wp-admin/network/` with `curl -skI`: confirm `200` on
   frontends and `302` to the staging `/wp-login.php` (never a live domain) on
   admin URLs.
2. Fetch each staging homepage with `curl -skL` and grep for stray live domain
   references (`https?://(www\.)?<live-domain>`).
3. Report the verified staging URLs and note where the backup was saved.
