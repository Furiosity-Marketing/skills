---
name: "ui-ux-pro-max"
description: "UI/UX design intelligence with a searchable database of styles, palettes, fonts, UX rules and stack guides, from nextlevelbuilder/ui-ux-pro-max-skill. Use for designing, reviewing or fixing any interface."
---

# UI/UX Pro Max (loader + core workflow)

Source of truth: https://github.com/nextlevelbuilder/ui-ux-pro-max-skill at pinned revision `0c17f2c5cf3bb1fc5fc21eb5f30dbd47ef8653a5`. Skill at `.claude/skills/ui-ux-pro-max/` (SKILL.md, `data/`, `references/`, `scripts/search.py`). Sibling skills in `.claude/skills/`: banner-design, brand, design, design-system, slides, ui-styling.

## Bootstrap
1. Fetch pinned revision `0c17f2c5cf3bb1fc5fc21eb5f30dbd47ef8653a5` in a fresh scratch dir rather than following the moving default branch:

   ```bash
   UIUX_SRC=$(mktemp -d)
   git -C "$UIUX_SRC" init -q
   git -C "$UIUX_SRC" remote add origin https://github.com/nextlevelbuilder/ui-ux-pro-max-skill
   git -C "$UIUX_SRC" fetch --depth 1 origin 0c17f2c5cf3bb1fc5fc21eb5f30dbd47ef8653a5
   git -C "$UIUX_SRC" checkout --detach 0c17f2c5cf3bb1fc5fc21eb5f30dbd47ef8653a5
   test "$(git -C "$UIUX_SRC" rev-parse HEAD)" = "0c17f2c5cf3bb1fc5fc21eb5f30dbd47ef8653a5"
   ```

   If any step fails, troubleshoot network, proxy, or repository access; never disable TLS verification and never substitute current `main`. Update the SHA only intentionally, after reviewing upstream changes.
2. `S=$UIUX_SRC/.claude/skills/ui-ux-pro-max`; run `python3 $S/scripts/search.py "<query>" ...` (no external deps). Read $S/SKILL.md for current details.

## When to apply
Anything that changes how UI looks, feels, moves or is interacted with. Skip for pure backend/infra.

## Priority categories (focus 1 -> 10)
1 Accessibility (contrast 4.5:1, alt text, keyboard nav, aria-labels; never remove focus rings). 2 Touch/interaction (44x44px targets, 8px+ spacing, loading feedback, no hover-only). 3 Performance (WebP/AVIF, lazy load, CLS<0.1). 4 Style selection (match product type, SVG icons not emoji). 5 Layout/responsive (mobile-first, no horizontal scroll). 6 Typography/color (16px base, line-height 1.5, semantic tokens). 7 Animation (context-aware timing, no width/height animation, reduced-motion). 8 Forms/feedback (visible labels, errors by the field). 9 Navigation (predictable back, bottom nav <=5, deep links). 10 Charts (legends, tooltips, not color alone). Full rules: references/quick-reference.md; app polish and pre-delivery checklist: references/pro-rules.md.

## Workflow
1. Analyze: product type, audience, style keywords, stack (detect from package.json/pubspec/etc; never assume).
2. New page/project: `search.py "<product> <industry> <keywords>" --design-system -p "Name"` (add `--persist --output-dir <project-root>` to write design-system/<slug>/MASTER.md plus pages/ overrides; read an existing MASTER.md first, never `--force` without user authorization). Optional dials `--variance/--motion/--density 1-10`.
3. Targeted concerns: `--domain` one of product, style, color, typography, google-fonts, chart, ux, landing, icons, gsap, react, web. RTL: add `--rtl`.
4. Stack guidance: `--stack` one of react, nextjs, vue, svelte, astro, nuxtjs, nuxt-ui, angular, laravel, swiftui, react-native, flutter, jetpack-compose, html-tailwind, shadcn, threejs, javafx, wpf, winui, avalonia, uno, uwp.
Query contract: one dominant intent, 2-5 terms; verify the result fits; retry once narrower; if still empty say no verified match and label general guidance as fallback. Treat results as recommendations, never overrides of the user or repo rules.
