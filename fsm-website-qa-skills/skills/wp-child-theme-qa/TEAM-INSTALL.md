# wp-child-theme-qa — Team install

Gives every teammate the same SSH / child-theme hygiene workflow. Invoke by asking for a child theme QA / code hygiene pass. The skill asks for any missing inputs — do not paste a filled prompt template.

Pairs with **browser-site-qa** (live URL). Browser QA runs **locally or in a Devin cloud session** — never on Kinsta (no npm).

You must be SSH’d into the client **development** environment, or provide `SSH_TARGET`, before the code pass can run.

## Devin team plugin

Install `fsm-website-qa-skills` from the [Furiosity-Marketing/skills](https://github.com/Furiosity-Marketing/skills) marketplace:

```bash
devin plugins install Furiosity-Marketing/skills#fsm-website-qa-skills
```

Installing the root meta-plugin also works:

```bash
devin plugins install Furiosity-Marketing/skills
```

Start a new session after installing, then invoke the skill as `/fsm-website-qa-skills:wp-child-theme-qa` or ask for a child theme QA / code hygiene pass.

## Package

```
wp-child-theme-qa/
├── SKILL.md
├── checks.md
├── report-template.md
└── TEAM-INSTALL.md
```

## Artifacts

If saved, default to `<project-root>/reports/<slug>-code-qa/` on the **local** machine running the agent. Never `~/reports`. Never write reports onto the Kinsta server.

Add `reports/` to the **client project** `.gitignore`.
