# Lighthouse sampling reference

How to run repeatable Lighthouse samples for migration baselines. This is a focused performance baseline method, not a full site QA audit.

## Runtime boundary

- Run on the agent machine (local Mac or cloud session with Node.js). Never install or run npm, Playwright, or Lighthouse on a Kinsta server.
- Audit only public front-end URLs. Do not audit `wp-admin`, login/logout, preview, cart/checkout, payment, donation, or form-submission endpoints.
- Do not submit forms or interact with sensitive behavioral-health/client data.
- Production sampling is read-only but does create page-load traffic. Keep samples bounded.

## Runner setup

The runner lives in this skill at `scripts/lighthouse/lighthouse-sampler.mjs`. Dependencies are not vendored — set up once per migration project, from the report root:

```sh
mkdir -p runner
cp <skill-dir>/scripts/lighthouse/lighthouse-sampler.mjs <skill-dir>/scripts/lighthouse/package.json runner/
cd runner && npm install --ignore-scripts && cd ..
```

Then invoke as `node runner/lighthouse-sampler.mjs …`. The copy keeps the install out of the shared plugin cache (which plugin updates can wipe) and inside the project artifacts.

Formal baseline example:

```sh
node runner/lighthouse-sampler.mjs \
  --url https://example.org/ \
  --sample-size 10 \
  --runs 2 \
  --form-factor mobile \
  --out /path/to/reports/example-lighthouse-pre-migration
```

Prefer `--runs 2` for a bounded baseline and `--runs 3` for a final/high-stakes comparison. Mobile is the default because it is usually the constraining case. Use `--form-factor both` only when the extra runtime and production requests are justified.

The runner preserves one Chrome instance across the sample so cache behavior remains comparable across before/after runs. It restarts Chrome after timeout/crash-like failures and treats an unresponsive audit as a recorded failure after a bounded timeout instead of hanging the whole run.

## URL selection

- If the user supplies key pages, pass them with `--urls` as a comma-separated list or `--urls-file`.
- Otherwise the script discovers same-origin URLs from `/wp-sitemap.xml` or `/sitemap_index.xml`, prioritizes a diverse sample across pages and custom post types, and caps the sample with `--sample-size`.
- Preview discovery without auditing by adding `--print-urls-only`.
- Review the selected URL list before a formal run. Replace or supplement discovery with business-critical URLs such as contact, crisis/help, provider/search, events, donation, or high-traffic landing pages.
- Keep the exact same URL list for before/after comparisons.

## Interpretation

The runner writes raw Lighthouse JSON/HTML, run-level CSV, summary JSON, and a markdown report. Use:

1. Median per URL across repeated runs.
2. Mean and median across sampled pages for the site-level average.
3. Performance score, LCP, FCP, TBT, CLS, Speed Index, TTFB, page weight, and request count.
4. Lighthouse lab runs do not directly measure INP. Treat TBT as the responsiveness proxy unless separate field/interaction data is collected.

Compare only like-for-like runs: same URLs, form factor, runs, throttling method, tool versions, cache methodology, and approximate time of day. Record cache status when exposed in response headers, but do not treat one cache miss as a migration regression.

## Output discipline

- Do not turn this into a full QA report. Note only methodology, aggregate metrics, outliers, failed URLs, and artifacts.
- Do not implement fixes as part of the sampling step unless the user separately authorizes them.
- If Lighthouse cannot audit a URL, record it as a failure rather than silently dropping it from the average.
