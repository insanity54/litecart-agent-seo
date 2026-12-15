# Agent SEO Add-on — AGENTS.md

## Overview

Makes a LiteCart store easy for search engines, LLMs, and agents to
find, crawl, and index. Purely additive: three files, no database
changes, no admin module, no vmods.

How each piece works:

- `robots.txt` — static file in the store root. LiteCart's `.htaccess`
  serves physical files before rewriting to `index.php`, so Apache
  returns it directly.
- `includes/routes/url_sitemap.inc.php` — route class (mirrors core's
  `url_mcp`): pattern `#^sitemap\.xml$#` → page `feeds/sitemap.xml`
  with `'redirect' => false`, so LiteCart's built-in sitemap feed is
  served at the conventional root URL without a redirect. Add-on
  route classes are glob-loaded from `includes/routes/url_*.inc.php`
  and matched before the default catch-all route, so no `.htaccess`
  change is needed.
- `llms.txt` — static, curated markdown summary for LLM/agent
  consumers. Hand-edited when the catalog changes; deliberately omits
  test/internal products even if they are live in the store.

## File Map

| Path in repository                               | Installs to                                   | Purpose |
| ---------------------------------------------- | --------------------------------------------- | ------- |
| `public_html/robots.txt`                         | `robots.txt`                                  | Crawl rules + sitemap pointer |
| `public_html/llms.txt`                           | `llms.txt`                                    | Agent-readable store summary |
| `public_html/includes/routes/url_sitemap.inc.php` | `includes/routes/url_sitemap.inc.php`         | `/sitemap.xml` → built-in feed |

`AGENTS.md` and `README.md` at the repository root never ship to the store.

## Caveats

- LiteCart instantiates **every** `url_*.inc.php` class on every
  request (`route::load()` in `index.php`). A syntax error or class
  name mismatch in the route file breaks the whole storefront — lint
  with `php -l` and test locally before deploying anywhere.
- The route depends on LiteCart's built-in feed page
  (`pages/feeds/sitemap.xml.inc.php`). If a future LiteCart version
  moves it, update the `page` value here.
- `robots.txt` `Disallow` paths assume default single-language URLs;
  multi-language stores with URL prefixes need adjusted paths.
