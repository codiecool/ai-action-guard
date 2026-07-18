=== AI Action Guard ===
Contributors: aiactionguard
Tags: ai, mcp, security, audit, approval
Requires at least: 6.4
Tested up to: 7.0
Requires PHP: 8.0
Stable tag: 0.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Human-approval queue, audit log, and undo for AI/MCP agent writes on WordPress.

== Description ==

**AI Action Guard** is the governance layer for AI on WordPress.

MCP connectors and AI agents can edit your site. This plugin does not replace them — it sits beside them and makes sure **publish, delete, settings, and role changes** go through a human first when you want them to.

= Features (Free) =

* Intercept publish, trash/delete, media delete, watched options, and role changes
* Detect Application Password / Basic-auth REST traffic and watched roles (including `aag_ai_agent`)
* Per-action modes: Allow / Ask first / Block
* Pending queue with human-readable before/after summary
* Soft-held deletes (redirect + notice — no scary error page)
* Audit log with one-click undo
* First-run setup checklist
* 7-day retention

= Pro =

* Daily email digest when actions are pending
* Retention up to 365 days
* CSV audit export
* Role-based approvers (non-admin reviewers)

Works alongside any MCP or AI plugin. Filter `aag_is_agent_request` lets connectors mark requests as agent-driven.

== Installation ==

1. Upload the `ai-action-guard` folder to `/wp-content/plugins/`
2. Activate **AI Action Guard**
3. Follow the welcome checklist (AI Agent user + Application Password)
4. Open **AI Action Guard → Settings** and confirm Publish/Delete are **Ask first**

== Frequently Asked Questions ==

= Does this include an MCP server? =

No. AI Action Guard is the approval/audit layer. Use the official WordPress MCP Adapter or any third-party MCP plugin for connectivity.

= Will it block my normal editing? =

By default, only watched roles and Application Password requests are governed. Draft updates default to Allow. Turn on Paranoid mode only if you want every user watched.

= How do I unlock Pro? =

Enter a license key under **AI Action Guard → Settings**. (While building, any non-empty key unlocks Pro features.)

== Screenshots ==

1. Pending Queue with human-readable before/after summary
2. Allow / Ask first / Block modes for publish, delete, and settings
3. Audit log with one-click undo and Pro CSV export
4. First-run setup checklist for AI Agent users

== Changelog ==

= 0.3.0 =
* Modern admin UI: branded header, queue cards, segmented mode controls, refined audit table

= 0.2.2 =
* Plugin Check ERROR fixes: Tested up to 7.0, SQL prepare usage, CSV export without fclose, remove CLI bin from plugin package
* Limit readme tags to 5; add languages folder; drop manual load_plugin_textdomain

= 0.2.1 =
* Hardening for Plugin Check / wordpress.org: LICENSE, sanitization, uninstall cleanup, distignore
* Docs: Plugin Check guide + screenshot capture guide

= 0.2.0 =
* Soft-block permanent deletes with redirect + notice
* Human-readable diff summaries in the queue
* First-run onboarding checklist
* Pro: daily email digest, CSV export, role-based approvers
* WordPress.org banner/icon assets + marketing landing page

= 0.1.0 =
* Initial MVP: queue, audit, undo, settings, REST API
