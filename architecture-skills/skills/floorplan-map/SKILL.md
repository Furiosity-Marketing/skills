---
name: "floorplan-map"
description: "Draw an interactive architecture map (floorplan) of a codebase, or a blueprint from a PRD, using haydenschmitty/floorplan. Use to visualize, document or onboard onto code."
---

# Floorplan (loader + workflow)

Source of truth: https://github.com/haydenschmitty/floorplan at pinned revision `94f81b463b7617e06d873ac71323ce71644c8399`. Skill at `skills/floorplan/` (SKILL.md, `scripts/*.mjs`, `references/`, `agents/`, `assets/`). Needs Node.

## Bootstrap
1. Fetch pinned revision `94f81b463b7617e06d873ac71323ce71644c8399` rather than the moving default branch. In a fresh scratch directory:

   ```bash
   FLOORPLAN_SRC=$(mktemp -d)
   git -C "$FLOORPLAN_SRC" init -q
   git -C "$FLOORPLAN_SRC" remote add origin https://github.com/haydenschmitty/floorplan
   git -C "$FLOORPLAN_SRC" fetch --depth 1 origin 94f81b463b7617e06d873ac71323ce71644c8399
   git -C "$FLOORPLAN_SRC" checkout --detach 94f81b463b7617e06d873ac71323ce71644c8399
   test "$(git -C "$FLOORPLAN_SRC" rev-parse HEAD)" = "94f81b463b7617e06d873ac71323ce71644c8399"
   ```

   If any step fails, troubleshoot network, proxy, or repository access; never disable TLS verification and never substitute current `main`. Update the SHA only intentionally, after reviewing upstream changes. When its docs mention `${CLAUDE_SKILL_DIR}`, interpret that as `$FLOORPLAN_SRC/skills/floorplan`. Read its SKILL.md fully. Devin adaptations in this loader win over Claude-specific upstream notes: do not write `CLAUDE.local.md`; add a project rules note only if the user says yes, following the project's existing rules setup.
2. Run from the target codebase root (argument, else cwd). Here `<dir>` means `$FLOORPLAN_SRC/skills/floorplan`, the folder containing the upstream SKILL.md. Check for an existing map with `node <dir>/scripts/status.mjs`.

## Devin agent isolation
The pinned upstream defaults unrecognized agents to Claude mode. Prevent it from maintaining Claude-specific project notes by prefixing every `refresh.mjs` and `build.mjs` invocation with `FLOORPLAN_AGENT=none`:

```bash
FLOORPLAN_AGENT=none node "$FLOORPLAN_SRC/skills/floorplan/scripts/refresh.mjs" .
FLOORPLAN_AGENT=none node "$FLOORPLAN_SRC/skills/floorplan/scripts/build.mjs" .
```

Run them from the target codebase root, or replace `.` with that root path. The environment is inherited by the child build that `refresh.mjs` starts. Never pass `--claude-md` in Devin. If a project already contains Floorplan text in `CLAUDE.md` or `CLAUDE.local.md`, leave those files unchanged unless the user explicitly asks for a separate migration.

## Workflow
- Existing map: `FLOORPLAN_AGENT=none node <dir>/scripts/refresh.mjs <root>` (carries descriptions, flags changes), do only what its NEXT list says, then `scripts/recent.mjs`, `FLOORPLAN_AGENT=none node <dir>/scripts/build.mjs <root>`, and `scripts/open.mjs`.
- No code yet (PRD/description): blueprint path — read references/blueprint.md and schema.md, write floorplan/plan.json and architecture.json, run plan.mjs then `FLOORPLAN_AGENT=none node <dir>/scripts/build.mjs <root>`, open.
- First run: 1 `scripts/scan.mjs <root>` (use the summary, not scan.json). 2 Read references/schema.md and choosing-boundaries.md. 3 Skim READMEs, manifests, entrypoints. 4 Write floorplan/architecture.json: 3-9 top-level nodes, 3-12 children, globs covering >90% of files, external nodes for DBs/services, a summary for every node, 1-3 flows, a 3-8 stop tour; plain language for non-technical owners. 5 `FLOORPLAN_AGENT=none node <dir>/scripts/build.mjs <root>` and fix until clean. 6 `scripts/describe.mjs <root>` writes worksheets; fill descriptions/*.json for every file and route (read references/writing-descriptions.md; parallelize above ~150 files); rebuild to 100%. 7 `scripts/recent.mjs` then write floorplan/recent-work.json (title, request, summary, items with change+note), then rebuild with `FLOORPLAN_AGENT=none node <dir>/scripts/build.mjs <root>`. 8 `scripts/open.mjs <root>` (use --no-open when an in-app browser exists); report the URL, a 3-5 line architecture summary, and high-severity Health items (never repeat secret values).
- Floorplan output stays out of git (own .gitignore). Add a project rules note only if the user says yes, following the project's existing rules setup (for example `AGENTS.md` or `.devin/`). Don't hand-edit graph.json or index.html.
