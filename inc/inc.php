<?php
if ( ! defined( 'ABSPATH' ) ) exit;
require BLOGPRO_DIR . '/inc/indexability.php'; // shared index/noindex + link-graph eligibility rules
require BLOGPRO_DIR . '/inc/performance.php';   // speed optimizations
require BLOGPRO_DIR . '/inc/page-cache.php';     // full-page file cache (no plugin)
require BLOGPRO_DIR . '/inc/seo-meta.php';       // dynamic meta tags
require BLOGPRO_DIR . '/inc/seo-metabox.php';    // per-post SEO title/description metabox
require BLOGPRO_DIR . '/inc/schema.php';         // JSON-LD structured data
require BLOGPRO_DIR . '/inc/sitemap.php';        // XML sitemap
require BLOGPRO_DIR . '/inc/pwa.php';            // Progressive Web App
require BLOGPRO_DIR . '/inc/robots.php';         // robots.txt
require BLOGPRO_DIR . '/inc/verification.php';   // webmaster site verification tags
require BLOGPRO_DIR . '/inc/users-info.php';     // custom user profile photo
require BLOGPRO_DIR . '/inc/rest-api.php';       // custom REST endpoints
require BLOGPRO_DIR . '/inc/media-optimize.php'; // image/video optimization
require BLOGPRO_DIR . '/inc/force-wp-to-webp.php'; // serve WebP masters through core image APIs
require BLOGPRO_DIR . '/inc/template-tags.php';  // helper functions for templates
require BLOGPRO_DIR . '/inc/social-share.php';   // social share networks + settings
require BLOGPRO_DIR . '/inc/contact-form.php';   // no-plugin contact form handler
require BLOGPRO_DIR . '/inc/htaccess.php';       // writes caching rules into .htaccess on activation
require BLOGPRO_DIR . '/inc/video-optimisation.php'; // video playback robustness + VideoObject schema
if ( is_admin() ) require BLOGPRO_DIR . '/inc/admin-tools.php'; // admin/AJAX-only module    // bulk-optimize images uploaded before theme activation
require BLOGPRO_DIR . '/inc/llms.php';    // serve dynamic llms.txt
require BLOGPRO_DIR . '/inc/web-mcp-schema.php'; // WebMCP tool schemas
require BLOGPRO_DIR . '/inc/class-blogpro-nav-walker.php'; // Dropdown menu walker
require BLOGPRO_DIR . '/inc/widgets.php';
require BLOGPRO_DIR . '/widgets/class-blogpro-widgets-loader.php'; // custom widgets
require BLOGPRO_DIR . '/inc/templates-loader.php'; // Custom Template Loader
require BLOGPRO_DIR . '/inc/internal-linking.php'; // auto internal linking
require BLOGPRO_DIR . '/blocks/class-blogpro-block.php'; // FAQ accordion component
require BLOGPRO_DIR . '/inc/toc.php'; // automatic table of contents (sidebar + mobile)
require BLOGPRO_DIR . '/inc/content-blocks.php'; // Key Takeaways + Sources metaboxes, table wrappers
require BLOGPRO_DIR . '/inc/entity-links.php'; // social profile URLs (sameAs) + author identity fields
require BLOGPRO_DIR . '/inc/faq-optimisation.php'; // avoids duplicate FAQ output
require BLOGPRO_DIR . '/inc/analytics.php';    // visitor analytics engine (storage, REST beacon, geo)
// SEO checker hooks are admin + REST only (save_post refresh, editor
// sidebar, admin columns, its REST route) — skip its ~70 KB parse on
// plain front-end/cron requests. REST_REQUEST covers its route and
// REST-driven saves; wp_doing_cron() covers scheduled refreshes.
if ( is_admin() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
	require BLOGPRO_DIR . '/inc/seo-checker.php';    // automated on-page SEO auditor (Blog Pro → SEO Checker)
}
if ( is_admin() ) require BLOGPRO_DIR . '/inc/index-tracker.php';  // Search, GEO, AI & Citation indexing tracker (admin/AJAX only)
require BLOGPRO_DIR . '/inc/indexing-request.php'; // Search, GE & AI indexing notifications (front-end key endpoint too)
if ( is_admin() ) require BLOGPRO_DIR . '/inc/analytics-dashboard.php'; // Blog Pro → Analytics dashboard
if ( is_admin() ) require BLOGPRO_DIR . '/admin/class-blogpro-admin-menu.php'; // branded dashboard sidebar
require BLOGPRO_DIR . '/inc/license.php'; // pro license activation (License admin screen + missing-license notice)

// Pro-only features: load only when the pro license is active.
if ( blogpro_license_is_active() ) {
	require BLOGPRO_DIR . '/inc/pro-features.php';
}
require BLOGPRO_DIR . '/inc/adsterra.php'; // Adsterra ads management & section placements
if ( is_admin() ) require BLOGPRO_DIR . '/inc/link-checker.php'; // internal & external link checker + dashboard page (admin/AJAX only)
if ( is_admin() ) require BLOGPRO_DIR . '/inc/link-report.php'; // site-wide orphan / weak-link / anchor report (admin/AJAX only)


// WooCommerce integration if active
if ( class_exists( 'WooCommerce' ) ) {
    require BLOGPRO_DIR . '/woocommerce/woocommerce-support.php';
}

// Elementor Optimisation
if( class_exists( 'Elementor\Plugin' ) ) {
    require BLOGPRO_DIR . '/inc/elementor-optimisation.php';
}

