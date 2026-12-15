# Agent SEO Add-on — AGENTS.md

## Overview

Makes a LiteCart store easy for search engines, LLMs, and agents to
find, crawl, and index. Implemented as a LiteCart **jobs module**
(Admin → Modules → Jobs) plus a route class and two thin pages.
`robots.txt` and `llms.txt` are **generated dynamically from live
store data, cached in LiteCart's file cache, and regenerated on a
configurable schedule** — never static files.

How each piece works:

- `includes/modules/jobs/job_agent_seo.inc.php` — class `job_agent_seo`
  (mirrors core's `job_cleaner`): `settings()` (status / regen_hours /
  priority), `process($force, $last_run)` regenerates both files into
  the file cache when the interval elapses (invoked by LiteCart's
  `push_jobs` piggyback runner via `mod_jobs`), and `serve()` backs
  the two pages (cache-or-generate). `load_instance()` returns the
  installed module instance via `mod_jobs`, or a defaults-applied
  instance when not yet installed — so the pages serve before
  installation, and 404 only when an installed module is disabled.
- `includes/routes/url_agent_seo.inc.php` — class `url_agent_seo`
  (mirrors core route-class style): `#^sitemap\.xml$#` → page
  `feeds/sitemap.xml`, `#^robots\.txt$#` → `agent_seo/robots`,
  `#^llms\.txt$#` → `agent_seo/llms`, all `'redirect' => false`.
  Add-on route classes are glob-loaded from `includes/routes/` and
  matched before LiteCart's default catch-all route.
- `pages/agent_seo/robots.inc.php` / `llms.inc.php` — thin wrappers:
  load the module class and call `serve()`.

Cache tokens: `agent_seo_robots` / `agent_seo_llms` (file storage,
`domain` dependency, TTL = regeneration interval). Generation pins
the default language (`language::set(settings::get('store_language_code'))`),
mirroring the core sitemap feed.

## File Map

| Path in repository                                        | Installs to                                                  | Purpose |
| ------------------------------------------------------- | ------------------------------------------------------------ | ------- |
| `public_html/includes/modules/jobs/job_agent_seo.inc.php` | `includes/modules/jobs/job_agent_seo.inc.php`                | Jobs module: settings, scheduled generation, serving |
| `public_html/includes/routes/url_agent_seo.inc.php`       | `includes/routes/url_agent_seo.inc.php`                      | `/sitemap.xml`, `/robots.txt`, `/llms.txt` routes |
| `public_html/pages/agent_seo/robots.inc.php`              | `pages/agent_seo/robots.inc.php`                             | Serves generated robots.txt |
| `public_html/pages/agent_seo/llms.inc.php`                | `pages/agent_seo/llms.inc.php`                               | Serves generated llms.txt |

`AGENTS.md` and `README.md` at the repository root never ship to the store.

## Caveats

- LiteCart instantiates **every** `url_*.inc.php` class on every
  request (`route::load()` in `index.php`). A syntax error or class
  name mismatch in the route file breaks the whole storefront — lint
  with `php -l` and test locally before deploying anywhere.
- The `/sitemap.xml` route depends on LiteCart's built-in feed page
  (`pages/feeds/sitemap.xml.inc.php`). If a future LiteCart version
  moves it, update the `page` value in `url_agent_seo`.
- Jobs modules only run when LiteCart's `push_jobs` piggyback fires
  (storefront traffic) — on a store with zero traffic the proactive
  regeneration lags, but the pages' lazy cache-or-generate path keeps
  content fresh regardless.
- `mod_jobs::process()` only stamps `date_processed` when the module
  echoes output; `process()` here echoes only when it actually
  regenerates — that echo-gating is the cadence mechanism, don't
  "fix" it by echoing unconditionally.
- Generation lists **every enabled product** (including test items).
  That's by design (live inventory); hide test products in the
  catalog instead of filtering here.
- `robots.txt` `Disallow` paths assume default single-language URLs;
  multi-language stores with URL prefixes need adjusted paths in
  `generate_robots()`.
