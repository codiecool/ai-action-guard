# Contributing / ship checklist

## Local develop

1. Junction or copy into Local WP `wp-content/plugins/ai-action-guard`
2. Activate and use `ai-bot` + Application Password for tests

## Before GitHub push

```powershell
cd "d:\my work\ai-action-guard"
git status
git remote add origin https://github.com/YOUR_USER/ai-action-guard.git
git push -u origin main
```

## Before wordpress.org

1. [docs/PLUGIN-CHECK.md](PLUGIN-CHECK.md)  
2. [docs/SCREENSHOTS.md](SCREENSHOTS.md) — save PNGs under `.wordpress-org/`  
3. [docs/WPORG-CHECKLIST.md](WPORG-CHECKLIST.md)  

Do not include `landing/`, `docs/`, or `.git` in the plugin ZIP uploaded to .org (see `.distignore`).
