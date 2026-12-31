# Blog Pro

A plugin-free, speed-first WordPress blogging theme. Built for sub-second loads: no jQuery, no page builder, no plugin required. Styling is done with Tailwind CSS (compiled from `input.css`), with a split build (critical CSS + deferred content CSS).

Requires at least: WordPress 6.0
Requires PHP: 7.4
License: GNU General Public License v2 or later (see `style.css`)

## Installation

1. Zip the `blog-pro` folder (or use the built `blog-pro.zip`) and upload via **Appearance → Themes → Add New → Upload Theme**.
2. Activate "Blog Pro". Activation registers the `/sitemap.xml` rewrite rule.
3. Go to **Settings → Permalinks** and click "Save" once (flush rewrite rules so `/sitemap.xml` and clean post URLs work).
4. **Settings → General**: fill in Site Title + Tagline (feeds the homepage hero, meta description fallback, and JSON-LD).

## Setup

- **Home**: Settings → Reading → set "Your homepage displays" to a static page (create any page for the full hero + Must Read layout).
- **Blog**: create a page (e.g. "Blog") and set it as the "Posts page".
- **About**: create a page, then in the page editor's Page Attributes panel set Template = "About Page".
- **Contact**: create a page, set Template = "Contact Page". The contact form works via `wp_mail()` (no plugin, no API key).

## Features

### Content & templates

- Front page: hero slider (first 5 hero posts) + Must Read list (next 5), sharing one query.
- Blog listing / archives (category, tag, author) / search.
- Single post with sticky TOC (section navigation), comments, breadcrumbs.
- Page templates: Contact Page (`page-contact.php`), PWS Services (`templates/pws-services.php`), Service (`templates/service-page.php`), plus the generic `page.php`.
- Widgets (see `widgets/`).

### SEO

- Dynamic `<title>`, meta description, canonical URL, Open Graph, Twitter Card tags on every template (`inc/seo-meta.php`).
- JSON-LD schema.org structured data: WebSite, Organization, BreadcrumbList, and BlogPosting on every post (`inc/schema.php`).
- XML sitemap at `/sitemap.xml` — posts (chunks) + pages only (no category/tag/author sitemaps) (`inc/sitemap.php`).
- `robots.txt` served at `/robots.txt` (dynamic; also auto-created as a physical file if missing/empty in the WP root).
- One shared indexing rule in `inc/indexability.php` (`blogpro_post_is_indexable()`, `blogpro_indexable_meta_query()`), used by robots meta, the sitemap and the internal-link graph so they can never disagree about `_blogpro_noindex`, password-protected or non-public content.
- **Blog Pro → Link Report** (`inc/link-report.php`): site-wide orphan posts, weak (<3) outlinks, old deep underlinked articles, broken internal links (reuses the Link Checker's HTTP-verified report) and repetitive anchor text. Scans in small AJAX batches (safe for 1,000+ posts), caches one report option, and offers client-side filtering and CSV export.
- Per-post SEO override: set post meta `_blogpro_meta_title` and `_blogpro_meta_description` if you ever want manual control on a specific post.

### Images

- WebP auto-generated on upload (falls back to JPEG/PNG if the server's GD build lacks WebP support).
- Responsive srcset (160w–1024w + full) with layout-accurate `sizes`.
- Lazy loading + async decode on all images except the single post's featured image (eager + `fetchpriority="high"`).
- Existing images can be bulk-optimized via the admin "Optimize Images" tool (Media → Blog Pro → Optimize Images).

### Performance & caching

- CSS split: core `assets/css/tailwind.css` (render-blocking) + deferred `assets/css/tailwind-content.css` (loaded via `media="print"` + `onload` swap, with a `<noscript>` fallback).
- Internal JS in `assets/js/main.js`, loaded with `defer`.
- Internal linking auto rules cached in a transient.
- `rewrite_rules` memoized.
- SEO meta description/word count memoized; cheap pre-scan for regex work.
- Page cache (dirty-marker based invalidation, single-flight rebuild, stale grace window, periodic eviction of stale files).
- Cache controls on **Blog Pro → Cleanup**: enable/disable switch, "keep active with another cache plugin" override, live stats (pages, disk, age, writability) and an immediate full-file purge. The theme cache pauses automatically when a full-page cache plugin is detected (LiteSpeed Cache, WP Rocket, W3 Total Cache, WP Super Cache, NitroPack) — detection is plugin-level, never the `Server` header. It also flushes once when the theme version changes after an update/deploy.
- Analytics geo lookup deferred to a cron drain.

### Security

- Bulk image optimizer admin-only (`manage_options`).
- REST: `include_content=1` is honored only for logged-in users (list & featured endpoints).
- CSV output hardened against formula injection.
- Link checker contains uploads paths (realpath containment).
- Index tracker verifies TLS by default (relaxed only for local hosts).
- Non-local webhooks use `wp_safe_remote_post`.
- Contact form + analytics beacon rate limited via an atomic fixed-window counter.
- Contact submissions/PII capability mapped to `manage_options`.
- Uploads path containment.

### UX / accessibility

- Global `:focus-visible` ring and a site-wide `prefers-reduced-motion` rule.
- Required-field indicators include screen-reader text; submit sets `aria-busy` and disables the button while posting.
- Carousel semantics/labels on home hero.
- Heading anchor IDs shared between TOC and REST; article headings get a JS "copy section link" button.
- Header search with accessible live suggestions (core REST search, keyboard arrows/Enter/Escape, debounced, abortable); the no-results page adds topic chips, latest articles and a browse-all CTA.
- Mobile article pages show an early "Keep reading" CTA; the related-posts grid reuses the same query.
- TOC scrollspy + article-scoped reading progress already live in `blocks/toc/view.js`.
- Shared post card renderers (no duplicated markup).
- No redundant image alt text on linked thumbnails.

### REST API (namespace `blogpro/v1`)

- `GET /wp-json/blogpro/v1/posts?page=1&per_page=10&category=news&search=x`
- `GET /wp-json/blogpro/v1/posts/{id}`
- `GET /wp-json/blogpro/v1/posts/{slug}`
- `GET /wp-json/blogpro/v1/posts/featured`
- `GET /wp-json/blogpro/v1/categories`

### Blocks (block editor)

- Built-in blocks: FAQ, TOC, HowTo, Contact Form (editor assets versioned via filemtime).

## File Map

- `functions.php` — theme bootstrap.
- `inc/inc.php` — module load graph (admin/cron/REST gating).
- `inc/indexability.php` — shared index/noindex + link-graph eligibility rules.
- `inc/seo-meta.php`, `inc/schema.php` — meta tags + JSON-LD.
- `inc/sitemap.php` — `/sitemap.xml`.
- `inc/robots.php` — `/robots.txt` (dynamic) + physical file sync.
- `inc/rest-api.php` — custom REST API.
- `inc/media-optimize.php` — WebP generation/serving, responsive img attrs.
- `inc/admin-tools.php` — bulk image optimizer + Cleanup screen (cache card).
- `inc/contact-form.php` — contact handler, rate limiting, CPT registration.
- `inc/analytics.php` — analytics beacon + deferred geo.
- `inc/internal-linking.php` — internal linking rules (cached).
- `inc/link-checker.php` — internal/external link scan (uploads containment).
- `inc/link-report.php` — site-wide orphan/weak-link/anchor report + batched AJAX scan.
- `inc/page-cache.php` — page cache, settings card, external-cache detection.
- `inc/faq-optimisation.php`, `inc/toc.php`, `inc/content-blocks.php`, etc. — content-related helpers.
- `header.php`, `footer.php` — global chrome.
- `front-page.php`, `index.php`, `category.php`, `tag.php`, `author.php`, `search.php`, `single.php`, `page.php`, `404.php` — templates.
- `blocks/` — block plugin (FAQ, TOC, HowTo, Contact Form).
- `assets/css/` — compiled Tailwind CSS (core + content split).
- `assets/js/main.js` — front-end JS (defer).
- `input.css` — Tailwind source.

## Build & Development

From the theme root:

- `npm run css` — rebuild Tailwind CSS (full build + split into core/deferred).
- `npm run build` — `npm run css` + zip the theme (`node build.js`).
- `npm run test:e2e` — run the Playwright smoke suite (uses system Chrome).

`build.js` excludes development/test files (`tests/`, `phpunit.xml.dist`,
`playwright.config.js`, `composer.*`, caches/reports) and the standalone
license server files (`blogpro-license.php`, `blogpro-license-keys.json`)
from the installable theme zip.

### Tests

Two local suites are included:

- **PHP (PHPUnit 10)** — `tests/phpunit/*Test.php` runs against the local
  WordPress + database via `tests/bootstrap.php` (set `WP_TEST_WP_ROOT` if
  WordPress is not four levels above `tests/`). With Composer:
  `composer install && vendor/bin/phpunit`. Without Composer, a
  `phpunit-10.5.phar` works with the same `phpunit.xml.dist`.
  Covers indexability rules, sitemap XML/queries, cache switching/purge,
  the rate limiter, CSV/duration helpers, heading annotation and the link
  report scanner.
- **Browser (Playwright)** — `tests/e2e/smoke.spec.js` checks the homepage,
  live search + keyboard selection, TOC/heading copy links, the mobile
  "Keep reading" CTA and the 404 page. Defaults to
  `https://localhost/wordpress`; override with
  `BLOGPRO_E2E_ROOT=https://smartlifehubs.com npm run test:e2e`
  (PowerShell: `$env:BLOGPRO_E2E_ROOT="https://smartlifehubs.com"`).

The physical `robots.txt` in the WP root is auto-created/updated by the theme when missing or empty, using the canonical content. A non-empty physical `robots.txt` is treated as user-authored and is not overwritten.

## License

GNU General Public License v2 or later. The full license text is in the
`LICENSE` file; see also `style.css`.

## Pro license activation

The theme is pro-only: without a valid license key the site shows a
"license key required" notice, and the "License" admin screen
(Blog Pro → License) asks for the key.
