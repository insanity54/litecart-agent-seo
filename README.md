# Agent SEO — LiteCart Add-on

A free [LiteCart](https://www.litecart.net) add-on that makes a store
easy for search engines, LLMs, and agents to find, crawl, and index.

LiteCart already ships a sitemap at `/feeds/sitemap.xml`, Product
structured data, and an MCP endpoint. This add-on adds the three
conventional discovery surfaces crawlers and agents probe for — as a
proper **jobs module** (Admin → Modules → Jobs) that **generates the
files dynamically from live store data and caches them**:

- **`/robots.txt`** — generated: allows crawling, points to the
  sitemap, and politely disallows admin/account/checkout paths.
- **`/llms.txt`** — generated: a markdown summary of the store with a
  **live inventory listing** (every enabled product, its price, and a
  short description), catalog links, enabled payment/shipping module
  names, and contact details.
- **`/sitemap.xml`** — serves LiteCart's built-in sitemap feed at the
  conventional root URL (in addition to `/feeds/sitemap.xml`), via a
  route class.

Generation runs on a configurable schedule through LiteCart's built-in
jobs runner (piggybacked on storefront traffic — no system cron
needed). Between runs, requests are served from LiteCart's file
cache; if the cache expires before the job fires, the page regenerates
on demand and re-caches.

## Requirements

- LiteCart 2.7.x (ships the built-in sitemap feed at
  `/feeds/sitemap.xml`, route classes in `includes/routes/`, and the
  jobs module system)

## Installation

1. Copy the contents of this repository's `public_html/` folder into
   your store's `public_html/` folder, keeping the structure:

   - `includes/modules/jobs/job_agent_seo.inc.php`
   - `includes/routes/url_agent_seo.inc.php`
   - `pages/agent_seo/robots.inc.php`
   - `pages/agent_seo/llms.inc.php`

2. In **Admin → Modules → Jobs**, find **Agent SEO** and click
   **Install**.

3. Review the settings (below) and save.

Verify:

- `https://your-store.example/robots.txt` returns the generated rules
- `https://your-store.example/llms.txt` returns your generated summary
  with the current inventory
- `https://your-store.example/sitemap.xml` returns the same XML as
  `/feeds/sitemap.xml`

Until the module is installed, the pages already serve with default
settings (24-hour regeneration), so deploying the files never
interrupts crawling. Installing the module is what puts the schedule
and status under admin control.

## Settings

| Setting | Default | Description |
| ------- | ------- | ----------- |
| Status | On | Enables/disables the module. When disabled, `/robots.txt` and `/llms.txt` stop responding (404). `/sitemap.xml` keeps working — it's an alias to LiteCart's core feed. |
| Regeneration interval (hours) | 24 | How often `robots.txt` and `llms.txt` are regenerated (the inventory listing refresh). Minimum 1. The jobs runner regenerates proactively on this cadence; pages also regenerate lazily if the cache has expired. |
| Priority | 0 | Standard LiteCart jobs-module priority (process order). |

## How it works

- **Jobs module** (`job_agent_seo`): `process()` regenerates both files
  into LiteCart's file cache when the interval has elapsed since the
  last run, and logs what it did (Admin → Modules → Jobs shows the last
  log). Runs are triggered by LiteCart's `push_jobs` piggyback
  mechanism on ordinary storefront traffic.
- **Pages** (`pages/agent_seo/`): serve the cached content; on a cache
  miss/expiry they generate synchronously, cache, and serve — so a
  fresh deploy or a settings change takes effect immediately.
- **Routes** (`url_agent_seo`): map `/sitemap.xml` → the built-in feed
  page, `/robots.txt` → `agent_seo/robots`, `/llms.txt` →
  `agent_seo/llms`, all with `redirect => false`.
- **Content sources**: store name/email and currency from store
  settings; categories and products from the catalog (enabled items
  only, default language); payment/shipping names from enabled
  modules; URLs via LiteCart's own link generator.

## Uninstall

In **Admin → Modules → Jobs**, disable or uninstall **Agent SEO**,
then delete the four files listed under Installation. `/sitemap.xml`
stops resolving once the route file is gone; `/robots.txt` and
`/llms.txt` stop once the module is uninstalled (or immediately when
disabled).

## Notes

- **`llms.txt` lists live inventory** — every enabled product appears,
  including any test products you keep enabled. Disable test products
  in the catalog if you don't want them listed.
- **Regeneration interval vs. cache**: changing the interval changes
  the cache lifetime immediately (the next request regenerates with
  the new cadence). The jobs runner only *proactively* regenerates;
  correctness never depends on it.
- **Language**: generation pins the store's default language,
  mirroring LiteCart's own sitemap feed. The `Disallow` paths in
  `robots.txt` assume default single-language URLs (`/login`,
  `/checkout`, …); multi-language stores with URL prefixes should
  adjust the paths in `job_agent_seo::generate_robots()`.
- Account/checkout pages are already `noindex` in LiteCart (meta tag
  or `X-Robots-Tag`); the `Disallow` rules just keep crawlers from
  wasting budget fetching them.
- The built-in MCP endpoint (`/mcp`) requires account authentication,
  so anonymous agents can't use it — `llms.txt` documents this and
  points agents at the public HTML/sitemap surface instead.
