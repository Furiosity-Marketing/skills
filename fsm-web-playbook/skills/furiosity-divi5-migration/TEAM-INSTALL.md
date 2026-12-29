# furiosity-divi5-migration — Team install

Gives every teammate the same controlled Divi 4 → Divi 5 staging migration workflow: inventory, Lighthouse baselines, conversion remediation, rendered QA, and production turnover/runbook. Invoke by asking for a Divi 5 migration, upgrade, conversion, or pre/post migration validation. The skill asks for any missing inputs (staging URL, SSH alias) — do not paste a filled prompt template.

**Runtime:** local Devin CLI/Desktop or a Devin cloud session with Node.js + npm (for the Lighthouse sampler) and Python 3. **Never on Kinsta** (no npm; do not install Lighthouse there). WP-CLI runs on the remote host over SSH.

## Devin team plugin

Install `fsm-web-playbook` from the [Furiosity-Marketing/skills](https://github.com/Furiosity-Marketing/skills) marketplace:

```bash
devin plugins install Furiosity-Marketing/skills#fsm-web-playbook
```

Installing the root meta-plugin also works:

```bash
devin plugins install Furiosity-Marketing/skills
```

Start a new session after installing, then invoke the skill as `/fsm-web-playbook:furiosity-divi5-migration` or ask for a Divi 5 migration/upgrade.

## Per-machine prerequisites (each teammate, once)

1. **Kinsta SSH access** — your own key/aliases in your own SSH config. Agency convention: a `~/.ssh/kinsta_config` file included from `~/.ssh/config`. If you don't have access to a client host, ask the team lead to provision it. Never copy anyone else's keys.
2. **Node.js + npm** — for the Lighthouse sampler, which installs into the project's report folder on first use (`npm install --ignore-scripts`, guided by the skill).
3. **Python 3** — standard on macOS; used by the inventory comparison and SSH site-route helpers.
4. **A browser workflow** — the [Browser MCP](https://browsermcp.io) extension in your own Chrome if rendered verification needs your logins/sessions (pair it once via the toolbar icon), or the team's configured cloud browser MCP for anonymous verification.

## Package

```
furiosity-divi5-migration/
├── SKILL.md                  # the orchestrating migration workflow (phases 0–10)
├── TEAM-INSTALL.md
├── references/
│   ├── conversion-defect-catalog.md    # known Divi 5.20-era conversion defects
│   ├── turnover-report-template.md     # staging turnover report structure
│   ├── wordpress-site-access.md        # SSH routing, remote WP-CLI, Kinsta cache purging
│   ├── divi5-editing.md                # agency Divi 5 editing rules (wp_slash, presets, classes)
│   ├── lighthouse-sampling.md          # baseline sampling + interpretation rules
│   └── browser-verification.md         # rendered QA evidence gathering
└── scripts/
    ├── divi5-inventory.php                  # read-only pre-migration inventory (WP-CLI eval-file)
    ├── divi5-scan-legacy-content.php        # read-only post-migration legacy scan
    ├── divi5-html-stripping-scan.php        # read-only Code-module HTML stripping scan
    ├── divi5-icon-scan.php                  # read-only icon entity scan
    ├── divi5-fix-icon-case.php              # remediation (dry-run default, gated apply)
    ├── divi5-restore-code-html-auto.php     # remediation (dry-run default, gated apply)
    ├── divi5-repair-social-link-targets.php # remediation (dry-run default, gated apply)
    ├── compare-lighthouse.py                # before/after Lighthouse comparison report
    ├── site-route.py                        # SSH alias lookup + validated route cache
    └── lighthouse/
        ├── lighthouse-sampler.mjs           # repeatable Lighthouse sampling runner
        └── package.json                     # runner deps (lighthouse, playwright-core)
```

## Artifacts

Default: `reports/<client>-divi5-migration-YYYY-MM-DD/` under the current workspace on the machine running the agent. Never write reports onto Kinsta or inside the public web root. Add `reports/` to the workspace `.gitignore` when the workspace is a git repo.

## Safety shape

The skill is read-only against production by default. Conversion happens only on verified staging. Remediation scripts dry-run unless both their script-specific `*_APPLY=1` flag and `DIVI5_STAGING_CONFIRMED=1` are set after WP-CLI identity verification. Production deployment is a separate explicit approval after the staging turnover package is reviewed.
