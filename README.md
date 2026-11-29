# TLDers Theme Core

The setup hub for the TLDers plugin suite. Brand every TLDers tool with your colours, see which plugins are active, create starter pages and a menu in one click, and try everything with demo content you can remove just as easily.

**Requires:** [TLDers Core](https://github.com/tlderscom/tlders-core-wordpress).
**Requirements:** WordPress 6.5+, PHP 8.0+.

## Get started (TLDers → Get Started)
Activating the plugin takes you straight to this page.

1. **Plugins:** every TLDers plugin, whether it's active, and a link to its repository.
2. **Brand:** accent colour, text colour on the accent, corner radius and font (your theme's font, system UI, rounded or serif). These apply to every TLDers tool, card, table, deal, calculator and form through the shared `--tlders-*` CSS variables. Colours are validated as hex values, so nothing else can be injected into the page.
3. **Starter pages:** one page per active tool (WHOIS lookup, DNS, SSL, name generator, hosting directory, comparison, reviews, deals, calculator, data centers, migration checklist, status, disclosure…), added to a **TLDers** menu. You can make the hosting directory your front page. Pages that already exist are kept, and running it again never creates duplicates.
4. **Demo content:** sample hosting providers (with prices, ratings and types), hosting, domain and software deals, two data centers, a domain listing and an announcement bar. The bar is created as a draft so it never appears site-wide unexpectedly. Everything is tagged, and **Remove demo content** deletes exactly those items and nothing else.

Developers can change the plugin list and starter pages with the `tlders_suite_plugins` filter.

## Install
Copy this folder to `wp-content/plugins/tlders-theme-core/` (the folder must be named `tlders-theme-core`), or zip it and upload it in **Plugins → Add New → Upload**. Then activate it.
