---
name: "impeccable-design"
description: "Design, redesign, critique, audit, polish or animate a frontend (sites, landing pages, dashboards, app UI, design systems) using the Impeccable skill from pbakaus/impeccable."
---

# Impeccable (loader + core rules)

Source of truth: https://github.com/pbakaus/impeccable (Apache 2.0, v4.8+). The full skill lives in the repo at `.claude/skills/impeccable/` (SKILL.md, `reference/*.md`, `scripts/impeccable` launcher).

## Bootstrap (do this first, every chat)
1. Clone into a fresh empty scratch dir, not the user's project: `git clone --depth 1 https://github.com/pbakaus/impeccable <scratch>/impeccable`. If the clone fails, troubleshoot the network or proxy; never disable TLS verification.
2. Skill base dir = `<scratch>/impeccable/.claude/skills/impeccable`. Read its SKILL.md in full, then follow it. Replace its `.claude/skills/impeccable/scripts` paths with that base dir.
3. Run `<base>/scripts/impeccable context` once per session with cwd at the user's project (loads PRODUCT.md, DESIGN.md, surface brief). If the launcher is unavailable, say so before the next tool call, then read existing PRODUCT.md/DESIGN.md directly without inventing missing context.
4. Load the request's playbook from `reference/` (command reference, or `reference/new-work.md` for a new surface or replacement visual world). Before ANY UI edit, read `reference/craft-floor.md` (quality floor, absolute bans). Don't load it for planning-only work.

## Core principles
- Work as an award-winning design director: production-grade code, clear point of view, finish the job, no hedging.
- The brief wins: honor pinned aesthetics, eras, fonts, palettes even when they conflict with a pattern warning.
- Refinement preserves the incumbent identity, copy and scope; redesign replaces the old look (treat it as an anti-reference, replace DESIGN.md), never split the difference. Ask before replacing factual copy or adding claims.
- No militaristic/supremacist/hate-movement symbols as decoration.
- Missing DESIGN.md alone does not mean greenfield; new-work decides preserve/expand/replace.
- Verify by looking at the rendered result at shipped sizes; batch checks and fix before re-screenshotting.

## Modes (choose by surface, not product)
- Persuade: landing, marketing, pricing. Bold, distinct, real imagery.
- Operate: app UI, dashboards, admin, tools. Scanability, consistency, precision and restraint.
- Read: docs, articles, help. Structure for comprehension first.
- Experience: portfolios, galleries. Artifact leads, interface recedes.

## Commands (each has reference/<name>.md)
Build: shape, init (alias teach; writes PRODUCT.md), document (generate DESIGN.md from code), extract (tokens/components). Evaluate: critique (UX heuristic review), audit (a11y/perf/responsive; native variant audit.native.md). Refine: polish, bolder, quieter, distill, harden, onboard. Enhance: animate, colorize, typeset, layout, delight, overdrive. Fix: clarify, adapt (native: adapt.native.md), optimize. Iterate: live, generate. Also: pin/unpin, hooks, doctor (never repair drift as a side effect of a design task).
Routing: no argument -> read reference/routing.md and present its menu, never auto-run. Explicit/implied command -> load its reference. Otherwise treat as general design work.
