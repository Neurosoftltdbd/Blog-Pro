=== Blog Pro ===
Contributors: nhrepon
Tags: blog, two-columns, right-sidebar, custom-logo, featured-images, threaded-comments, performance, seo
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.44
License: GNU General Public License v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
License File: LICENSE

This program is free software; you can redistribute it and/or modify it under
the terms of the GNU General Public License as published by the Free Software
Foundation; either version 2 of the License, or (at your option) any later
version.

A fast, clean WordPress blog theme built with Tailwind CSS. It features a
clean front page, full archive/author/category/tag templates, comment
support, a custom REST API, built-in SEO (meta tags, JSON-LD, XML sitemap,
robots.txt), WebP image optimization, rate-limited forms, and
WooCommerce template compatibility.

== Description ==

Blog Pro is a lightweight, fast-loading blog theme styled with Tailwind
CSS. It features a clean front page, full archive/author/category/tag
templates, comment support, a custom REST API for posts, built-in SEO
(meta tags, JSON-LD schema, XML sitemap, robots.txt), WebP image
optimization, rate-limited forms, and WooCommerce template compatibility.

== Features ==

* Tailwind CSS-based styling
* Responsive layout with mobile navigation
* Custom front page template (hero slider + Must Read)
* Archive, category, tag, taxonomy, author and search templates
* Comment and trackback support
* Widget areas (see /widgets)
* WooCommerce template support
* Built-in blocks: FAQ, TOC, HowTo, Contact Form
* Custom REST API (blogpro/v1)
* Security hardening: admin-only bulk image optimizer, REST
  `include_content` auth gate, CSV formula hardening, link-checker
  uploads containment, index-tracker TLS verification, safe webhooks,
  atomic rate limiting for forms/beacon, PII caps
* Performance: WebP generation, responsive srcset, lazy/eager image
  handling, split CSS build (core + deferred), page cache,
  internal-linking rule cache, rewrite-rules memoization

== Installation ==

1. In your WordPress dashboard go to Appearance → Themes → Add New →
   Upload Theme.
2. Choose blog-pro.zip (or the theme folder) and click Install Now.
3. Click Activate.
4. Go to Settings → Permalinks and click "Save" once (flush rewrite
   rules so /sitemap.xml and clean post URLs work).

== Frequently Asked Questions ==

= How do I customize the colors? =
Edit input.css (Tailwind source) and run the Tailwind build to
regenerate assets/css/tailwind.css.

= How do I optimize images uploaded before the theme? =
Go to Media → Blog Pro → Optimize Images and click "Start
Optimizing". It processes the library in small batches and is safe to
re-run.

== License ==

GNU General Public License v2 or later (see the LICENSE file and
style.css).

== Changelog ==

= 1.1.44 =
* License file added (GPL v2 text).
* README.md rewritten in clean UTF-8.
