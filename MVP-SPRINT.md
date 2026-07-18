# AI Action Guard — MVP Sprint (v0.1)

## Locked identity

- **Name:** AI Action Guard  
- **Slug:** `ai-action-guard`  
- **Version:** 0.1.0  

## Sprint checklist (shipped in scaffold)

- [x] DB tables `wp_aag_queue`, `wp_aag_audit`
- [x] Settings: Allow / Ask / Block per family
- [x] Detector: app passwords, watched roles, paranoid mode
- [x] Interceptor: posts, trash/delete, media, options, roles
- [x] Admin: Pending Queue, Audit Log, Settings
- [x] Approve / Reject / Undo
- [x] REST API under `ai-action-guard/v1`
- [x] Free retention cap 7 days + Pro license stub
- [x] Role `aag_ai_agent` on activate

## Next sprint (not in this scaffold)

- [ ] Slack / email digests (Pro)
- [ ] Multisite network mode (Pro)
- [ ] CSV export (Pro)
- [ ] Rich HTML diff UI
- [ ] Soft-block delete without `wp_die` (redirect + admin notice)
- [ ] WordPress.org assets (banner, icon)
