---
name: furiosity-divi5-migration
description: Orchestrate a Furiosity Marketing Divi 4 to Divi 5 migration on staging, including inventory, Lighthouse baselines, conversion remediation, rendered QA, and production turnover/runbook. Use when asked for a Divi 5 upgrade, migration, conversion, or pre/post migration validation.
argument-hint: "<site/client> <production-url> <staging-url> [ssh-alias]"
triggers:
  - user
  - model
allowed-tools:
  - read
  - grep
  - glob
  - exec
---

# Furiosity Divi 5 migration turnover

Orchestrate the complete Divi 4 to Divi 5 migration as a controlled staging project. This is not a one-click theme update. The clean Divi compatibility scan and a successful migrator completion message are inputs, not proof that rendered pages are correct.

This skill is self-contained. Paths written as `scripts/…` or `references/…` are relative to this skill's own directory — resolve the absolute path of that directory (where this SKILL.md was loaded from) once at the start and use it everywhere below.

Use the bundled companion references deliberately:

- Follow `references/wordpress-site-access.md` for SSH routing, remote WP-CLI, site identity verification, and Kinsta cache operations. SSH alias lookup uses `scripts/site-route.py`.
- Follow `references/lighthouse-sampling.md` for the pre/post performance samples. The runner is `scripts/lighthouse/lighthouse-sampler.mjs`; do not implement Lighthouse manually.
- Follow `references/divi5-editing.md` before editing Divi content, child themes, presets, or compatibility CSS/JS.
- Follow `references/browser-verification.md` for rendered verification with the configured browser workflow.

## Per-machine prerequisites

Confirm these once before starting; stop and tell the user what is missing rather than working around it:

1. **SSH access to the client's Kinsta hosting** configured in the user's own SSH config. The agency convention is a `~/.ssh/kinsta_config` file included from `~/.ssh/config`; `scripts/site-route.py` reads aliases from there by default (`--aliases-path` can override). Each teammate uses their own keys and aliases — never copy anyone else's.
2. **Node.js and npm** on the machine running the Lighthouse sampler. Never install or run npm, Playwright, or Lighthouse on a Kinsta server.
3. **A browser workflow** for rendered verification: the Browser MCP extension in the user's own Chrome (see `references/browser-verification.md`), or the team's configured alternative.
4. **Python 3** for the inventory comparison and site-route helper scripts (standard on macOS).

## Hard gates — stop if any are missing

1. **Staging URL required.** The user must provide the exact staging front-end URL. If missing, stop and ask for it.
2. **SSH access required.** Resolve or receive the staging SSH alias. If it cannot connect, stop and ask the user to repair/provide access.
3. **Staging identity required.** Before any write, verify remotely with WP-CLI that the target `home`/`siteurl` is the staging URL, not production. On multisite, verify the relevant network and subsite URLs.
4. **Conversion happens only on staging.** Never run the Divi migrator or perform Divi content conversion directly on production. Production may receive the already-converted staging state only through a separately approved deployment/push that preserves live drift.
5. **No production writes by default.** Inventory and Lighthouse against production may be read-only. Production updates, pushes, deployments, cache purges, or drift restoration require separate explicit approval after staging turnover.
6. **Backup/rollback required before migration.** Do not run the migrator until a restorable backup/snapshot and rollback owner are confirmed.
7. **Do not open/save migrated pages in the Divi Builder before verification.** Builder saves can alter or resanitize restored raw Code module content.

If the user supplies only a production URL, ask for the staging URL and do not proceed into migration work.

## Artifact workspace

Create one dated report root under the current workspace directory and keep all machine-readable evidence there:

```text
reports/<client>-divi5-migration-YYYY-MM-DD/
├── inventory/
├── baseline/
├── staging-after-updates/
├── staging-post-migration/
├── staging-final/
├── remediation/
├── qa/
├── turnover/
└── production/                 # only if production deployment is separately approved
```

Record inputs, commands, environment facts, approvals, and unresolved risks. Never write reports or evidence onto the Kinsta server or inside the public web root. If the workspace is a git repository, make sure `reports/` is gitignored.

## Workflow

### Phase 0 — intake and environment verification

1. Restate the target: client/site, production URL, staging URL, SSH alias or client fragment, multisite/subsite scope, requested completion window.
2. Resolve the staging SSH route using `scripts/site-route.py` as described in `references/wordpress-site-access.md`. Do not scan the whole server.
3. Verify:
   - SSH connects;
   - the WordPress root is correct;
   - `wp option get home` and `siteurl` match the staging environment;
   - staging is reachable over HTTP(S) from the agent machine;
   - staging is protected/noindexed as appropriate, without making unrelated changes.
4. Confirm whether staging is a current copy of production. If it is stale, stop and ask the user whether to refresh it before baseline work.
5. Confirm the site is actually running Divi 4 or contains unmigrated legacy Divi content. If it is already fully on Divi 5, stop and clarify whether the request is post-migration QA rather than a migration.
6. Confirm backup/restore owner and maintenance-window expectations before scheduling migration work.

### Phase 1 — read-only inventory and migration risk register

Run a bounded inventory before updates. Use `scripts/divi5-inventory.php` in this skill directory:

```sh
scp <skill-dir>/scripts/divi5-inventory.php SSHALIAS:/tmp/divi5-inventory.php
ssh SSHALIAS 'cd /tmp && DIVI5_INVENTORY_OUT=/tmp/divi5-inventory.json wp eval-file /tmp/divi5-inventory.php --path=/confirmed/site/public --url=<staging-site-url>'
scp SSHALIAS:/tmp/divi5-inventory.json inventory/divi5-inventory.json
```

For multisite, run it for the network/main site and repeat with `--url=<subsite>` when subsite scope matters. Treat script output as a starting point, then inspect actual plugin/theme behavior where risk requires.

Capture at minimum:

- WordPress, PHP, Divi, child-theme, and plugin versions;
- active/must-use plugins and premium plugins with staging-license risk;
- posts/pages/custom post types, attachments, uploads size, database size;
- count and distribution of Divi shortcode-enabled content;
- module mix, especially Code, Login, Contact Form, WooCommerce, menu, slider, tabs, accordion, custom modules, and third-party Divi modules;
- Theme Builder headers/footers/body layouts and assignment scope;
- custom post types and whether Divi support is enabled for them;
- integrations and business-critical flows: forms, events, ecommerce, maps, search/filtering, membership/protected content, popups, multilingual or multisite behavior;
- obvious non-Divi performance risks such as consent banners, fonts, reCAPTCHA, tag managers, plugin asset weight, or oversized logging tables.

Build a migration risk register. Mark each item as scan-only, needs manual QA, needs remediation, or out-of-scope technical debt.

### Phase 2 — baseline before updates

1. Select 10–12 representative public production URLs with the user when business priorities are known. Include the homepage plus representative high-traffic/custom templates: forms, events, catalog/product, search/filter, conditional/protected pages, media-heavy pages, and key landing pages. Do not include cart/checkout/payment/login endpoints or form-submission actions.
2. Save the exact URL list. It must be reused for every comparison.
3. Set up the Lighthouse runner once per project (never on the Kinsta server):

```sh
mkdir -p runner
cp <skill-dir>/scripts/lighthouse/lighthouse-sampler.mjs <skill-dir>/scripts/lighthouse/package.json runner/
cd runner && npm install --ignore-scripts && cd ..
```

Then sample production using `--runs 2` and mobile form factor unless the user requests otherwise. Store output under `baseline/lighthouse-pre-divi5/`. Example:

```sh
node runner/lighthouse-sampler.mjs \
  --url <production-url> \
  --urls-file baseline/baseline-urls.txt \
  --runs 2 \
  --form-factor mobile \
  --no-discover \
  --out baseline/lighthouse-pre-divi5
```

Follow `references/lighthouse-sampling.md` for URL selection, run count, and interpretation rules.

4. Capture bounded visual/rendered baseline evidence for high-risk templates:
   - desktop/mobile screenshots or browser observations;
   - menu behavior;
   - protected/conditional content logged out and, if already authorized/available, logged in;
   - forms visually without submitting;
   - key embeds, maps, video, sliders, social feeds, icons, footers, and custom post-type templates.
5. Record pre-existing issues separately so they are not later mislabeled migration regressions.

### Phase 3 — prepare and update staging

Work only on the verified staging environment.

1. Confirm staging protection/noindex and a staging backup/snapshot.
2. Update plugins first where safe, then WordPress, then Divi. Follow the currently supported Divi migration guidance for the exact versions in use.
3. Watch for free/pro plugin pairs and premium extensions that cannot update on a staging hostname. Record version/license constraints rather than silently substituting versions.
4. After the Divi 5 update, do not open or save pages in the builder before migration.
5. Run a short post-update smoke test before conversion: homepage, one high-risk template, admin access, fatal errors, and obvious plugin breakage.

Store evidence in `staging-after-updates/`.

### Phase 4 — Divi 5 readiness scan and go/no-go

1. Run the Divi 5 migration/compatibility scan on staging. For multisite, scan each important subsite separately; do not assume the network scan covers all content.
2. Enable Divi support for required custom post types before migration if the site relies on Divi-built CPT templates.
3. Save/export or otherwise preserve the scan output under `staging-after-updates/compatibility-scan/`.
4. Interpret warnings. A clean scan does not mean rendered content is safe; warnings do not automatically block migration if the affected feature is unused or can be remediated.
5. Present a concise go/no-go decision to the user when there are material third-party modules, custom code, ecommerce, protected content, or plugin-license risks. Do not run the migrator through ambiguity.

### Phase 5 — run the migration on staging

1. Confirm again that WP-CLI still reports the staging URL.
2. Run the migrator on staging. For multisite, run it separately for every in-scope subsite.
3. Immediately scan for remaining structural Divi 4 content. Use the read-only scan:

```sh
scp <skill-dir>/scripts/divi5-scan-legacy-content.php SSHALIAS:/tmp/
ssh SSHALIAS 'wp eval-file /tmp/divi5-scan-legacy-content.php --path=/confirmed/site/public --url=<staging-site-url>'
```

Save output in `staging-post-migration/legacy-scan.txt`.

4. Investigate any structural legacy objects. Complete conversion through the appropriate Divi migration path where safe; do not blindly reuse site-specific ID lists from prior migrations.
5. Do not consider migration complete until the structural legacy scan is zero or every exception is explicitly understood and documented.

### Phase 6 — conversion defect triage and remediation

Run read-only defect scans before writing fixes:

```sh
scp <skill-dir>/scripts/divi5-html-stripping-scan.php SSHALIAS:/tmp/
scp <skill-dir>/scripts/divi5-icon-scan.php SSHALIAS:/tmp/
ssh SSHALIAS 'wp eval-file /tmp/divi5-html-stripping-scan.php --path=/confirmed/site/public --url=<staging-site-url>'
ssh SSHALIAS 'wp eval-file /tmp/divi5-icon-scan.php --path=/confirmed/site/public --url=<staging-site-url>'
```

Save outputs in `remediation/`.

Known Divi 5.20-era conversion defects to check include the items below; consult `references/conversion-defect-catalog.md` for symptoms, evidence, and cautions before remediation:

- missed legacy conversion despite a “successful” migration report;
- stripped Code module HTML such as forms, inputs, scripts, iframes, custom elements, or Lottie markup;
- lowercase Divi 4 icon entities converted to uppercase hex entities that no longer resolve;
- Social Follow child network link-target intent not honored by the parent module;
- raw HTML/text being paragraph-normalized, causing spacing/geometry drift;
- missing event/post excerpt fallback behavior;
- conditional display logic mishandled during the backward-compatibility window;
- login/form sizing differences;
- custom post types skipped when Divi support is not enabled;
- copied static CSS/cache files retaining staging hostnames after a staging-to-production push.

The skill includes optional remediation scripts observed in a real migration:

- `scripts/divi5-fix-icon-case.php` — dry-run first; apply only when uppercase hex entities are confirmed broken.
- `scripts/divi5-restore-code-html-auto.php` — dry-run first; use only immediately after migration before editor changes, because it matches old and new Code modules by document order.
- `scripts/divi5-repair-social-link-targets.php` — dry-run first; apply only when child networks clearly carry `linkTarget=on` and parent rendering ignores it.

Never apply these blindly. For each:

1. Run without the apply environment variable and inspect candidates.
2. Confirm the pattern affects the current site/version rather than a bug already fixed by Elegant Themes.
3. Preserve a backup or rely on the confirmed pre-migration backup.
4. Apply only with both environment gates documented in the script: the script-specific `*_APPLY=1` flag and `DIVI5_STAGING_CONFIRMED=1` after WP-CLI home/siteurl verification. If the staging confirmation is absent, the script must dry-run/block writes.
5. Read back one object and inspect the rendered page.
6. Save dry-run/apply output and a short rationale in `remediation/`.

Site-specific geometry/style regressions belong in child-theme compatibility CSS/JS only after evidence. Follow `references/divi5-editing.md`; do not overwrite unrelated child-theme rules.

### Phase 7 — rendered staging QA

Verify what users see, not only database state. At minimum:

- homepage and key landing pages at desktop/tablet/mobile;
- no horizontal overflow, broken images, icon glyphs, or obvious spacing regressions;
- menus open/close and important links work;
- protected/conditional content is hidden anonymously and visible only under authorized conditions;
- forms render correctly but are never submitted;
- events, custom post types, archive/single templates, searches, filters, WooCommerce/catalog behavior, popups, social feeds, embeds, videos, sliders, tabs, accordions, and maps relevant to the risk register;
- footer/social links preserve target behavior;
- no new console errors or failing network assets;
- multisite/subsite headers, footers, body layouts, and assignments;
- staging hostname appears only where appropriate for staging, and production references are not inadvertently broken on staging.

Use browser evidence per `references/browser-verification.md`. HTTP 200 alone is not verification. Compare against baseline captures where available. Separate pre-existing issues from migration regressions.

### Phase 8 — staging post-migration Lighthouse comparison

1. Sample staging using the exact same URL list converted to staging hostnames, same form factor, same run count, and comparable cache methodology. Example:

```sh
node runner/lighthouse-sampler.mjs \
  --url <staging-url> \
  --urls-file staging-final/staging-urls.txt \
  --runs 2 \
  --form-factor mobile \
  --no-discover \
  --out staging-final/lighthouse-post-divi5
```

2. If staging is basic-auth protected or uncached, document that TTFB/cache comparisons are directional rather than like-for-like.
3. Store under `staging-final/lighthouse-post-divi5/`.
4. Compare using the skill's Lighthouse comparison helper:

```sh
python3 <skill-dir>/scripts/compare-lighthouse.py \
  baseline/lighthouse-pre-divi5/lighthouse-summary.json \
  staging-final/lighthouse-post-divi5/lighthouse-summary.json \
  staging-final/lighthouse-comparison.md
```

5. Investigate material regressions before turnover. Do not blame one cache miss or one third-party consent measurement on Divi without evidence.

### Phase 9 — staging turnover package

Produce a concise turnover report in `turnover/` using `references/turnover-report-template.md` as the structure. It must include:

- exact validated versions and update order;
- inventory/scale summary;
- compatibility scan interpretation;
- migration scope, including every multisite/subsite migrated;
- conversion defects found and exact remediation applied;
- rendered QA evidence and unresolved non-blockers;
- Lighthouse before/after metrics and caveats;
- pre-existing issues intentionally preserved;
- premium plugin/license constraints;
- production rollback plan;
- production deployment runbook;
- go/no-go recommendation.

Do not mark staging as a clean GO if it depends on undocumented manual remediation. A conditional GO with an explicit runbook is acceptable.

### Phase 10 — production deployment only after separate approval

Production deployment is outside the default authorization of this skill. Proceed only if the user explicitly approves after reviewing the staging turnover package. **Do not run the Divi migrator or convert content directly on production.** The production deployment path is to deploy the already-converted, validated staging state while preserving production-only drift.

Before production work:

1. Confirm the production backup/restore point and rollback owner.
2. Choose a low-traffic maintenance window.
3. Freeze editor access on production and staging.
4. Check live drift since the staging copy: new/updated posts/pages, media, users, comments, form entries, ecommerce orders, event data, settings, and plugin-generated data. Preserve anything important before overwriting production.
5. If live drift includes Divi-built content, do not convert it on production. Re-create/import and convert it on staging first, then include it in the validated deployment, or use another explicitly reviewed data-preservation plan.
6. Decide the deployment scope explicitly with the user/hosting capability:
   - full staging-to-production push;
   - selective database/file push; or
   - another host-supported deployment that carries the validated staging content plus exact validated theme/plugin/child-theme files.
7. Confirm the deployment includes the exact validated WordPress, Divi, plugin, child-theme, remediation, and compatibility-file state. A database-only push without matching files is not a valid deployment.
8. Never rely on Divi’s “Restore Divi 4 Content” as the primary rollback. Use host-level backup/restore.

After the production deployment/push:

1. Confirm production now runs the validated WordPress/Divi/plugin versions and that converted content is present. Do **not** run the migrator.
2. Invalidate Divi static resources/builder caches through supported means.
3. Purge Kinsta server/edge/CDN caches using the current supported WP-CLI commands. Remember that CDN cache can retain public artifacts even after files are removed.
4. Verify production anonymously before reopening editing, using the same critical checks as staging.
5. Search rendered HTML for staging-host references, especially icon fonts and copied static CSS. Invalidate/regenerate caches rather than only running database search/replace when references live in `wp-content/et-cache` or generated assets.
6. Verify indexing/robots/canonical URLs are correct for production.
7. Restore preserved drift exactly without retriggering form notifications/feeds when direct data restoration is required.
8. Run the final production Lighthouse sample with the original URL list and compare it to baseline.
9. Produce the final closeout report, including remaining technical debt and pages the user should manually check.

## Required escalation/stop conditions

Stop and ask the user before proceeding when any of these occur:

- staging URL or SSH access is missing/unverified;
- `home`/`siteurl` resolves to production on the supposed staging server;
- no restorable backup or unclear rollback owner;
- staging is materially stale and the user has not approved a refresh;
- the compatibility scan reveals business-critical third-party modules or custom behavior that cannot be tested;
- remediation would overwrite editorial changes made after migration;
- production drift contains orders, form entries, or content that cannot be confidently preserved;
- anyone asks to run the Divi migrator or convert Divi content directly on production;
- a destructive operation, bulk data deletion, cache purge, or production push/deployment is required;
- forms would need to be submitted or real-world side effects triggered to verify behavior.

## Final response format

When invoked, keep the user updated briefly by phase. Final output should be TLDR-first:

1. status/go-no-go;
2. what was migrated/fixed;
3. what was verified;
4. Lighthouse movement;
5. remaining risks/technical debt;
6. exact artifact paths;
7. next approval needed.

Do not paste large logs. Link to local artifact files instead.
