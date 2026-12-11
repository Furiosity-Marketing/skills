---
name: insuranceboard-safetycentral-html-tags
description: >-
  Adds or maintains hidden, crawler-readable HTML category tags
  (`data-categories` and `.screen-reader-text.lc-categories`) on SafetyCentral
  Loss Control FacetWP resource listings on `insuranceboard.org` (Kinsta site
  `insuranceboardorg`). Use when asked to roll out Cyber/Cybersecurity or other
  Loss Control category HTML tags across SafetyCentral templates, add keyword
  aliases, or tag resources in ACF `loss_control_filter_category`.
---

# Insurance Board SafetyCentral HTML Category Tags

SafetyCentral resource listings on `www.insuranceboard.org` use FacetWP
query-string filters (e.g. `?_loss_control_categories=cyber`), which AI
crawlers and search engines do not index as separate filtered pages. This skill
exposes each resource's Loss Control categories in the rendered HTML without
changing the visible layout.

## Site & Existing Implementation

- **Site:** `www.insuranceboard.org` — Kinsta site `insuranceboardorg` (resolve
  SSH host/port via the Kinsta API per `client-site-access`).
- **Source of truth:** ACF checkbox field `loss_control_filter_category` (not
  the WordPress `category` taxonomy; WP `cyber` category is only a fallback).
- **Shared helpers** already live in
  `wp-content/themes/Divi-child/functions-lc.php`:
  - `insuranceboard_lc_get_filter_categories( $post_id = 0 )` — reads
    `loss_control_filter_category`, falls back to WP `cyber` category, and
    expands `Cyber` to include **both** `Cyber` and `Cybersecurity`
    (deduplicated, case-insensitive). Filterable via
    `insuranceboard_lc_filter_category_tags`.
  - `insuranceboard_lc_item_category_attr( $post_id = 0 )` — returns
    ` data-categories="cyber, cybersecurity, ..."` (lowercase) for
    `<li class="... lc-item">`.
  - `insuranceboard_lc_item_category_markup( $post_id = 0 )` — returns
    `<span class="screen-reader-text lc-categories">Categories: Cyber, Cybersecurity, ...</span>`
    (visually hidden via Divi's `.screen-reader-text` CSS; never use
    `display: none`).

## Rules

- Always output **both** `Cyber` and `Cybersecurity` for cyber-tagged resources.
- If another Loss Control filter category needs keyword aliases, add the
  mapping in `insuranceboard_lc_get_filter_categories()` in
  `wp-content/themes/Divi-child/functions-lc.php` and verify syntax with
  `php -l`.
- Always guard helper calls in FacetWP templates with `function_exists()`.

## Rollout Workflow (SafetyCentral FacetWP Templates)

1. **Back up before editing** to `~/private/backups/`:

   ```bash
   mkdir -p ~/private/backups
   TS=$(date +%Y%m%d-%H%M%S)
   wp option get facetwp_settings > ~/private/backups/facetwp_settings-$TS.json
   cp wp-content/themes/Divi-child/functions-lc.php ~/private/backups/functions-lc-$TS.php
   ```

2. **Update target FacetWP templates** in the `facetwp_settings` JSON option:
   - On each `<li class="... lc-item">`, append:
     ```php
     <?php echo function_exists('insuranceboard_lc_item_category_attr') ? insuranceboard_lc_item_category_attr( get_the_ID() ) : ''; ?>
     ```
   - Inside each `<li>`, right before `</li>`, add:
     ```php
     <?php if ( function_exists('insuranceboard_lc_item_category_markup') ) { echo insuranceboard_lc_item_category_markup( get_the_ID() ); } ?>
     ```
   - **Exception:** `policy_templates` uses `$post->ID` inside a `foreach` loop
     instead of `get_the_ID()`.
   - **Already updated (Phase 1):** `security_and_crime`.
   - **Remaining 20 `lc-list` templates (Phase 2):** `all_loss_control`,
     `all_loss_control_resources`, `all_loss_control_resources_extended`,
     `building_and_grounds`, `water_damage_prevention`,
     `disaster_and_emergency_preparedness`, `fire_prevention`,
     `transportation`, `abuse_prevention`, `youth_safety`,
     `employee_volunteer_board_management`, `activity_and_event_planning`,
     `preventing_slips_trips_falls`, `the_steward`, `policy_templates`,
     `severe_weather`, `water_sensor`, `toolkit_for_seniors`,
     `toolkit_cyber_security`, `ice_safety`.

3. **Keep ACF tags and FacetWP index in sync (when tagging resources):**
   - Flag resources in a listing that lack `loss_control_filter_category`
     values (or have only a WP category).
   - After updating `loss_control_filter_category` on any post, re-index it in
     FacetWP (`FWP()->indexer->index( $post_id )` or `wp facetwp --index`) so
     `?_loss_control_categories=...` matches the HTML tags.

4. **Purge Kinsta cache and verify live HTML:**
   - Single page:
     ```bash
     curl -sk -X POST --data-urlencode 'single|key=www.insuranceboard.org/safety-central/<page-slug>/' https://localhost/kinsta-clear-cache/v2/immediate
     ```
   - Multi-page rollout: `wp kinsta cache purge --all` (or purge each updated
     page key).
   - Verify origin HTML with:
     ```bash
     curl -sk --resolve www.insuranceboard.org:443:127.0.0.1 "https://www.insuranceboard.org/safety-central/<page-slug>/"
     ```
     Confirm `data-categories=` and `screen-reader-text lc-categories` appear on
     `.lc-item` elements, layout is visually unchanged, and report any untagged
     resource gaps.
