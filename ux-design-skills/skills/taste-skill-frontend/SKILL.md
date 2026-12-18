---
name: "taste-skill-frontend"
description: "Build or restyle professional company/product/place websites that don't look AI-made, using taste-skill 2.5 (Leonxlnx/taste-skill) with its in-browser checker."
---

# taste-skill (loader + core rules)

Source of truth: https://github.com/Leonxlnx/taste-skill. Full skill at `skills/taste-skill/` (SKILL.md, `references/`, `assets/`, `library/`, `scripts/`). Needs Node 22+ and Chrome/Chromium (ffmpeg optional).

## Bootstrap
1. `git clone --depth 1 https://github.com/Leonxlnx/taste-skill <scratch>/taste-skill` into a fresh empty dir. If the clone fails, troubleshoot the network or proxy; never disable TLS verification.
2. `<skill>` = `<scratch>/taste-skill/skills/taste-skill`. Read its SKILL.md in full; read `references/copy.md`, `system.md`, `layout-v4.md`, `sections.md` in full before the first page, and each asset family's reference before using it. Copy `<skill>/assets` into the project's `assets`, start from `assets/starter.html`.

## House rules (win over everything)
1. No caption/description under any image or visual (credits in one footer line). 2. Every visual renders at 1440/1024/768/390. 3. One section per screen (hero alone first; every section 1-2 screens tall at 1440x900). 4. Equal left/right content edges. 5. Hover micro-animations: linked card lifts 2px, photo zooms 1.02-1.03, buttons step/press, underlines draw, card loops 2.5-4s; no tilt, carousels, timed tabs, scroll-reveal. 6. More and better real photographs. 7. Real full-colour icons (never drawn look-alikes), small diagram visuals. 8. Shader effects/scenes/moments only on tech subjects (software, AI, dev tools, gaming, fintech, hardware); local cafes/bakeries/shops get photographs. 9. Addresses: street+district only, no house number/postcode/coordinates/VAT; contacts on `.example`.

## Process
1. Classify the business (declare via `<html data-type>`, metas page-type/site-kind/page-kind): software, gaming, tech hardware, product, service, or place (people come to it). A maker that opens its door is a place.
2. Write all copy first: h1 names category + buyer/place, one hard fact on first screen, noun in every heading, buttons verb+object, tech 60-80 words/screen. Invent nothing except a coined brand name (searched first) and plausible place hours/prices.
3. Plan the page as screens (kind, deal, one line per section: id, idea, picture, screens).
4. Deal, never choose by taste: `layout/deal.mjs` (hero), `scripts/start.mjs deal|css|brand` (palettes/type, never violet), radius sharp/soft/round, with history files in `.taste-skill/`.
5. Build in starter.html from recipes (`sections-library.md`), real photos via `scripts/photos.mjs`, icons via `scripts/icons.mjs`, one object never carries the page.
6. Check with only the skill's scripts (headless Chrome): `scripts/consistency.mjs`, `assets/layout/check.mjs`, `scripts/shoot.mjs`, `scripts/perf.mjs` at 1440/1024/820/768/390; fix every FAIL; read every screenshot against the checklist.
7. Report kind, deal, check results, unverified items, assumed prices/hours, photos the client must supply.

Never: scroll-triggered card animation/parallax, stock passed off as the client's, drawn logos, invented reviews/figures, violet in own design, copying reference sites, editing the kit's own files to clear a check.
