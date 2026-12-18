---
name: "hallmark-design"
description: "Build new websites/pages that look designed, not generated, using Hallmark (Nutlope/hallmark): a hard floor of anti-slop rules, dealt themes, one idea per screen, linter-verified."
---

# Hallmark (loader + core rules)

Source of truth: https://github.com/Nutlope/hallmark (v2.0) at pinned revision `04977e15f3dfd6ee4b74c887dac3eb52665d6c92`. Full skill at `skills/hallmark/` (SKILL.md, `references/`, `scripts/`, `agents/`).

## Bootstrap
1. Fetch pinned revision `04977e15f3dfd6ee4b74c887dac3eb52665d6c92` into a fresh empty scratch dir (repo is large, ~120MB) rather than following the moving default branch:

   ```bash
   HALLMARK_SRC=$(mktemp -d)
   git -C "$HALLMARK_SRC" init -q
   git -C "$HALLMARK_SRC" remote add origin https://github.com/Nutlope/hallmark
   git -C "$HALLMARK_SRC" fetch --depth 1 origin 04977e15f3dfd6ee4b74c887dac3eb52665d6c92
   git -C "$HALLMARK_SRC" checkout --detach 04977e15f3dfd6ee4b74c887dac3eb52665d6c92
   test "$(git -C "$HALLMARK_SRC" rev-parse HEAD)" = "04977e15f3dfd6ee4b74c887dac3eb52665d6c92"
   ```

   If any step fails, troubleshoot network, proxy, or repository access; never disable TLS verification and never substitute current `main`. Update the SHA only intentionally, after reviewing upstream changes.
2. `<skill-dir>` = `$HALLMARK_SRC/skills/hallmark`. Read its SKILL.md fully and follow it; load references only as it directs.
3. Never use on an existing design unless the user names Hallmark (`redesign <path>`, `audit <path>`); read references/redesign.md first for those verbs. Any other change to an existing design is done as asked in the project's own system.

## The Floor (binds every output)
1. All colours/fonts via tokens at :root; no literals past the token block. 2. Never `transition: all`; never animate width/height/top/left. 3. Never one italic word in a roman heading. 4. `overflow-x: clip` on html and body (never hidden/100vw). 5. Image grid tracks use minmax(0,1fr); display heads `overflow-wrap:break-word; min-width:0`. 6. Every interactive element has instant :focus-visible. 7. Every animation has prefers-reduced-motion fallback; content visible with JS off. 8. Never invent metrics, testimonials, logo walls, case-study counts. 9. No eyebrows or tracked-caps/small-caps labels; labels are body face, sentence case, untracked. 10. No middle-dot meta strings, arrows glued to links, decorative status dots. 11. No purple-to-blue gradient, card-in-card, emoji icons, hand-drawn browser/OS windows. 12. Hero headline + one sentence + primary action visible at 1280x800. 13. ~80 words per screen. 14. Container capped and centred. 15. First CSS line is the Hallmark stamp, then critique line, then waivers. 16. Run `node <skill-dir>/scripts/sloplint.mjs <output> --render` before handing back; fix every FAIL, fix or waive every REFLEX.

## Flow
0 Pre-flight (read DESIGN.md, brand-spec, project fonts/palette/framework, the product itself via scripts/capture.mjs; cache in .hallmark/preflight.json). 1 Ask once: material (screenshots, photos, real numbers, quotes, logos), audience, use (the one action), tone (pick an extreme: editorial, brutalist, soft, utilitarian, luxury, playful, technical, austere) — or accept "go ahead" and infer. Facts are never inferred. Genre: atmospheric (AI/gen/dark), modern-minimal (SaaS/dev), playful, else editorial. 2 Shape: material inventory (real/pictures/absent), job-to-be-done via references/anatomy.md, then `scripts/theme.mjs draw`. Name one memorable Signature. 3 Direction: `node scripts/theme.mjs deal --genre <g> --prompt "..."` deals 3 themes; pick one; custom only when asked (direction.md). 4 Load layout.md, anatomy.md, imagery.md, craft.md, genres/<genre>.md, themes/<slug>.md, gates.md sections 1-4. 5 Output the Picks block once. 6 Build: `theme.mjs scaffold <slug>`, read patterns.md, hero first (sloplint --stage hero + fresh-context hero review), hero headline <=7 words, one sentence <=12 words, 6-9 sections, <=450 visible words, pictures <=1/3 of page below hero, photos via `theme.mjs photos`, log via `theme.mjs log`. 7 Sweep: sloplint --render until clean, gates.md section 5, finish review in fresh context, close with the material ask. Verification is budgeted: one inspection, one fix batch, at most one confirming round. A fabricated pass is itself slop.
