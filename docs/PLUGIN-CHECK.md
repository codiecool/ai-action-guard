# Plugin Check — local run guide

## Install Plugin Check on `my-test`

1. Local → site **my-test** → **WP Admin**  
2. **Plugins → Add New** → search **Plugin Check** (by WordPress Performance Team)  
3. Install + Activate  

## Run it

1. **Tools → Plugin Check** (or **Plugin Check** menu)  
2. Select **AI Action Guard**  
3. Run all categories (especially **Plugin repo** + **Security**)  
4. Fix anything marked **ERROR**; **WARNING** ko bhi ideally clear karo  

## What we already hardened (v0.2.x)

- GPL `LICENSE` file  
- `ABSPATH` guards + `index.php` silencers in directories  
- Input sanitization on settings + `$_SERVER` auth header  
- Capability checks (`manage_options` / `aag_review_actions`)  
- Nonces on approve / reject / undo / settings / export / dismiss  
- Uninstall drops tables, role, crons, notice transients  
- `.distignore` so docs/landing stay out of .org ZIP  

## After Plugin Check

Paste ERROR list here / in chat — we fix remaining items before wordpress.org submit.

## Manual smoke (5 min)

- [ ] Activate / deactivate without fatals  
- [ ] Publish via `ai-bot` → appears in queue  
- [ ] Approve / Reject / Undo  
- [ ] Settings save  
- [ ] Pro key → Export CSV downloads  
- [ ] Uninstall (staging copy) cleans options  
