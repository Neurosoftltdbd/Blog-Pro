# Blog Pro

A plugin-free, speed-first WordPress blogging theme. Built for sub-second loads: no jQuery, no page builder, no plugin required. Styling is done with Tailwind CSS (compiled from `input.css`), with a split build (critical CSS + deferred content CSS).

Requires at least: WordPress 6.0
Requires PHP: 7.4
Tested up to: 7.2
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
- Page cache (dirty-marker based invalidation, rebuild on next visit, periodic eviction of stale files).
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

- Global `:focus-visible` ring.
- Required-field indicators include screen-reader text; submit sets `aria-busy` and disables the button while posting.
- Carousel semantics/labels on home hero.
- Heading anchor IDs shared between TOC and REST.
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
- `inc/seo-meta.php`, `inc/schema.php` — meta tags + JSON-LD.
- `inc/sitemap.php` — `/sitemap.xml`.
- `inc/robots.php` — `/robots.txt` (dynamic) + physical file sync.
- `inc/rest-api.php` — custom REST API.
- `inc/media-optimize.php` — WebP generation/serving, responsive img attrs.
- `inc/admin-tools.php` — bulk image optimizer (admin-only).
- `inc/contact-form.php` — contact handler, rate limiting, CPT registration.
- `inc/analytics.php` — analytics beacon + deferred geo.
- `inc/internal-linking.php` — internal linking rules (cached).
- `inc/link-checker.php` — internal link scan (uploads containment).
- `inc/page-cache.php` — page cache.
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

The physical `robots.txt` in the WP root is auto-created/updated by the theme when missing or empty, using the canonical content. A non-empty physical `robots.txt` is treated as user-authored and is not overwritten.

## License

GNU General Public License v2 or later. The full license text is in the
`LICENSE` file; see also `style.css`.

## Pro license activation

The theme is pro-only: without a valid license key the site shows a
"license key required" notice, and the "License" admin screen
(Blog Pro → License) asks for the key.

To activate:
1. Host the standalone verification endpoint `blogpro-license.php` on
   your site (e.g., https://nhrepon.com/blogpro-license.php).
2. Create a keys file next to it: `blogpro-license-keys.json`, e.g.:
   ```json
   {
     "version": 1,
     "keys": [
       { "key": "BP-PRO-ABCD-1234", "user": "Jane Doe", "siteUrl": "https://example.com" }
     ]
   }
   ```
   (A plain array of key strings is also accepted.)
3. Set the option `blogpro_license_server` to the endpoint URL (or
   enter it on the License screen).
4. Enter a valid key on Blog Pro → License and submit. On success the
   pro flag is stored and all features are enabled.

The endpoint is a dependency-free PHP file; the theme verifies keys
via `wp_safe_remote_post` (SSRF-safe) and stores only a SHA-256 hash
of the key.

Pro-only feature files (currently `inc/pro-features.php`) are loaded
only when the license is active (see the conditional require in
`inc/inc.php`).
