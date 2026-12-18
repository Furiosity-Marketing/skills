# ai-seo-jsonld-schema — Team install

Gives teammates the same page-specific JSON-LD workflow for WordPress sites using
Yoast SEO or All in One SEO.

Invoke it by asking for JSON-LD/schema work and provide:

1. the target page URL; and
2. general direction or a starting point.

Example:

```text
Improve JSON-LD for https://example.com/services/example/.
Start by adding Service schema and strengthening the visible FAQ.
Do not use external research.
```

The skill asks once for missing required inputs. It always inspects the live
graph, checks page-type and industry gaps, uses content from the provided site
first, and returns a Schema Markup Validator link.

## Devin team plugin

Install `fsm-web-playbook` from the [Furiosity-Marketing/skills](https://github.com/Furiosity-Marketing/skills) marketplace:

```bash
devin plugins install Furiosity-Marketing/skills#fsm-web-playbook
```

Installing the root meta-plugin also works:

```bash
devin plugins install Furiosity-Marketing/skills
```

Start a new session after installing, then invoke the skill as `/fsm-web-playbook:ai-seo-jsonld-schema` or ask for JSON-LD/schema work.

## Package

```text
ai-seo-jsonld-schema/
├── SKILL.md
├── WORKFLOW.md
├── CODE-PATTERNS.md
├── PAGE-TYPES.md
└── TEAM-INSTALL.md
```

## Operational notes

- Work in the client child-theme repository.
- Custom schema belongs in `functions/schema.php`.
- The agent must not edit Yoast, AIOSEO, WordPress core, or the Divi parent theme.
- External factual research is off by default. Grant permission explicitly when
  it is wanted.
- Deployment and cache mutations require separate confirmation when they affect
  production.
- The validator link is for a developer to check **after deployment**. Local code
  changes cannot alter live validator output until deployed.
