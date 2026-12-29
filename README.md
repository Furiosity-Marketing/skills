# Furiosity Marketing Skills

Agent skills for Furiosity Marketing: UX and frontend design, UI and animation craft, WordPress site QA, architecture mapping, and repeatable WordPress workflows. This repository is a plugin marketplace for Devin. It holds five plugins, each a folder of skills.

| Plugin | What it covers |
| --- | --- |
| [`emil-ui-skills`](./emil-ui-skills) | UI design and animation, vendored from [emilkowalski/skills](https://github.com/emilkowalski/skills) |
| [`ux-design-skills`](./ux-design-skills) | UX and frontend design loaders for Hallmark, Impeccable, taste-skill, and UI/UX Pro Max |
| [`architecture-skills`](./architecture-skills) | Codebase architecture mapping and documentation workflows |
| [`fsm-website-qa-skills`](./fsm-website-qa-skills) | WordPress site QA: browser/frontend audit and child-theme code hygiene over SSH |
| [`fsm-web-playbook`](./fsm-web-playbook) | WordPress workflows: Divi 4 → Divi 5 migrations, JSON-LD schema, schema review, ACF field groups, Kinsta maintenance, Insurance Board SafetyCentral tags |

## Install

Installing the repo root installs the `fsm-skills` meta-plugin, which pulls in all five plugins:

```bash
devin plugins install Furiosity-Marketing/skills
```

Or install a single plugin from its subfolder:

```bash
devin plugins install Furiosity-Marketing/skills#emil-ui-skills
devin plugins install Furiosity-Marketing/skills#ux-design-skills
devin plugins install Furiosity-Marketing/skills#architecture-skills
devin plugins install Furiosity-Marketing/skills#fsm-website-qa-skills
devin plugins install Furiosity-Marketing/skills#fsm-web-playbook
```

Skills are then available as `/<plugin>:<skill>`, e.g. `/emil-ui-skills:animate`. Org admins can add `Furiosity-Marketing/skills` from Customize → Plugins → Add plugin → From repository.

## Skills

Skills marked *explicit only* are meant to be invoked by name rather than triggered automatically.

### emil-ui-skills

- **[emil-design-eng](./emil-ui-skills/skills/emil-design-eng/SKILL.md)** — The main skill: Emil Kowalski's approach to UI polish, component design and animation decisions.
- **[animate](./emil-ui-skills/skills/animate/SKILL.md)** — Builds an animation from scratch, choosing the curve, duration, properties and interruption behavior.
- **[review-animations](./emil-ui-skills/skills/review-animations/SKILL.md)** — Strict review of animation and motion code against [STANDARDS.md](./emil-ui-skills/skills/review-animations/STANDARDS.md). *Explicit only.*
- **[improve-animations](./emil-ui-skills/skills/improve-animations/SKILL.md)** — Audits every animation in a codebase and writes prioritized, self-contained plans any agent can execute. Read-only.
- **[find-animation-opportunities](./emil-ui-skills/skills/find-animation-opportunities/SKILL.md)** — Finds places in a UI that would benefit from motion, and says what not to animate. Read-only.
- **[animation-vocabulary](./emil-ui-skills/skills/animation-vocabulary/SKILL.md)** — Turns a vague description of a motion effect into its exact name, for better prompts.
- **[apple-design](./emil-ui-skills/skills/apple-design/SKILL.md)** — Apple's principles for interface design and fluid motion, from WWDC talks, translated for the web.
- **[pick-ui-library](./emil-ui-skills/skills/pick-ui-library/SKILL.md)** — Picks the right frontend library for a task from a curated list instead of hand-rolling one. *Explicit only.*
- **[prototype](./emil-ui-skills/skills/prototype/SKILL.md)** — Builds several different versions of a UI piece behind a live switcher. *Explicit only.*
- **[ask-sonner](./emil-ui-skills/skills/ask-sonner/SKILL.md)** — Guide to [Sonner](https://sonner.emilkowal.ski), the React toast library: setup, styling, recipes and common fixes.

### ux-design-skills

These are lightweight loader skills. They clone their upstream source repository into a scratch directory when used, then follow that repository's full skill and references.

- **[hallmark-design](./ux-design-skills/skills/hallmark-design/SKILL.md)** — Builds new websites and pages that look designed rather than generated, using [Nutlope/hallmark](https://github.com/Nutlope/hallmark).
- **[impeccable-design](./ux-design-skills/skills/impeccable-design/SKILL.md)** — Designs, redesigns, critiques, audits, polishes, or animates frontend interfaces using [pbakaus/impeccable](https://github.com/pbakaus/impeccable).
- **[taste-skill-frontend](./ux-design-skills/skills/taste-skill-frontend/SKILL.md)** — Builds or restyles professional company, product, and place websites using [Leonxlnx/taste-skill](https://github.com/Leonxlnx/taste-skill).
- **[ui-ux-pro-max](./ux-design-skills/skills/ui-ux-pro-max/SKILL.md)** — UI/UX design intelligence with searchable styles, palettes, fonts, UX rules, and stack guidance from [nextlevelbuilder/ui-ux-pro-max-skill](https://github.com/nextlevelbuilder/ui-ux-pro-max-skill).

### architecture-skills

- **[floorplan-map](./architecture-skills/skills/floorplan-map/SKILL.md)** — Draws an interactive architecture map of a codebase, or a blueprint from a PRD, using [haydenschmitty/floorplan](https://github.com/haydenschmitty/floorplan).

### fsm-website-qa-skills

- **[browser-site-qa](./fsm-website-qa-skills/skills/browser-site-qa/SKILL.md)** — Browser/frontend QA of a live URL with Playwright, axe-core and Lighthouse: links, console errors, accessibility, performance, SEO, forms, Swiper states and responsive screenshots. Runs on the agent machine or in a Devin cloud session, never on Kinsta.
- **[wp-child-theme-qa](./fsm-website-qa-skills/skills/wp-child-theme-qa/SKILL.md)** — Read-only WordPress/Divi child-theme code hygiene pass over SSH plus Furiosity WordPress/Divi launch standards: structure, CSS, PHP security, FacetWP, background video policy & performance patch, AIOSEO alt-text Divi fix, accessibility-statement boilerplate, single-stage linked-card hover, debug/secret greps, plugin audit, `debug.log`.

### fsm-web-playbook

- **[furiosity-divi5-migration](./fsm-web-playbook/skills/furiosity-divi5-migration/SKILL.md)** — Orchestrates a controlled Divi 4 → Divi 5 migration on staging: inventory, Lighthouse baselines, conversion-defect remediation, rendered QA, and production turnover/runbook. Self-contained (scripts + references bundled); see its TEAM-INSTALL.md for per-machine prerequisites.
- **[acf-field-group-conventions](./fsm-web-playbook/skills/acf-field-group-conventions/SKILL.md)** — Conventions for designing and changing Advanced Custom Fields field groups (Local JSON, `acf_add_local_field_group`, repeaters, flexible content). Load before any ACF work.
- **[ai-seo-jsonld-schema](./fsm-web-playbook/skills/ai-seo-jsonld-schema/SKILL.md)** — Audits and extends one page's JSON-LD graph (Yoast or All in One SEO) through the child theme, ending with a Schema Markup Validator link.
- **[seo-schema-review](./fsm-web-playbook/skills/seo-schema-review/SKILL.md)** — Reviews an AI SEO JSON-LD task or deliverable against what was requested and what is actually live, including per-location/per-county granularity, dangling `@id` references, duplication, and Rich Results eligibility.
- **[kinsta-failed-update-licence-check](./fsm-web-playbook/skills/kinsta-failed-update-licence-check/SKILL.md)** — Handles Kinsta "Failed Automatic Update" alerts: checks the plugin licence with WP-CLI, applies stored keys, and records renewals for the weekly summary.
- **[kinsta-staging-multisite-urls](./fsm-web-playbook/skills/kinsta-staging-multisite-urls/SKILL.md)** — Fixes multisite subsite URLs on a Kinsta staging environment after live is copied to staging.
- **[insuranceboard-safetycentral-html-tags](./fsm-web-playbook/skills/insuranceboard-safetycentral-html-tags/SKILL.md)** — Adds hidden, crawler-readable category tags to SafetyCentral Loss Control FacetWP listings on insuranceboard.org.

## Repository layout

```text
.devin-plugin/plugin.json         Devin meta-plugin fsm-skills: requires the plugins below
<plugin>/
  .devin-plugin/plugin.json       Devin plugin manifest
  skills/<skill>/SKILL.md         One skill; supporting files sit beside it
```

## Adding or changing a skill

1. Put the skill at `<plugin>/skills/<skill>/SKILL.md`. It must start with YAML frontmatter containing `name` (matching the folder) and `description` (what it does and when to use it; this is what triggers it). Add `triggers: [user]` for a skill that should only run when invoked by name.
2. Skills in an existing plugin's `skills/` folder are picked up automatically; no manifest lists them. A new plugin needs a `.devin-plugin/plugin.json` manifest and an entry in `requiredPlugins` in the root `.devin-plugin/plugin.json`.
3. Update the plugin's description in its manifest if its scope changes, and add the skill to the list above.
4. Check the manifests and frontmatter before opening a PR:

```bash
for f in $(git ls-files '*.json'); do python3 -m json.tool "$f" >/dev/null || echo "BAD JSON: $f"; done
for f in $(git ls-files '*/SKILL.md'); do head -1 "$f" | grep -q '^---$' && sed -n '2,6p' "$f" | grep -q '^name:' || echo "missing frontmatter: $f"; done
```

## Credits and license

`emil-ui-skills` comes from [emilkowalski/skills](https://github.com/emilkowalski/skills) by Emil Kowalski, under the MIT license in [`emil-ui-skills/LICENSE`](./emil-ui-skills/LICENSE). See [Agents with Taste](https://emilkowal.ski/ui/agents-with-taste) for the thinking behind those skills.

The `ux-design-skills` and `architecture-skills` plugins are lightweight loaders that point at their upstream repositories rather than vendoring those projects. They credit and use [Nutlope/hallmark](https://github.com/Nutlope/hallmark), [pbakaus/impeccable](https://github.com/pbakaus/impeccable), [Leonxlnx/taste-skill](https://github.com/Leonxlnx/taste-skill), [nextlevelbuilder/ui-ux-pro-max-skill](https://github.com/nextlevelbuilder/ui-ux-pro-max-skill), and [haydenschmitty/floorplan](https://github.com/haydenschmitty/floorplan).

The repository is MIT licensed; see [LICENSE](./LICENSE).
