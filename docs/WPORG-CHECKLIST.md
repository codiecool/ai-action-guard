# WordPress.org submission checklist

## Assets (this repo)

Place these in the plugin SVN `assets/` folder when submitting:

| File | Path in repo |
|------|----------------|
| Banner | [`.wordpress-org/banner-772x250.png`](../.wordpress-org/banner-772x250.png) |
| Icon | [`.wordpress-org/icon-128x128.png`](../.wordpress-org/icon-128x128.png) |

Optional later: `banner-1544x500.png` (HiDPI), `screenshot-1.png` …

## Before submit

1. Run [Plugin Check](https://wordpress.org/plugins/plugin-check/) on a staging site
2. Confirm `readme.txt` Stable tag matches plugin header version
3. Test activate / deactivate / uninstall
4. Create wordpress.org account + request plugin review
5. Do **not** commit license stub as “real” billing — disclose freemium clearly

## Marketing

- Landing: [`landing/index.html`](../landing/index.html) — open locally or host on GitHub Pages
- Demo script: [`DEMO-VIDEO-SCRIPT.md`](DEMO-VIDEO-SCRIPT.md)
