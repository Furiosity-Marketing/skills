# Furiosity Marketing Skills

Agent skills for Furiosity Marketing: UI and animation craft, WordPress site QA, and repeatable WordPress workflows. This repository is a plugin marketplace for Devin and Cursor. It holds three plugins, each a folder of skills.

| Plugin | What it covers |
| --- | --- |
| [`emil-ui-skills`](./emil-ui-skills) | UI design and animation, vendored from [emilkowalski/skills](https://github.com/emilkowalski/skills) |
| [`fsm-website-qa-skills`](./fsm-website-qa-skills) | WordPress site QA: browser/frontend audit and child-theme code hygiene over SSH |
| [`fsm-web-playbook`](./fsm-web-playbook) | WordPress workflows: JSON-LD schema, ACF field groups, Kinsta maintenance, Insurance Board SafetyCentral tags |

## Install

### Devin

Installing the repo root installs the `fsm-skills` meta-plugin, which pulls in all three plugins:

```bash
devin plugins install Furiosity-Marketing/skills
```

Or install a single plugin from its subfolder:

```bash
devin plugins install Furiosity-Marketing/skills#emil-ui-skills
devin plugins install Furiosity-Marketing/skills#fsm-website-qa-skills
devin plugins install Furiosity-Marketing/skills#fsm-web-playbook
```

Skills are then available as `/<plugin>:<skill>`, e.g. `/emil-ui-skills:animate`. Org admins can add `Furiosity-Marketing/skills` from Customize → Plugins → Add plugin → From repository.

### Cursor

[`.cursor-plugin/marketplace.json`](./.cursor-plugin/marketplace.json) lists the three plugins, so the repo can be added as a Cursor team marketplace. To use one skill without the marketplace, copy its folder into `~/.cursor/skills/` (personal) or `.cursor/skills/` (project). The skills with a `TEAM-INSTALL.md` spell this out.

## Skills

Skills marked *explicit only* set `disable-model-invocation: true`: the agent never loads them on its own, so invoke them by name.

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

### fsm-website-qa-skills

- **[browser-site-qa](./fsm-website-qa-skills/skills/browser-site-qa/SKILL.md)** — Browser/frontend QA of a live URL with Playwright, axe-core and Lighthouse: links, console errors, accessibility, performance, SEO, forms, Swiper states and responsive screenshots. Runs on the agent machine, never on Kinsta.
- **[wp-child-theme-qa](./fsm-website-qa-skills/skills/wp-child-theme-qa/SKILL.md)** — Read-only WordPress/Divi child-theme code hygiene pass over SSH: structure, CSS, PHP security, FacetWP, debug and secret greps, plugin audit, `debug.log`.

### fsm-web-playbook

- **[acf-field-group-conventions](./fsm-web-playbook/skills/acf-field-group-conventions/SKILL.md)** — Conventions for designing and changing Advanced Custom Fields field groups (Local JSON, `acf_add_local_field_group`, repeaters, flexible content). Load before any ACF work.
- **[ai-seo-jsonld-schema](./fsm-web-playbook/skills/ai-seo-jsonld-schema/SKILL.md)** — Audits and extends one page's JSON-LD graph (Yoast or All in One SEO) through the child theme, ending with a Schema Markup Validator link.
- **[kinsta-failed-update-licence-check](./fsm-web-playbook/skills/kinsta-failed-update-licence-check/SKILL.md)** — Handles Kinsta "Failed Automatic Update" alerts: checks the plugin licence with WP-CLI, applies stored keys, and records renewals for the weekly summary.
- **[kinsta-staging-multisite-urls](./fsm-web-playbook/skills/kinsta-staging-multisite-urls/SKILL.md)** — Fixes multisite subsite URLs on a Kinsta staging environment after live is copied to staging.
- **[insuranceboard-safetycentral-html-tags](./fsm-web-playbook/skills/insuranceboard-safetycentral-html-tags/SKILL.md)** — Adds hidden, crawler-readable category tags to SafetyCentral Loss Control FacetWP listings on insuranceboard.org.

## Repository layout

```text
.cursor-plugin/marketplace.json   Cursor marketplace: lists the three plugins
.devin-plugin/plugin.json         Devin meta-plugin fsm-skills: requires the three plugins
<plugin>/
  .cursor-plugin/plugin.json      Cursor plugin manifest
  .devin-plugin/plugin.json       Devin plugin manifest
  skills/<skill>/SKILL.md         One skill; supporting files sit beside it
```

## Adding or changing a skill

1. Put the skill at `<plugin>/skills/<skill>/SKILL.md`. It must start with YAML frontmatter containing `name` (matching the folder) and `description` (what it does and when to use it; this is what triggers it). Add `disable-model-invocation: true` for a skill that should only run when invoked by name.
2. Skills in an existing plugin's `skills/` folder are picked up automatically; no manifest lists them. A new plugin needs both manifests, an entry in `.cursor-plugin/marketplace.json`, and an entry in `requiredPlugins` in `.devin-plugin/plugin.json`.
3. Update the plugin's description in its manifests and the marketplace if its scope changes, and add the skill to the list above.
4. Check the manifests and frontmatter before opening a PR:

```bash
for f in $(git ls-files '*.json'); do python3 -m json.tool "$f" >/dev/null || echo "BAD JSON: $f"; done
for f in $(git ls-files '*/SKILL.md'); do head -1 "$f" | grep -q '^---$' && sed -n '2,6p' "$f" | grep -q '^name:' || echo "missing frontmatter: $f"; done
```

## Credits and license

`emil-ui-skills` comes from [emilkowalski/skills](https://github.com/emilkowalski/skills) by Emil Kowalski, under the MIT license in [`emil-ui-skills/LICENSE`](./emil-ui-skills/LICENSE). See [Agents with Taste](https://emilkowal.ski/ui/agents-with-taste) for the thinking behind those skills. The repository is MIT licensed; see [LICENSE](./LICENSE).
