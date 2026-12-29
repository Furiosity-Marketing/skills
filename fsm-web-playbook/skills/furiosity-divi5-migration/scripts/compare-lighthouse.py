#!/usr/bin/env python3
"""Compare two lighthouse-summary.json files produced by lighthouse-sampler.mjs.

Usage:
  python3 compare-lighthouse.py BEFORE_SUMMARY_JSON AFTER_SUMMARY_JSON OUTPUT_MD

The comparison is keyed by URL path+query rather than hostname so production
baseline URLs can be compared with equivalent staging hostnames.
"""

import json
import sys
from pathlib import Path
from urllib.parse import urlparse

METRICS = [
    ("performance", "Performance", "higher"),
    ("accessibility", "Accessibility", "higher"),
    ("bestPractices", "Best practices", "higher"),
    ("seo", "SEO", "higher"),
    ("fcpMs", "FCP", "lower"),
    ("lcpMs", "LCP", "lower"),
    ("tbtMs", "TBT", "lower"),
    ("cls", "CLS", "lower"),
    ("speedIndexMs", "Speed Index", "lower"),
    ("ttfbMs", "TTFB", "lower"),
    ("interactiveMs", "Interactive", "lower"),
    ("totalBytes", "Page weight", "lower"),
    ("requestCount", "Requests", "lower"),
]


def load(path):
    with open(path, "r", encoding="utf-8") as handle:
        return json.load(handle)


def url_key(url):
    parsed = urlparse(url)
    key = parsed.path or "/"
    if parsed.query:
        key += "?" + parsed.query
    return key


def fmt(metric, value):
    if value is None:
        return "—"
    if metric.endswith("Ms"):
        if value >= 1000:
            return f"{value / 1000:.2f}s"
        return f"{value:.0f}ms"
    if metric == "totalBytes":
        return f"{value / 1024 / 1024:.2f}MB"
    if metric == "cls":
        return f"{value:.3f}"
    if isinstance(value, float) and not value.is_integer():
        return f"{value:.2f}"
    return str(int(value))


def numeric(value):
    return value if isinstance(value, (int, float)) else None


def delta_text(metric, before, after):
    before = numeric(before)
    after = numeric(after)
    if before is None or after is None:
        return "—"
    delta = after - before
    direction = "higher" if metric in {"performance", "accessibility", "bestPractices", "seo"} else "lower"
    good = delta > 0 if direction == "higher" else delta < 0
    if abs(delta) < 1e-9:
        marker = "="
    elif good:
        marker = "↑"
    else:
        marker = "↓"
    if metric.endswith("Ms"):
        sign = "+" if delta > 0 else ""
        return f"{marker} {sign}{delta / 1000:.2f}s" if abs(delta) >= 1000 else f"{marker} {sign}{delta:.0f}ms"
    if metric == "totalBytes":
        sign = "+" if delta > 0 else ""
        return f"{marker} {sign}{delta / 1024 / 1024:.2f}MB"
    if metric == "cls":
        sign = "+" if delta > 0 else ""
        return f"{marker} {sign}{delta:.3f}"
    sign = "+" if delta > 0 else ""
    return f"{marker} {sign}{delta:.2f}".rstrip("0").rstrip(".")


def per_page_map(summary):
    rows = {}
    for row in summary.get("perPage", []):
        if row.get("formFactor") != "mobile":
            continue
        rows[url_key(row.get("url", ""))] = row
    return rows


def main():
    if len(sys.argv) != 4:
        print(__doc__.strip(), file=sys.stderr)
        return 2

    before_path = Path(sys.argv[1])
    after_path = Path(sys.argv[2])
    out_path = Path(sys.argv[3])
    before = load(before_path)
    after = load(after_path)

    lines = []
    lines.append("# Lighthouse before/after comparison")
    lines.append("")
    lines.append(f"- Before: `{before_path}`")
    lines.append(f"- After: `{after_path}`")
    lines.append(f"- Before target: `{before.get('target', '')}`")
    lines.append(f"- After target: `{after.get('target', '')}`")
    lines.append(f"- Runs per URL: before `{before.get('runs', '')}`, after `{after.get('runs', '')}`")
    lines.append("")
    lines.append("Values below use the mobile per-URL medians aggregated by the sampler. Compare exact methodology before treating differences as regressions; cache state, basic auth, hostname, time of day, and third-party consent behavior can affect lab results.")
    lines.append("")

    for aggregate_name in ["median", "mean"]:
        lines.append(f"## Mobile aggregate {aggregate_name}")
        lines.append("")
        lines.append("| Metric | Before | After | Delta |")
        lines.append("| --- | ---: | ---: | ---: |")
        for metric, label, _direction in METRICS:
            b = before.get("aggregates", {}).get("mobile", {}).get(metric, {}).get(aggregate_name)
            a = after.get("aggregates", {}).get("mobile", {}).get(metric, {}).get(aggregate_name)
            lines.append(f"| {label} | {fmt(metric, b)} | {fmt(metric, a)} | {delta_text(metric, b, a)} |")
        lines.append("")

    bmap = per_page_map(before)
    amap = per_page_map(after)
    common = sorted(set(bmap) & set(amap))
    missing_after = sorted(set(bmap) - set(amap))
    missing_before = sorted(set(amap) - set(bmap))

    lines.append("## Per-page mobile comparison")
    lines.append("")
    lines.append("| Path | Perf before | Perf after | Δ Perf | LCP before | LCP after | Δ LCP | CLS before | CLS after |")
    lines.append("| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |")
    for key in common:
        b = bmap[key]
        a = amap[key]
        lines.append(
            "| {} | {} | {} | {} | {} | {} | {} | {} | {} |".format(
                key,
                fmt("performance", b.get("performance")),
                fmt("performance", a.get("performance")),
                delta_text("performance", b.get("performance"), a.get("performance")),
                fmt("lcpMs", b.get("lcpMs")),
                fmt("lcpMs", a.get("lcpMs")),
                delta_text("lcpMs", b.get("lcpMs"), a.get("lcpMs")),
                fmt("cls", b.get("cls")),
                fmt("cls", a.get("cls")),
            )
        )
    lines.append("")

    if missing_after or missing_before:
        lines.append("## URL matching warnings")
        lines.append("")
        for key in missing_after:
            lines.append(f"- Present before but missing after: `{key}`")
        for key in missing_before:
            lines.append(f"- Present after but missing before: `{key}`")
        lines.append("")

    lines.append("## Audit failures")
    lines.append("")
    lines.append(f"- Before failures: {len(before.get('failures', []))}")
    lines.append(f"- After failures: {len(after.get('failures', []))}")
    lines.append("")
    lines.append("Legend: `↑` means movement in the desirable direction, `↓` means movement in the undesirable direction, `=` means unchanged. This is a directional lab comparison, not a guarantee of field-performance movement.")

    out_path.parent.mkdir(parents=True, exist_ok=True)
    out_path.write_text("\n".join(lines) + "\n", encoding="utf-8")
    print(f"wrote {out_path}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
