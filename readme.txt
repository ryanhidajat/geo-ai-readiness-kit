=== GEO & AI-Agent Readiness Kit ===
Contributors: dewitech
Tags: ai, geo, llms-txt, markdown, seo
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Make your WordPress site AI-ready with /llms.txt, /llms-full.txt, clean Markdown mirrors, and lightweight AI crawler analytics.

== Description ==

GEO & AI-Agent Readiness Kit prepares your WordPress site for Generative Engine Optimization (GEO) and autonomous AI agents (ChatGPT, Claude, Perplexity, Gemini).

Features:
* Dynamic `/llms.txt` and `/llms-full.txt` following the llmstxt.org specification, cached with transients and auto-invalidated on post save.
* Clean Markdown mirror on any post or page via `?output_format=markdown` or HTTP `Accept: text/markdown` content negotiation (aligned with WordPress/ai).
* Automatic `<link rel="llms-txt">` and `<link rel="alternate" type="text/markdown">` discovery tags in `<head>`.
* Lightweight AI Bot Tracker logging visits from GPTBot, OAI-SearchBot, ClaudeBot, PerplexityBot, Google-Extended, Applebot-Extended, and more — no cookies or external scripts.
* Public REST API manifest at `/wp-json/geo-ai/v1/manifest`.

= Links & Credits =
* Source Code & Issues: [GitHub Repository](https://github.com/ryanhidajat/geo-ai-readiness-kit)
* Developer Profile: [Ryan Hidajat on GitHub](https://github.com/ryanhidajat)
* Website: [Kerta Koffie](https://kertakoffie.com)

== Installation ==

1. Upload the `geo-ai-readiness-kit` folder to `/wp-content/plugins/` or install via the `.zip` file in Plugins > Add New.
2. Activate the plugin through the Plugins screen.
3. Configure endpoints and view AI bot analytics under Settings > GEO & AI Readiness.

== Frequently Asked Questions ==

= Does this plugin send any data to external servers? =
No. All `/llms.txt` generation, Markdown conversion, and AI bot tracking run 100% locally on your WordPress database with zero external scripts, cookies, or telemetry.

= Will `/llms.txt` or `?output_format=markdown` cause duplicate content issues in Google Search? =
No. Both `/llms.txt`, `/llms-full.txt`, and Markdown mirror responses send an `X-Robots-Tag: noindex` HTTP header so traditional search engines index your canonical HTML pages.

= Does it clean up its database table when uninstalled? =
Yes. Uninstalling the plugin removes all options, transients, and the custom `geo_ai_bot_logs` table cleanly.

== Changelog ==

= 1.0.0 =
* Initial release.
