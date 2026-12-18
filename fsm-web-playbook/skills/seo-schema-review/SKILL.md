---
name: seo-schema-review
description: Review an AI SEO JSON-LD schema task/deliverable against what was actually requested and implemented on the live page(s). Use when the user shares a schema task line item (spreadsheet row with page URL(s), a description of requested schema types like "Organization, medical organization schema, service schema, areas served schema for each county, local business schema for each location", and often validator.schema.org links) and asks to review, audit, validate, or QA the implementation. Also trigger on "review this schema task", "audit the JSON-LD", "validate this SEO schema request", or when the user is working through a batch/queue of these tasks.
---

# SEO Schema Task Review

Reviews whether the JSON-LD structured data actually live on a page matches what a task line item promised, and flags structural or Rich-Results defects. Built from a review pattern that caught: a "local business schema for each location" line item that only had ONE LocalBusiness node sitewide despite 34 real location pages existing, a dangling `@id` reference that broke logo resolution, and Service schema duplicated identically across every page.

## Input format

Tasks typically arrive as a spreadsheet row with columns like:

`Year | Month | Page(s)/Section | URL(s) | Deliverable description | Units | Category | Requested schema types (free text) | Validator link(s)`

Example:
> 2026 May Homepage & About Page https://example.org/, https://example.org/about/ Optimized JSON-LD Schema (1 unit) 2 General Entity Building Organization, medical organization schema, service schema, areas served schema for each county, local business schema for each location

Parse out of the row (or freeform description):
1. **Target URL(s)** — every page this task's schema should live on.
2. **Requested schema types** — split the free-text list into discrete checklist items. Pay special attention to plural/"for each X" phrasing (e.g. "for each county", "for each location", "for each service category") — these mean one schema instance PER entity, not one instance total. This exact distinction is the most common gap.
3. Any validator links given — use them, but don't stop there; the schema.org validator only checks JSON syntax, not whether the content actually matches the request or whether `@id` references resolve.

If the user hands you a batch (e.g. "here are 20 of these"), process one at a time and keep a running scorecard (Pass / Pass with fixes needed / Fail) rather than writing 20 full reports — ask whether they want full detail on every one or just the ones with issues.

## Step 1 — Pull the live JSON-LD

Direct HTTP fetch (curl or a generic web fetch) is often blocked or gives you HTML-as-markdown with `<script>` tags stripped. Use the browser instead:

1. Open the target URL with the available browser automation tool (for example Devin's browser tools or the configured browser MCP).
2. Extract every JSON-LD block by running this in the page context:

```js
globalThis.__collectJsonLd = () => {
  const scripts = Array.from(document.querySelectorAll('script[type="application/ld+json"]'));
  const parsed = scripts.map((script, scriptIndex) => {
    try {
      return { scriptIndex, data: JSON.parse(script.textContent) };
    } catch (error) {
      return { scriptIndex, error: error.message };
    }
  });

  const graphWrapperKeys = new Set(['@context', '@graph', '@id', '@index']);
  const jsonLdKeywords = new Set([
    '@base', '@container', '@context', '@direction', '@graph', '@id', '@import', '@included',
    '@index', '@json', '@language', '@list', '@nest', '@none', '@prefix', '@propagate',
    '@protected', '@reverse', '@set', '@type', '@value', '@version', '@vocab'
  ]);

  const expand = (value, scriptIndex) => {
    const items = Array.isArray(value) ? value : [value];
    return items.flatMap(item => {
      if (!item || typeof item !== 'object') return [];
      if (item['@graph']) {
        const children = expand(item['@graph'], scriptIndex);
        const graphContainerOnly = Object.keys(item).every(key =>
          graphWrapperKeys.has(key) || (/^@[A-Za-z]+$/.test(key) && !jsonLdKeywords.has(key))
        );
        return [...(graphContainerOnly ? [] : [{ ...item, _scriptIndex: scriptIndex }]), ...children];
      }
      return [{ ...item, _scriptIndex: scriptIndex }];
    });
  };

  const nodes = parsed.flatMap(entry => entry.error ? [] : expand(entry.data, entry.scriptIndex));
  const parseErrors = parsed
    .filter(entry => entry.error)
    .map(({ scriptIndex, error }) => ({ scriptIndex, error }));

  return { numScripts: scripts.length, parseErrors, nodes };
};

JSON.stringify((() => {
  const result = globalThis.__collectJsonLd();
  return {
    numScripts: result.numScripts,
    numNodes: result.nodes.length,
    parseErrors: result.parseErrors,
    types: result.nodes.map(node => node['@type'])
  };
})(), null, 2);
```

3. Pull specific nodes for inspection as needed, e.g.:

```js
JSON.stringify(globalThis.__collectJsonLd().nodes.filter(node => {
  const types = Array.isArray(node['@type']) ? node['@type'] : [node['@type']];
  return types.includes('Organization');
}), null, 2);
```

The first extraction defines `globalThis.__collectJsonLd`; rerun it after navigating because each page has its own browser context and schema nodes. Repeat for every URL in the task, and for a couple of pages the task DIDN'T list but structurally should have matching schema (see Step 3).

## Step 2 — Structural validation

For each URL, run it through `https://validator.schema.org/#url=<encoded-url>` in the browser (navigate, wait ~5s for it to load, read the page text or screenshot the right-hand "Detected" panel). Note errors, warnings, and total item count. Zero errors/warnings only means the JSON is syntactically valid schema.org — it does NOT mean it matches what was requested or that it's Rich-Results eligible. Don't let a clean validator run substitute for the checklist below.

## Step 3 — Checklist match: requested vs. found

Build a table: requested type → found on page? → matches "for each X" granularity?

For any "for each [entity]" requirement, verify actual completeness, not just that the pattern exists once:
- Find the real count of that entity on the site (county list, location directory, service category list, sitemap.xml entries for the relevant post type — e.g. `/location-sitemap.xml`, `/county-sitemap.xml`, `/service-sitemap.xml`).
- Compare that count against how many distinct schema instances actually exist for that entity type across the site.
- If the site has N physical locations but only 1 LocalBusiness node (usually the HQ, reused sitewide), that's a fail on that line item even though "local business schema" nominally exists.
- Spot-check at least 2-3 individual entity pages directly (e.g. two different location pages), not just the URLs named in the task — sitewide-injected schema often only reflects the flagship page and silently omits the rest.

Common single-instance types to sanity check this way: LocalBusiness/ProfessionalService per location, Service per service page, and AdministrativeArea/areaServed entries per county or region actually served (cross-check against the client's own service-area page or footer list).

## Step 4 — Common defects to actively hunt for

- **LocalBusiness without a storefront**: if a business or location has no local storefront address, `LocalBusiness` (or a subtype such as `ProfessionalService`) is the wrong type, even if the task line item asks for it. Flag it and recommend `Organization` plus `Service` with `areaServed`. Don't recommend adding an address just to satisfy the type. An address in JSON-LD alone doesn't prove a storefront: check whether the page shows it, and ask the user if unclear.

These caught real issues before and are worth checking every time, even if not explicitly requested:

- **Dangling `@id` references**: any property that's `{"@id": "...#something"}` — confirm a node with that exact `@id` actually exists somewhere in the document. A broken reference (e.g. `logo: {"@id":"#logo"}` when the real node is `"#organizationLogo"`) silently fails to resolve for consumers like Google's Knowledge Panel, even though schema.org's validator won't flag it (it only checks structure, not reference resolution).
- **Sitewide duplication/bloat**: pull the JSON-LD on two unrelated pages (e.g. homepage and an About or blog page) and diff the node lists. If an identical 40+ item Service (or similar) list is injected on every single page regardless of relevance, flag it as bloat even if technically "present."
- **Type inconsistency across pages**: does `MedicalOrganization`/`LocalBusiness`/whatever combined type appear only on the flagship page, while other pages that should carry it (e.g. individual clinic/location pages) only get a generic `Organization` fallback with no local address, phone, or hours?
- **Reused generic data on specific pages**: does a location-specific page show the HQ's address/phone instead of its own?
- **Missing `areaServed`, `offers`, or `serviceType`** on Service nodes when the task asked for service schema with location or category ties.

## Step 5 — Rich Results eligibility (in addition to schema.org structural validity)

For each type actually present, check it against Google's *required* (not just recommended) properties for that rich result — being schema.org-valid doesn't guarantee eligibility. Quick reference for the types that come up most in these tasks:

- **LocalBusiness / ProfessionalService**: requires `name` and `address`; include as complete a `PostalAddress` as possible. `image` and `logo` are useful quality signals but are not required for standard local-business eligibility. Recommended: `telephone`, `openingHoursSpecification`, `geo`, `priceRange`.
- **Organization**: Google lists no required properties. Add every relevant available property, especially `name`, `url`, and a resolvable `logo`; recommended: `sameAs`, `contactPoint`.
- **MedicalOrganization**: do not inherit LocalBusiness requirements merely because the organization is medical. Apply the rules for the exact Google feature and type being evaluated; use LocalBusiness requirements only when the node genuinely represents a physical local business/location and uses a LocalBusiness subtype.
- **Service**: no strict Google rich-result type of its own currently, but for it to be useful it should have `serviceType`, `provider` (resolvable @id), and ideally `areaServed`. A bare `name`/`url`/`provider` triplet is the minimum, not the target.
- **BreadcrumbList**: requires `itemListElement` with at least two `ListItem` entries. Each entry requires `position`; `item` is required except on the final entry, and `name` is required unless the `item` Thing supplies it. When the final entry omits `item`, Google uses the containing page URL. A single-item breadcrumb (just "Home") is usually a sign the page's real breadcrumb trail wasn't wired in.

If you're not certain a type qualifies for a live Google rich result, say so explicitly rather than asserting eligibility — Google's own requirements page for that type is the source of truth if the user wants to double check.

## Step 6 — Report format

Mirror this structure (prose, not a wall of bullets, per house style — but a short checklist table is fine for the type-by-type match since it's genuinely tabular data):

1. **What's solid** — requested types that are actually implemented correctly and match the requested granularity.
2. **Gaps vs. scope** — requested types that are missing, only partially implemented, or don't match "for each X" granularity. Be concrete: cite the actual count found vs. the actual count that should exist.
3. **Bugs found** — structural defects (dangling refs, duplication, inconsistency) whether or not they were part of the original ask.
4. **Verdict** — Pass / Pass with fixes needed / Fail, plus one line on what would need to change to pass.

When running a batch of ~20 tasks, keep a running scorecard table (task # | pages | verdict | one-line reason) and only expand to the full 4-part report for tasks that aren't a clean Pass, unless the user asks for full detail on everything.
