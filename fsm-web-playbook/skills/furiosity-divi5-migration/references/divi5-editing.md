# Divi 5 editing reference

Agency-wide rules for Divi 5 work, distilled for the migration workflow. Prefer the builder and WordPress over custom page shells. This file is the editing reference inside the migration; the migration workflow in the skill's SKILL.md governs sequencing and authorization.

## Prefer Divi / WP Admin

| Do in Divi / WP | Child theme only when needed |
|-----------------|------------------------------|
| Page structure, heroes, CTAs, thank-you pages | Plugin chrome that Divi cannot style cleanly |
| Clone similar pages; reuse **Divi Library** globals | Sequencing / cookie JS for third-party popups |
| Module **CSS Class** field for theme utilities | Shared design tokens / utilities reused sitewide |
| Module / element **presets** from the site library | Never parent Divi theme or plugin core files |
| Embed form shortcodes (Gravity Forms, etc.) inside Divi modules | — |

Do **not** invent PHP page templates or mega-shortcodes that output full page layouts when Divi can own the layout.

## Detect Divi 5 vs Divi 4 first

Before editing:

1. Check post meta `_et_pb_use_divi_5` (`on` = Divi 5).
2. Inspect `post_content`:
   - **Divi 5:** Gutenberg-style blocks — `<!-- wp:divi/section -->`, `wp:divi/row`, `wp:divi/column`, `wp:divi/text`, `wp:divi/button`, `wp:divi/blurb`, `wp:divi/code`, …
   - **Divi 4:** Classic shortcodes — `[et_pb_section]…`
3. Note `builderVersion` in block JSON when present.

Edit with the same format the page already uses. Do not silently convert D4 ↔ D5 unless asked — conversion is the migrator's job inside the migration workflow.

## Study before you build

On the target site, open (or read) a **similar existing page** and mirror:

- Section / row / column nesting and flex structures
- `adminLabel` naming patterns
- CSS Class attributes on modules (theme utilities)
- Border radius, spacing, background decoration values
- Which **Library** layouts (`et_pb_layout`) already solve the same UI

Prefer **clone page** or **insert Library global** over designing from scratch.

## Library globals & presets

- List layouts: `wp post list --post_type=et_pb_layout --fields=ID,post_title,post_status`
- Reuse globals that match the need (heroes, form bands, CTA bubbles) before inventing new ones.
- Module presets live in options such as `et_divi_builder_global_presets_d5` (legacy `*_ng` may also exist). **Apply an existing preset** instead of stacking one-off styles on every module.
- When **replacing** a Library/global module sitewide, also update near-identical instances that look the same even if “global” is toggled off on that instance.

Many sites paste Library HTML into pages (inline sections) rather than shortcode references — either pattern is fine; match what that site does.

## CSS Class conventions

- Put **semantic / design-system classes** on modules via Divi’s CSS Class / attributes UI (e.g. button utilities, leaf-corner utilities, form wrappers).
- Style those classes in the **child theme** (`theme.css` or scoped stylesheets).
- **Never** target auto-generated Divi numbered classes (`.et_pb_section_0`, `.et_pb_row_12`, …) — they break when modules move.
- If you need a new hook, ask for a custom class/ID in the builder (or add one yourself in Divi), then style it in the child theme.

## Design tokens

When the child theme defines CSS variables (colors, radii, type):

- Mirror them in Divi decoration where possible (hex that matches tokens, radius values that match leaf/card systems).
- Or attach the utility class that already encodes the token.
- Avoid hardcoding conflicting radii/colors that fight the design system.

## Forms

- Build the form in Gravity Forms (or the site’s form plugin).
- Place `[gravityform …]` (or equivalent) in a Divi **Code** / text module inside a styled section.
- Confirmations, notifications, and field config stay in the form plugin — not in PHP templates.
- Add a CSS Class on the wrapping module for form-specific theme styles when needed.

## Child theme boundary

Use child-theme CSS/JS/PHP when Divi cannot own the behavior, for example:

- Third-party popup chrome / viewport flush positioning
- Open-after-another-popup sequencing
- Shared tokens and utilities used across many pages
- Migration compatibility shims evidenced during QA (spacing/geometry regressions)

Do **not** move ordinary page copy, heroes, or CTAs into PHP shortcodes “for convenience.” Do not overwrite unrelated child-theme rules when adding compatibility CSS.

## Divi 5 content encoding (critical for CLI / programmatic edits)

Divi 5 stores HTML inside block JSON using Unicode escapes (`\u003ch1\u003e`, `\u0022` for quotes). That is normal — do **not** “fix” those into raw `<h1>` before save.

**Safer build path (prefer this):**

1. Export / copy an existing Library layout or similar page’s `post_content` (already correctly escaped).
2. Do surgical string replacements on titles/copy/URLs only.
3. Validate **locally** before any prod write:
   - No bare empty modules (`<!-- wp:divi/text /-->`, `<!-- wp:divi/code /-->`, …)
   - Escapes still look like `\u003c…` (backslash present), not stripped `u003ch1…`
   - Required shortcodes/copy strings are present
4. Only then `wp_update_post`.

**`wp_slash()` is required** when saving via `wp_insert_post` / `wp_update_post` / WP-CLI PHP:

```php
wp_update_post( array(
  'ID'           => $id,
  'post_content' => wp_slash( $divi_html ),
), true );
```

Without `wp_slash()`, WordPress strips backslashes on save. Divi’s `\u003c` becomes `u003c`, block JSON breaks, and modules collapse to empty `<!-- wp:divi/text /-->`. That can look like “escaped character” corruption on the site.

**Avoid** building Divi HTML by `wp_json_encode()`-gluing full block trees unless you also validate and `wp_slash()` — cloning existing markup is less error-prone.

## Production checklist

1. Confirm prod vs staging.
2. Study a reference page + Library items on that site.
3. Clone / compose in Divi 5; apply presets and classes.
4. Validate encoding locally (backslash `\u003c`, no bare modules) before writing prod.
5. Save with `wp_slash( $post_content )` when updating programmatically.
6. Child theme only for gaps Divi cannot cover.
7. Purge cache; verify desktop + mobile; keep custom classes stable for future edits.

Agency rules: child theme only; never parent Divi; no `.et_pb_section_N` selectors.
