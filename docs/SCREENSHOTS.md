# Screenshots for WordPress.org

WordPress.org expects images in the **SVN assets** folder (not inside the plugin ZIP):

```
assets/
  banner-772x250.png      ← already in .wordpress-org/
  icon-128x128.png        ← already in .wordpress-org/
  screenshot-1.png
  screenshot-2.png
  screenshot-3.png
  screenshot-4.png
```

Recommended size: **1280×960** (or similar 4:3). PNG. No browser chrome if possible (Full Page or clean window).

## Prep (2 minutes)

1. Local site `my-test` running  
2. Admin logged in  
3. Settings → license key `dev` (Pro UI dikhane ke liye)  
4. Pending queue mein kam az kam **1 item** ho:

```
ai-bot → Posts → Add New → title "Screenshot Demo" → Publish
```

Admin → **AI Action Guard → Pending Queue** mein item dikhe.

## Capture list

| File | Screen | Tips |
|------|--------|------|
| `screenshot-1.png` | **Pending Queue** with before/after diff + Approve/Reject | Browser zoom 100%. Crop to content. |
| `screenshot-2.png` | **Settings** — Action modes Ask first | Scroll so modes table visible |
| `screenshot-3.png` | **Audit Log** with Export CSV (Pro) | Approve one item first if empty |
| `screenshot-4.png` | **Onboarding** notice (Plugins or Guard page) | Reset: Settings DB — or deactivate/reactivate after clearing `onboarding_dismissed` |

### Reset onboarding (optional)

In **wp-admin → AI Action Guard** if dismissed already, run in Local Site Shell / phpMyAdmin:

```sql
-- Or use WP-CLI if available:
-- wp option patch update aag_settings onboarding_dismissed false
```

Easier: **Settings** page is enough for shot 2; skip onboarding if dismissed — use **Plugins** list with Guard active as shot 4 instead (plugin row + description).

## readme.txt captions

After you save PNGs into `.wordpress-org/`, add to `readme.txt`:

```
== Screenshots ==

1. Pending Queue with human-readable before/after summary
2. Allow / Ask first / Block modes for publish, delete, and settings
3. Audit log with one-click undo and Pro CSV export
4. First-run setup checklist for AI Agent users
```

## How to capture (Windows)

1. Open the screen full width  
2. `Win + Shift + S` → Rectangle  
3. Paste into Paint → Resize width ~1280 → Save as PNG in `.wordpress-org/`  
4. Or use ShareX / FlameShot for cleaner shots  

## Checklist

- [ ] No personal emails / real license secrets visible  
- [ ] Site title can stay “my test” or change to “Demo Site”  
- [ ] Text readable (not tiny)  
- [ ] Filenames exactly `screenshot-1.png` …  
