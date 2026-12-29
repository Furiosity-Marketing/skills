# Divi 5 conversion defect catalog

These are defects observed during a real Divi 4 → Divi 5.20.1 migration. Treat them as hypotheses to verify on each site/version, not universal truths. Elegant Themes may fix some of them in later releases.

## 1. Migration reports success while legacy objects remain

**Evidence:** `post_content` still contains structural `[et_pb_section]`, `[et_pb_row]`, `[et_pb_text]`, or similar shortcodes even after the migrator reports completion.

**Detection:** run `scripts/divi5-scan-legacy-content.php` for every migrated site/subsite.

**Action:** investigate object type/status and convert through Divi's migration path where possible. Do not reuse old site-specific ID lists. Custom post types may need Divi support enabled before migration.

## 2. Code module inner HTML is stripped

**Evidence:** old `_et_pb_divi_4_content` has forms, inputs, scripts, iframes, selects, textareas, buttons, styles, or custom elements; converted `wp:divi/code` blocks no longer contain the same tags.

**Detection:** run `scripts/divi5-html-stripping-scan.php`.

**Possible remediation:** `scripts/divi5-restore-code-html-auto.php`, dry-run first. It matches old/new Code modules by document order, so use it immediately after migration before editors change content. Inspect candidates manually when counts mismatch.

## 3. Divi icon entities no longer render

**Evidence:** legacy lowercase HTML entity hex values become uppercase escaped hex entities in Divi 5 content and the front end shows missing/incorrect glyphs.

**Detection:** run `scripts/divi5-icon-scan.php` and inspect representative rendered pages.

**Possible remediation:** `scripts/divi5-fix-icon-case.php`, dry-run first. Apply only when the broken uppercase pattern is confirmed.

## 4. Social links stop opening in a new tab

**Evidence:** Social Follow child network modules carry `linkTarget=on` but rendering no longer honors it because the parent `wp:divi/social-media-follow` module does not.

**Detection:** inspect footer/header social links and database blocks.

**Possible remediation:** `scripts/divi5-repair-social-link-targets.php`, dry-run first.

## 5. Raw HTML/text becomes paragraph-normalized

**Evidence:** formerly raw anchor/text content in Text or Blurb modules becomes wrapped in paragraphs, adding bottom margin and changing header/footer/card/event geometry.

**Detection:** compare layout geometry/screenshots, especially headers, footers, cards, event templates, and small text-only UI fragments.

**Action:** prefer targeted structural/module repair where possible. Use tightly scoped compatibility CSS only when content repair is impractical. Avoid global margin resets that alter unrelated pages.

## 6. Conditional display is wrong during/after conversion

**Evidence:** content that should appear only logged in/out or only when a custom field exists renders both states, neither state, or empty controls. Examples include protected resource sections and empty registration buttons.

**Detection:** verify anonymously first, then under authorized logged-in conditions. Test custom-field-dependent dynamic modules on several objects with empty and populated fields.

**Action:** complete the staging content migration before concluding conditions are broken. The backward-compatibility renderer can behave differently from converted Divi 5 content. Because this workflow prohibits direct production conversion, conditional-content exposure should be controlled through staging validation, maintenance windows, and careful deployment timing rather than an in-place production migration window.

## 7. Login/form styling regressions

**Evidence:** restored raw login forms or converted Login modules lose legacy input/button sizing or spacing.

**Detection:** rendered desktop/mobile comparison.

**Action:** use targeted compatibility CSS tied to the affected template/module. Do not broadly restyle all forms.

## 8. Event/excerpt fallback regressions

**Evidence:** event lists or archive cards lose excerpt/content fallback when the excerpt field is empty.

**Detection:** inspect representative events with empty and non-empty excerpts.

**Action:** determine whether the site depends on event excerpts, dynamic content, or theme-builder template behavior. Repair templates or generate intentional excerpts only after Danny approves the content behavior.

## 9. Staging-host contamination after a staging push

**Evidence:** production HTML or generated assets reference `stg-...kinsta.cloud` even after database search/replace finds no matches.

**Cause:** copied/generated static resources, especially under `wp-content/et-cache`, can preserve staging asset URLs. CDN cache can continue serving copies after files are removed.

**Action:** invalidate Divi static resources/builder caches through supported means, purge host/CDN caches, remove only confirmed stale copied cache artifacts when appropriate, and re-check rendered HTML plus asset HTTP status. Do not rely on database replacement alone.

## 10. Cache/state false positives in performance comparisons

**Evidence:** TTFB or score regressions appear mainly because staging is uncached/basic-auth protected, production CDN cache state changed, or a consent banner becomes the LCP element.

**Action:** record cache headers and test methodology. Treat a single miss/bypass as noise unless consistent. Compare identical URLs, form factor, runs, throttling, and approximate cache state. Separate Divi-caused regressions from third-party/plugin issues.

## 11. Editor save can resanitize restored raw code

**Evidence:** a manually restored Code module renders correctly, but opening/saving the page in the builder changes or strips it again.

**Action:** complete restoration and rendered verification before reopening editor access. Warn editors not to save affected pages until behavior is understood.

## 12. Conditional visibility is not a security boundary

Divi display conditions affect rendering. They do not make direct media/file URLs private. If a migration concerns protected documents or member resources, note the limitation and recommend server-side access control or a proper download-protection architecture when true confidentiality is required.
