# AI Action Guard — Product Spec

## Identity

| Field | Value |
|-------|-------|
| Product name | **AI Action Guard** |
| Plugin slug | `ai-action-guard` |
| Text domain | `ai-action-guard` |
| PHP prefix | `aag_` |
| Namespace | `AIActionGuard` |
| Version | 0.2.0 |
| Requires | WordPress 6.4+, PHP 8.0+ |
| License | GPL-2.0-or-later |

## One-liner

Human-approval queue + audit log + undo for AI/MCP/agent writes on WordPress — works alongside any MCP or AI connector.

## Free (WordPress.org)

- Intercept: post publish/update/trash, media delete, selected option updates, role changes
- Soft-held permanent deletes (admin redirect + notice)
- Actor detection: Application Passwords, `aag_ai_agent` role, configurable watched roles
- Per-action-type mode: **Allow** / **Ask first** / **Block**
- Pending queue with human-readable before/after summary
- Audit log + one-click undo
- First-run onboarding checklist
- Retention: **7 days**
- Single site

## Pro (~$79/yr)

- Email daily digests
- Retention **up to 365 days**
- CSV audit export
- Role-based approvers (`aag_review_actions`)
- (Later) Multisite / agency SaaS dashboard

## Dev unlock

Any non-empty **License key** in Settings unlocks Pro while building. Replace with real licensing before public paid launch.
