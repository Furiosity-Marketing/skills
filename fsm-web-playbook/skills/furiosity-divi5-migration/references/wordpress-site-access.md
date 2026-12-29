# WordPress site access — SSH routing, WP-CLI, Kinsta cache

Reference for the migration workflow: how to reach a Furiosity client site over SSH, verify its identity before any write, and purge Kinsta caches correctly. Each teammate uses their own SSH keys and aliases on their own machine — never copy anyone else's keys or config.

## Resolve the site without scanning the machine

SSH aliases live in the user's SSH configuration. The agency convention on Kinsta work is a `~/.ssh/kinsta_config` file included from `~/.ssh/config`. Leave keys to SSH; do not read or copy them. Find aliases and cached routing facts with the helper bundled in this skill:

```sh
python3 <skill-dir>/scripts/site-route.py lookup CLIENT-FRAGMENT
python3 <skill-dir>/scripts/site-route.py get EXACT-ALIAS
```

The helper reads aliases from `~/.ssh/kinsta_config` by default (`--aliases-path` overrides it) and caches validated route facts in the user's own `~/.config/devin/context/sites.json`. Match the requested site/environment; ask if ambiguous. Treat aliases without staging/dev designation as production. Reuse the resolved alias.

Before writes, confirm a cached root's current site identity with a short read-only check, e.g. `wp --path=CONFIRMED-ROOT option get home`. Use plain `ssh EXACT-ALIAS`, short commands, and correct shell quoting. If uncached, check the remote working directory and locate `wp-config.php` with a bounded hosting-account search, then verify `home`/`siteurl`. Do not search the local machine for remote content or scan the whole server. Diagnose connection failures before expanding discovery.

After a successful live identity check, record only these route facts:

```sh
python3 <skill-dir>/scripts/site-route.py set EXACT-ALIAS --root /confirmed/site/public --home-url https://confirmed.example --builder divi5
```

The helper performs no SSH/network operations. The cache is a navigation aid, not authorization or current-state proof. Store no credentials, host blocks, task payloads, or page content in it. `--help` describes test-path overrides.

## Remote WP-CLI rules

- WP-CLI runs on the remote host over SSH, not on the local machine. Missing local `wp` does not imply missing remote WP-CLI.
- Always pass `--path=/confirmed/site/public` explicitly, and `--url=<site-url>` on multisite or when the target subsite matters.
- Read-only checks (`option get`, `post list`, `plugin list`) are safe by default. Anything that writes requires the migration phase's authorization gates.

## Implementation rules that matter during migration

- Programmatic Divi 5 saves must preserve Unicode escapes and use `wp_slash()` with `wp_insert_post`/`wp_update_post`; validate and read back content. (Details in `divi5-editing.md`.)
- After programmatic Divi 4 shortcode/design-attribute edits, delete the post's regenerable `_et_builder_module_features_cache` meta and purge cache when builder-generated spacing or module CSS is stale/missing; verify the rendered generated rules.
- Use child-theme or WordPress data changes for ordinary customization. Parent themes, plugin core, and `wp-config.php` require explicit scope.

## Kinsta cache purging

- On current Kinsta MU 3.x, `?kinsta-cache-cleared=all-cache` is only an admin success-message query var, not a purge trigger. After cache-clear authorization, use remote WP-CLI `wp kinsta cache purge --site` for site/edge page cache, then recheck the canonical URL.
- Address specific stale caches without blanket deletion. CDN cache can retain public artifacts even after the underlying files are removed — relevant when hunting staging-host references in generated assets after a push.
- Verify write readback, rendered URL, and relevant interaction. HTTP checks alone are not browser verification.
