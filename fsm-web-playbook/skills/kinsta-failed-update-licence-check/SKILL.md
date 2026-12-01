---
name: kinsta-failed-update-licence-check
description: >-
  Handles Kinsta "Failed Automatic Update" alerts for WordPress plugins. Check
  the plugin licence first with WP-CLI, apply stored keys, and capture renewals
  for the weekly summary.
---

# Kinsta Failed Update Licence Check

Use the affected site, environment, and plugin(s) from the alert. Check licences
before looking at logs, testing for conflicts, or investigating other causes.
Run steps 1–3 per failed plugin. If a step says to stop or leave this skill,
do so only for that plugin and continue with the others in the alert.

## 1. Check the failed plugin first

1. Follow the client-site-access rule. Resolve the affected environment with
   `GET https://api.kinsta.com/v2/sites/<site_id>/environments` with the
   `KINSTA_API_KEY` secret as a bearer token. Use `ssh_connection.ssh_ip.external_ip`
   and `ssh_connection.ssh_port` from that environment, and its SFTP user from
   MyKinsta. Connect with `ssh -i ~/.ssh/kinsta -p <ssh_port> <sftp_user>@<external_ip>`.
   If the key isn't already installed, provision it from `KINSTA_SSH_PRIVATE_KEY`
   at `~/.ssh/kinsta` with mode `600`.
2. From that environment's WordPress root, find the failed plugin's slug with
   `wp plugin list --update=available` (or `wp plugin list` if absent), then run
   `wp plugin get <slug> --field=version` to record its current version.
   An available (or missing) update alone does not establish licence status.
3. If the alert already identifies a missing, invalid, or expired licence, use
   that result without repeating the failed download. Otherwise, retry just the
   affected plugin with `wp plugin update <slug>` and read the result. A licence
   or activation error confirms the licence path. If WP-CLI reports no update
   or an ambiguous download error, check the plugin's displayed licence status
   without reading out its key; a bare HTTP error isn't proof of expiration.
   If the retry updates the plugin, verify the version and stop. If evidence
   points to a non-licence failure, leave this skill and follow the usual update
   triage.

## 2. Apply the stored key

For a confirmed licence failure, go straight to the matching activation step.
Use Devin secret substitution in the browser's licence field (for example,
`${secret:org:ACF_PRO_LICENSE_KEY}`). Never print the key, put it in a command
argument, record the activation, or copy the key into wp-config.php or another
file. Don't dump licence options with WP-CLI.

| Plugin | Stored secret | Activate |
| --- | --- | --- |
| ACF Pro | `secret:org:ACF_PRO_LICENSE_KEY` | **ACF → Updates → Activate** ([ACF docs](https://www.advancedcustomfields.com/resources/how-to-activate/)) |
| WP All Import Pro | `secret:org:WP_ALL_IMPORT_PRO_LICENSE_KEY` | **All Import → Settings → WP All Import License Key → Save License** |
| WP All Export Pro | `secret:org:WP_ALL_EXPORT_PRO_LICENSE_KEY` | **All Export → Settings → WP All Export License Key → Save License** |

Use the plugin's own activation form, not a raw option write that can bypass
activation. The [WP All Import/Export docs](https://www.wpallimport.com/documentation/how-to-install-and-update-wp-all-import-plugins/#license-key)
cover both Pro keys; don't use the Automatic Scheduling key.

Check that the plugin accepted the key, rerun `wp plugin update <slug>`, and
confirm the installed version with `wp plugin get <slug> --field=version`.
Report the old and new versions on success. If WP-CLI reports no update and the
version is unchanged, check whether the alert's target version is already
installed and report “activated, no update available / version unchanged” only
if the plugin showed that it accepted the key; if it rejected the key, report
the sanitized rejection instead. If activation or the retry still
fails, record the sanitized result rather than starting a fresh licence diagnosis.
When alerts name the same plugin on several sites, batch the same fix and verify
the result on each affected environment.

## 3. Queue renewals without a stored key

For Elementor Pro, Events Calendar Pro, WP Offload Media, and FacetWP, don't
troubleshoot a confirmed licence failure further without a stored key. FacetWP
is covered by the Furiosity Marketing agency licence; flag it for agency key
follow-up rather than assuming a client renewal. Also use this route if an
expected stored secret is unavailable.

Add one line per affected site and plugin to the weekly summary, then move on:

`Site (environment) | Plugin | Installed version | Licence state | Renewal or key follow-up`

Report only the observed state (for example, missing, invalid, or expired).
