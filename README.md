# GEO & AI-Agent Readiness Kit for WordPress

[![WordPress](https://img.shields.io/badge/WordPress-6.4%2B-21759b.svg)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-GPLv2%2B-blue.svg)](LICENSE)

Make your WordPress site **AI-ready** for **ChatGPT, Claude, Perplexity, Gemini**, and autonomous AI agents.

**GEO & AI-Agent Readiness Kit** is a lightweight, zero-bloat WordPress plugin that implements the [`llmstxt.org`](https://llmstxt.org/) specification, serves clean Markdown mirrors aligned with the official [`WordPress/ai`](https://github.com/WordPress/ai) architecture, and tracks AI crawler visits without cookies or external scripts.

---

## Features

- **Dynamic `/llms.txt` & `/llms-full.txt`**
  - Automatically generates an AI-friendly site index at `/llms.txt` and a full Markdown context export at `/llms-full.txt`.
  - Cached with WordPress Transients (6-hour TTL) and automatically invalidated whenever posts are published, updated, or deleted.
- **Clean Markdown Mirror (`?output_format=markdown`)**
  - Converts any public post or page into clean, token-efficient Markdown (`Content-Type: text/markdown`, `X-Robots-Tag: noindex`).
  - Supports **HTTP `Accept: text/markdown` content negotiation** so AI agents receive Markdown automatically without changing URLs.
- **Machine-Readable Discovery Tags**
  - Injects `<link rel="llms-txt">` and `<link rel="alternate" type="text/markdown">` into `<head>` for automatic agent discovery.
- **Lightweight AI Bot Analytics**
  - Detects and logs visits from 15+ major AI crawlers (`GPTBot`, `OAI-SearchBot`, `ChatGPT-User`, `ClaudeBot`, `Claude-Web`, `PerplexityBot`, `Google-Extended`, `Applebot-Extended`, `Meta-ExternalAgent`, `Bytespider`, `CCBot`, `Cohere`, `Diffbot`).
  - Stored in a lean, indexed custom table (`wp_geo_ai_bot_logs`) with zero frontend JS, zero cookies, and zero external dependencies.
- **REST API Agent Manifest**
  - Exposes `/wp-json/geo-ai/v1/manifest` for AI agents and MCP servers to inspect available endpoints.
- **Clean Uninstall**
  - Removes all plugin options, transients, and the custom bot log table cleanly upon uninstallation.

---

## Installation

### Option 1: Upload ZIP in WordPress Admin
1. Download `geo-ai-readiness-kit.zip` from the [Releases](../../releases) page.
2. In WordPress Admin, go to **Plugins → Add New → Upload Plugin**.
3. Upload the ZIP file and click **Activate**.
4. Open **Settings → GEO & AI Readiness** to configure endpoints and view bot analytics.

### Option 2: Manual / Git Clone
```bash
cd wp-content/plugins
git clone https://github.com/ryanhidajat/geo-ai-readiness-kit.git
```
Then activate **GEO & AI-Agent Readiness Kit** from **Plugins** or via WP-CLI:
```bash
wp plugin activate geo-ai-readiness-kit
```

---

## Quick Verification

Test the endpoints right after activation using `curl`:

```bash
# 1. Fetch /llms.txt and simulate an OpenAI GPTBot crawl
curl -A "GPTBot/1.0" https://your-site.com/llms.txt

# 2. Fetch /llms-full.txt
curl https://your-site.com/llms-full.txt

# 3. Fetch any post as clean Markdown via query param
curl "https://your-site.com/hello-world/?output_format=markdown"

# 4. Fetch any post as clean Markdown via HTTP Accept negotiation
curl -H "Accept: text/markdown" https://your-site.com/hello-world/

# 5. Inspect the public AI Agent Manifest
curl https://your-site.com/wp-json/geo-ai/v1/manifest
```

Then open **Settings → GEO & AI Readiness → AI Bot Analytics** to see the logged `GPTBot` visit.

---

## Architecture

```text
geo-ai-readiness-kit/
├── geo-ai-readiness-kit.php        # Plugin bootstrap, defaults, activation/deactivation hooks
├── uninstall.php                   # Clean removal of options, transients, and DB table
├── readme.txt                      # WordPress.org plugin directory readme
├── assets/
│   └── admin.css                   # Admin dashboard styles
└── includes/
    ├── class-llms-txt.php          # /llms.txt & /llms-full.txt generator + transient cache
    ├── class-markdown-mirror.php   # HTML-to-Markdown renderer, Accept negotiation, <head> links
    ├── class-bot-tracker.php       # AI crawler detection & lean DB logger
    ├── class-rest-api.php          # /wp-json/geo-ai/v1/manifest & /stats endpoints
    └── class-settings.php          # Tabbed Settings & AI Bot Analytics UI
```

---

## Roadmap

- [ ] Per-post metabox: *Exclude from `/llms.txt` & AI Markdown Mirror*
- [ ] Custom `robots.txt` AI crawler policy rules (Allow / Disallow per bot)
- [ ] CSV / Webhook export for AI Bot Analytics (Notion, Slack, Telegram)
- [ ] WordPress Abilities API & MCP Adapter integration

---

## Author & Links

- **GitHub Profile:** [github.com/ryanhidajat](https://github.com/ryanhidajat)
- **Website:** [kertakoffie.com](https://kertakoffie.com)
- **Repository:** [ryanhidajat/geo-ai-readiness-kit](https://github.com/ryanhidajat/geo-ai-readiness-kit)

---

## License

Released under the [GNU General Public License v2.0 or later](LICENSE).
