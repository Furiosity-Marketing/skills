# Browser verification reference

How to gather rendered evidence during migration QA. HTTP 200 responses, database state, and DOM snapshots alone are not verification — migration QA needs what the user actually sees.

## Which browser workflow

Use whatever browser MCP is configured in the current environment:

- **Local machine with the Browser MCP extension** (`browsermcp` server): drives tabs inside the user's real Chrome, inheriting the user's logins and sessions. Preferred when logged-in verification or the user's existing sessions matter. Each teammate needs the extension installed and paired on their own machine — if `browser` calls report a pairing code, tell the user to click the Browser MCP toolbar icon and press **Allow** with the matching code (one-time per machine).
- **Cloud sessions / no extension**: use the configured alternative (for example a Playwright or chrome-devtools MCP) with an anonymous browser context. Note in the evidence that verification was anonymous.

Do not install another browser driver or write an automation script to substitute for a working browser MCP.

## browsermcp usage (when available)

The server exposes one `browser` tool that takes command lines (one command per line, run in order; `help` lists commands). Batch several commands per call.

1. Use `tab list` to see open tabs and `tab new [<url>]` or `goto <url>` to reach the target. `tab select <id>` can take over one of the user's existing tabs; never select unrelated tabs, and note that a user tab you select moves into the agent group.
2. Use `snapshot [-i]` for the accessibility tree with `e`-refs, or target elements directly by Playwright locator (`getByRole`, `getByLabel`, `getByText`) or CSS selector. Interact with `click`, `fill`, `type`, `press`, `select`, `check`, `hover`, `scroll`, `wait`. Re-snapshot after navigation or major page change; stale refs error clearly.
3. Use `screenshot` (viewport or `--full`) to judge layout, typography, clipping, icon glyphs, spacing regressions, and visual correctness. A successful response or DOM snapshot alone is not visual verification.
4. For failures, use `console [--errors]`, `requests [--filter "..."]`, and `request <id> [--body]`. Read a specific failed request rather than dumping all payloads. Redact sensitive data in reports.
5. `eval "<function>"` runs page JavaScript — use only for a specific DOM/computed-style question or an operation permitted by the user's request; it does not confer authority for unrelated changes.

Use the live tool schema Devin presents for exact parameters.

## Execution boundary

With the user's real browser, real sessions apply — extra care. On live sites, do not submit real customer forms, purchases, messages, or destructive actions merely to test a page. Migration QA verifies forms visually without submitting. Preserve the requested production/staging scope.

The user can watch and stop agents anytime via the Browser MCP toolbar popup. Agents can never close a tab they didn't open.

## What migration QA must capture

Per page/template checked, record:

- viewport size(s) tested — desktop, tablet, mobile at minimum for key templates;
- horizontal overflow, broken images, icon glyph rendering, spacing regressions;
- menu open/close behavior and key link targets;
- protected/conditional content state (hidden anonymously);
- console errors and failing network assets;
- comparison notes against baseline captures, separating pre-existing issues from migration regressions.
