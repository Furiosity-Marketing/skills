# browser-site-qa — Team install

Gives every teammate the same browser/frontend QA workflow. Invoke by asking for a browser QA / frontend QA / Lighthouse pass. The skill asks for any missing inputs — do not paste a filled prompt template.

**Runtime:** local Devin CLI/Desktop or a Devin cloud session with Node + npm. **Never on Kinsta** (no npm; do not install Playwright there). Pair SSH/code hygiene with `wp-child-theme-qa`.

## Devin team plugin

Install `fsm-website-qa-skills` from the [Furiosity-Marketing/skills](https://github.com/Furiosity-Marketing/skills) marketplace:

```bash
devin plugins install Furiosity-Marketing/skills#fsm-website-qa-skills
```

Installing the root meta-plugin also works:

```bash
devin plugins install Furiosity-Marketing/skills
```

Start a new session after installing, then invoke the skill as `/fsm-website-qa-skills:browser-site-qa` or ask for a browser/frontend QA pass.

## Package

```
browser-site-qa/
├── SKILL.md
├── report-template.md
└── TEAM-INSTALL.md
```

## Artifacts

Default: `<project-root>/reports/<slug>-qa/` on the machine running Node (workspace / git root). Never `~/reports`. Never write reports onto Kinsta.

Add `reports/` to the **client project** `.gitignore` so Lighthouse, axe, screenshots, and throwaway audit projects are not committed.
