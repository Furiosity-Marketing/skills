# <Client> Divi 5 migration staging turnover — YYYY-MM-DD

## TLDR status

**Recommendation:** GO / CONDITIONAL GO / NO-GO

<2–4 sentences stating whether staging is validated, what the recommendation depends on, and whether production work is approved yet. Production work is not approved unless explicitly stated.>

## Environment and validated versions

| Item | Before | Staging validated |
| --- | --- | --- |
| WordPress | | |
| Divi | | |
| Child theme | | |
| PHP | | |
| Key plugins | | |

- Staging URL:
- Production URL:
- SSH alias:
- Multisite/subsite scope:
- Backup/restore owner:
- Proposed maintenance window:

## Scale and migration exposure

- Published posts/pages/CPT objects:
- Attachments/uploads:
- Database size:
- Objects containing Divi legacy shortcodes:
- Theme Builder templates:
- High-risk modules/integrations:
- Premium plugin/license constraints:

## Baseline capture

- Lighthouse artifact:
- URL list artifact:
- Browser/visual baseline artifact:
- Important pre-existing issues intentionally preserved:

## Compatibility scan interpretation

<Clean scan does not equal rendered correctness. Summarize warnings, unused-vs-active third-party modules, custom post types, and any manual decisions.>

## Migration execution summary

- Sites/subsites migrated:
- Migration completion evidence:
- Remaining structural legacy scan result:
- Objects requiring manual completion/investigation:

## Conversion defects found and remediated

| Defect | Evidence | Remediation | Verification |
| --- | --- | --- | --- |
| | | | |

Include exact scripts/options used where applicable. Distinguish generic Divi conversion bugs from site-specific geometry/content repairs.

## Rendered QA evidence

- Desktop/tablet/mobile checks:
- Conditional/protected content anonymous:
- Conditional/protected content authenticated:
- Forms visually checked, not submitted:
- Events/CPT/archive/search/filter/catalog checks:
- Menus/footer/social links:
- Embeds/media/icons/sliders/maps/social feeds:
- Multisite/subsite checks:
- Console/network issues:

## Lighthouse comparison

Artifact: `<path>`

| Metric | Before | After | Delta |
| --- | ---: | ---: | ---: |
| Performance | | | |
| Accessibility | | | |
| Best practices | | | |
| SEO | | | |
| FCP | | | |
| LCP | | | |
| TBT | | | |
| CLS | | | |
| Page weight | | | |

Methodology caveats: cache state, staging basic auth/noindex, third-party consent, time of day, and non-like-for-like TTFB where applicable.

## Remaining non-blockers / technical debt

1.
2.
3.

## Production rollback plan

- Host backup/snapshot:
- Restore owner:
- Rollback trigger:
- Do not rely on Divi “Restore Divi 4 Content” as primary rollback.

## Production deployment runbook

1. Freeze editor access.
2. Confirm backup/restore point.
3. Capture live drift: posts/pages, media, users, comments, form entries, orders, events, settings.
4. Choose deployment scope: full staging push, selective staging push, or host-supported deployment. Do not run the Divi migrator/conversion on production.
5. Confirm the deployment includes the validated plugin/WordPress/Divi/child-theme files as well as the converted content.
6. Deploy the already-converted staging state for every in-scope site/subsite.
7. Confirm converted content is present on production. If unexpected legacy content remains, stop and repair through staging/redeployment rather than converting production.
8. Invalidate Divi static resources/builder caches.
9. Purge Kinsta server/edge/CDN caches.
10. Verify anonymously before reopening editing.
11. Restore/apply preserved live drift without retriggering notifications/feeds.
12. Verify production robots/indexing/canonical host and absence of staging-host references.
13. Run final Lighthouse comparison.
14. Reopen editor access only after critical checks pass.

## Production approval

- Danny approved staging turnover on:
- Danny approved production deployment on:
- Production deployment completed on:

## Artifact index

- Inventory:
- Baseline Lighthouse:
- Compatibility scan:
- Post-migration scans:
- Remediation logs:
- QA evidence:
- Final staging Lighthouse:
- Comparison report:
- Production verification, if applicable:
