<?php
/**
 * Index Tracker — audits current and possible indexing issues across
 * Search Engines, AI Crawlers, GEO (Generative Engine Optimization),
 * and Citation / E-E-A-T signals.
 *
 * Lives under: Blog Pro → Index Tracker
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------------------------------------------------------------------
 * 1. Dashboard Submenu (Blog Pro → Index Tracker)
 * ------------------------------------------------------------------- */

function blogpro_index_tracker_menu() {
	add_submenu_page(
		'blogpro-dashboard',
		__( 'Index Tracker', 'blog-pro' ),
		__( 'Index Tracker', 'blog-pro' ),
		'manage_options',
		'blogpro-index-tracker',
		'blogpro_render_index_tracker_page'
	);
}
add_action( 'admin_menu', 'blogpro_index_tracker_menu', 1000 );

/* ---------------------------------------------------------------------
 * 2. Site-Wide Search, AI, GEO & Citation Checks
 * ------------------------------------------------------------------- */

/**
 * Create a normalized finding item.
 *
 * @param string $pillar   search|ai|geo|citation
 * @param string $severity error|warning|info
 * @param string $title
 * @param string $detail
 * @param string $measured
 * @param string $fix
 * @param string $action_url
 * @param string $action_label
 * @return array
 */
function blogpro_it_finding( $pillar, $severity, $title, $detail, $measured = '', $fix = '', $action_url = '', $action_label = '' ) {
	return array(
		'pillar'       => $pillar,
		'severity'     => $severity,
		'title'        => $title,
		'detail'       => $detail,
		'measured'     => $measured,
		'fix'          => $fix,
		'action_url'   => $action_url,
		'action_label' => $action_label,
	);
}

/**
 * Audit site-wide Search Engine, AI Crawler, GEO, and Citation configuration.
 *
 * @param array $post_stats Summary stats from blogpro_it_audit_posts().
 * @return array{findings: array, scores: array, overall: int}
 */
function blogpro_it_site_audit( $post_stats ) {
	$findings = array();
	$rules    = blogpro_rewrite_rules_cached();
	$has_perm = '' !== (string) get_option( 'permalink_structure', '' );

	/* -- A. Search Engine Indexing -------------------------------------- */

	if ( '0' == get_option( 'blog_public', 1 ) ) {
		$findings[] = blogpro_it_finding(
			'search', 'error',
			__( 'Search engine indexing is disabled sitewide ("Discourage search engines").', 'blog-pro' ),
			__( 'WordPress is outputting <meta name="robots" content="noindex, nofollow"> on every page and Disallow: / in robots.txt.', 'blog-pro' ),
			__( 'blog_public = 0', 'blog-pro' ),
			__( 'Uncheck "Discourage search engines from indexing this site" under Settings → Reading.', 'blog-pro' ),
			admin_url( 'options-reading.php' ), __( 'Open Reading Settings', 'blog-pro' )
		);
	}

	if ( ! $has_perm ) {
		$findings[] = blogpro_it_finding(
			'search', 'error',
			__( 'Plain permalinks are active — virtual /sitemap.xml, /robots.txt, and /llms.txt routes will 404.', 'blog-pro' ),
			__( 'Theme rewrite rules require pretty permalinks (e.g. Post name).', 'blog-pro' ),
			__( 'Plain (?p=123)', 'blog-pro' ),
			__( 'Choose "Post name" under Settings → Permalinks and save.', 'blog-pro' ),
			admin_url( 'options-permalink.php' ), __( 'Open Permalinks', 'blog-pro' )
		);
	}

	// Physical robots.txt conflict vs rewrite rule.
	if ( file_exists( ABSPATH . 'robots.txt' ) ) {
		$phys = (string) @file_get_contents( ABSPATH . 'robots.txt' );
		$has_sitemap_line = ( false !== stripos( $phys, 'Sitemap:' ) );
		$findings[] = blogpro_it_finding(
			'search', $has_sitemap_line ? 'info' : 'warning',
			__( 'A physical robots.txt file exists in the WordPress root directory.', 'blog-pro' ),
			__( 'Physical robots.txt overrides the theme\'s dynamic robots.txt (which adds Sitemap + AI crawler Allow rules).', 'blog-pro' ),
			$has_sitemap_line ? __( 'Physical file (has Sitemap)', 'blog-pro' ) : __( 'Physical file (missing Sitemap)', 'blog-pro' ),
			__( 'Remove the static robots.txt file to let inc/robots.php serve dynamic rules, or add Sitemap + AI bot rules manually.', 'blog-pro' )
		);
	} elseif ( ! is_array( $rules ) || ! isset( $rules['^robots\.txt$'] ) ) {
		$findings[] = blogpro_it_finding(
			'search', 'error',
			__( 'Dynamic /robots.txt rewrite rule is missing.', 'blog-pro' ),
			__( 'Subdirectory WordPress installs rely on the theme rewrite rule for /robots.txt.', 'blog-pro' ),
			__( 'Rule missing', 'blog-pro' ),
			__( 'Click "Flush Rewrite Rules" above to register /robots.txt, /sitemap.xml, and /llms.txt.', 'blog-pro' )
		);
	}

	// Robots.txt content check.
	$robots_txt = (string) apply_filters( 'robots_txt', "User-agent: *\nAllow: /", (bool) get_option( 'blog_public', 1 ) );
	if ( '0' != get_option( 'blog_public', 1 ) && preg_match( '/User-agent:\s*\*\s*\R(?:Allow:[^\r\n]*\R)*Disallow:\s*\/\s*$/im', $robots_txt ) ) {
		$findings[] = blogpro_it_finding(
			'search', 'error',
			__( 'robots.txt blocks all crawlers with "Disallow: /".', 'blog-pro' ),
			__( 'Search engines cannot crawl any URL on your site.', 'blog-pro' ),
			__( 'Blocked via robots.txt', 'blog-pro' ),
			__( 'Remove the root Disallow: / rule from robots.txt filters or physical file.', 'blog-pro' )
		);
	}

	// XML Sitemap rules + excluded posts.
	if ( ! is_array( $rules ) || ! isset( $rules['^sitemap\.xml$'] ) ) {
		$findings[] = blogpro_it_finding(
			'search', 'error',
			__( 'Theme XML sitemap rewrite rules are not registered yet.', 'blog-pro' ),
			__( 'Crawlers requesting /sitemap.xml may receive a 404 until rewrite rules are flushed.', 'blog-pro' ),
			__( 'Sitemap rule missing', 'blog-pro' ),
			__( 'Click "Flush Rewrite Rules" above.', 'blog-pro' )
		);
	}

	// Site URL HTTPS & domain consistency.
	$home = home_url();
	$site = site_url();
	if ( 0 !== stripos( $home, 'https://' ) && false === strpos( $home, 'localhost' ) ) {
		$findings[] = blogpro_it_finding(
			'search', 'warning',
			__( 'Site Address (home_url) is using HTTP instead of HTTPS.', 'blog-pro' ),
			__( 'Non-HTTPS sites trigger browser warnings, lose ranking preference, and emit insecure canonicals.', 'blog-pro' ),
			$home,
			__( 'Update WordPress & Site Address to https:// under Settings → General.', 'blog-pro' ),
			admin_url( 'options-general.php' ), __( 'General Settings', 'blog-pro' )
		);
	}
	if ( wp_parse_url( $home, PHP_URL_HOST ) !== wp_parse_url( $site, PHP_URL_HOST ) ) {
		$findings[] = blogpro_it_finding(
			'search', 'warning',
			__( 'WordPress Address (siteurl) and Site Address (home) use different hosts.', 'blog-pro' ),
			__( 'Host mismatches can cause canonical confusion and broken asset/sitemap URLs.', 'blog-pro' ),
			$home . ' vs ' . $site,
			__( 'Verify Settings → General URLs match your canonical domain.', 'blog-pro' ),
			admin_url( 'options-general.php' ), __( 'General Settings', 'blog-pro' )
		);
	}

	// Thin archives auto-noindexed by inc/seo-meta.php.
	$all_cats   = get_categories( array( 'hide_empty' => false ) );
	$thin_cat_n = 0;
	foreach ( $all_cats as $c ) {
		if ( (int) $c->count <= 1 ) {
			$thin_cat_n++;
		}
	}
	if ( $thin_cat_n > 0 ) {
		$findings[] = blogpro_it_finding(
			'search', 'info',
			sprintf( _n( '%d category archive has ≤ 1 post (auto-noindexed).', '%d category archives have ≤ 1 post (auto-noindexed).', $thin_cat_n, 'blog-pro' ), $thin_cat_n ),
			__( 'The theme intentionally sets noindex on thin archives (≤ 1 post) to prevent thin-content crawl waste.', 'blog-pro' ),
			sprintf( __( '%d of %d categories', 'blog-pro' ), $thin_cat_n, count( $all_cats ) ),
			__( 'Publish at least 2 posts in those categories if you want their archive pages indexed.', 'blog-pro' ),
			admin_url( 'edit-tags.php?taxonomy=category' ), __( 'Manage Categories', 'blog-pro' )
		);
	}

	// Broken internal links from Link Checker cache (if run).
	if ( defined( 'BLOGPRO_LC_REPORT_OPTION' ) ) {
		$lc = get_option( BLOGPRO_LC_REPORT_OPTION, array() );
		if ( ! empty( $lc['links'] ) && is_array( $lc['links'] ) ) {
			$broken_in = 0;
			foreach ( $lc['links'] as $lr ) {
				if ( isset( $lr['scope'], $lr['status'] ) && 'internal' === $lr['scope'] && 'broken' === $lr['status'] ) {
					$broken_in++;
				}
			}
			if ( $broken_in > 0 ) {
				$findings[] = blogpro_it_finding(
					'search', 'warning',
					sprintf( _n( '%d broken internal link detected by Link Checker.', '%d broken internal links detected by Link Checker.', $broken_in, 'blog-pro' ), $broken_in ),
					__( 'Broken internal links waste crawl budget and block link equity from reaching destination posts.', 'blog-pro' ),
					sprintf( __( '%d broken internal links', 'blog-pro' ), $broken_in ),
					__( 'Open Link Checker and fix or remove the broken internal URLs.', 'blog-pro' ),
					admin_url( 'admin.php?page=blogpro-link-checker&filter=broken&scope=internal' ), __( 'View in Link Checker', 'blog-pro' )
				);
			}
		} else {
			$findings[] = blogpro_it_finding(
				'search', 'info',
				__( 'Link Checker scan has not been run yet.', 'blog-pro' ),
				__( 'Broken internal links and redirect chains hurt crawl budget and indexing.', 'blog-pro' ),
				__( 'Not scanned', 'blog-pro' ),
				__( 'Run a scan in Blog Pro → Link Checker to catch broken internal/external links.', 'blog-pro' ),
				admin_url( 'admin.php?page=blogpro-link-checker' ), __( 'Open Link Checker', 'blog-pro' )
			);
		}
	}

	/* -- B. AI Crawlers & Discovery ------------------------------------- */

	if ( ! is_array( $rules ) || ! isset( $rules['^llms\.txt$'] ) ) {
		$findings[] = blogpro_it_finding(
			'ai', 'error',
			__( 'Dynamic /llms.txt rewrite rule is missing.', 'blog-pro' ),
			__( 'AI answer engines looking up /llms.txt (via <link rel="llms-txt"> or HTTP Link header) may hit a 404.', 'blog-pro' ),
			__( 'Rule missing', 'blog-pro' ),
			__( 'Click "Flush Rewrite Rules" above to activate /llms.txt.', 'blog-pro' )
		);
	}

	$ai_bots = function_exists( 'blogpro_robots_groups' )
		? blogpro_robots_groups()['ai']
		: array( 'GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-User', 'PerplexityBot', 'Google-Extended' );
	$blocked_ai = array();
	$missing_ai = array();
	foreach ( $ai_bots as $bot ) {
		if ( preg_match( '/User-agent:\s*' . preg_quote( $bot, '/' ) . '\s*\R(?:Allow:[^\r\n]*\R)*Disallow:\s*\//im', $robots_txt ) ) {
			$blocked_ai[] = $bot;
		} elseif ( false === stripos( $robots_txt, 'User-agent: ' . $bot ) ) {
			$missing_ai[] = $bot;
		}
	}
	if ( $blocked_ai ) {
		$findings[] = blogpro_it_finding(
			'ai', 'error',
			__( 'One or more AI search/answer bots are blocked in robots.txt.', 'blog-pro' ),
			__( 'Blocking OAI-SearchBot, ChatGPT-User, Claude-User, or PerplexityBot prevents real-time AI citation and search inclusion.', 'blog-pro' ),
			implode( ', ', $blocked_ai ),
			__( 'Allow AI search bots in robots.txt (or remove the physical robots.txt override).', 'blog-pro' )
		);
	} elseif ( $missing_ai ) {
		$findings[] = blogpro_it_finding(
			'ai', 'warning',
			__( 'robots.txt is missing explicit Allow rules for key AI crawlers.', 'blog-pro' ),
			__( 'Explicit User-agent rules clarify crawl intent for AI search engines.', 'blog-pro' ),
			implode( ', ', $missing_ai ),
			__( 'Let inc/robots.php manage robots.txt or add explicit Allow: / blocks.', 'blog-pro' )
		);
	}

	if ( '' === trim( (string) get_theme_mod( 'blogpro_org_contact_email', '' ) ) ) {
		$findings[] = blogpro_it_finding(
			'ai', 'warning',
			__( 'Organization contact email is empty (missing in /llms.txt & Organization ContactPoint schema).', 'blog-pro' ),
			__( 'inc/llms.php intentionally hides admin_email for privacy and uses blogpro_org_contact_email instead.', 'blog-pro' ),
			__( 'Empty', 'blog-pro' ),
			__( 'Set your public Organization contact email in Appearance → Customize.', 'blog-pro' ),
			admin_url( 'customize.php' ), __( 'Open Customizer', 'blog-pro' )
		);
	}

	if ( '' === trim( (string) get_bloginfo( 'description' ) ) ) {
		$findings[] = blogpro_it_finding(
			'ai', 'warning',
			__( 'Site Tagline is empty.', 'blog-pro' ),
			__( 'Tagline feeds WebSite schema description, /llms.txt intro summary, and homepage meta description.', 'blog-pro' ),
			__( 'Empty', 'blog-pro' ),
			__( 'Add a clear 1-sentence site description under Settings → General.', 'blog-pro' ),
			admin_url( 'options-general.php' ), __( 'General Settings', 'blog-pro' )
		);
	}

	/* -- C. GEO (Generative Engine Optimization) ------------------------ */

	if ( ! get_theme_mod( 'custom_logo' ) ) {
		$findings[] = blogpro_it_finding(
			'geo', 'warning',
			__( 'No Custom Logo configured for Organization schema.', 'blog-pro' ),
			__( 'Google Knowledge Graph and AI answer engines look for Organization.logo (ImageObject with width & height).', 'blog-pro' ),
			__( 'Missing logo', 'blog-pro' ),
			__( 'Upload a site logo in Appearance → Customize → Site Identity.', 'blog-pro' ),
			admin_url( 'customize.php' ), __( 'Set Site Logo', 'blog-pro' )
		);
	}

	$same_as = function_exists( 'blogpro_entity_same_as' ) ? blogpro_entity_same_as() : array();
	if ( empty( $same_as ) ) {
		$findings[] = blogpro_it_finding(
			'geo', 'warning',
			__( 'No Organization sameAs social profile links configured.', 'blog-pro' ),
			__( 'Organization.sameAs is one of the strongest entity-verification signals for Google Knowledge Graph and AI grounding.', 'blog-pro' ),
			__( '0 profile URLs', 'blog-pro' ),
			__( 'Add your official Facebook, X, LinkedIn, or YouTube URLs under Blog Pro → Profile Links.', 'blog-pro' ),
			admin_url( 'admin.php?page=blogpro-profile-links' ), __( 'Configure Profile Links', 'blog-pro' )
		);
	}

	if ( $post_stats['total'] > 0 && $post_stats['no_takeaways'] > 0 ) {
		$pct = round( 100 * $post_stats['no_takeaways'] / $post_stats['total'] );
		$findings[] = blogpro_it_finding(
			'geo', $pct >= 50 ? 'warning' : 'info',
			sprintf( __( '%d of %d posts are missing Key Takeaways (_blogpro_takeaways).', 'blog-pro' ), $post_stats['no_takeaways'], $post_stats['total'] ),
			__( 'Key Takeaways populate BlogPosting.abstract in JSON-LD and /llms.txt summaries — the exact bullet block AI engines quote verbatim.', 'blog-pro' ),
			sprintf( __( '%d%% missing', 'blog-pro' ), $pct ),
			__( 'Fill in the Key Takeaways sidebar box on your top posts.', 'blog-pro' )
		);
	}

	if ( $post_stats['legacy_faq'] > 0 ) {
		$findings[] = blogpro_it_finding(
			'geo', 'warning',
			sprintf( _n( '%d post uses legacy FAQ HTML without FAQPage schema.', '%d posts use legacy FAQ HTML without FAQPage schema.', $post_stats['legacy_faq'], 'blog-pro' ), $post_stats['legacy_faq'] ),
			__( 'Legacy .faq-group / bare <details> markup lacks FAQPage JSON-LD that Google & AI answer engines extract.', 'blog-pro' ),
			sprintf( __( '%d posts', 'blog-pro' ), $post_stats['legacy_faq'] ),
			__( 'Run Blog Pro → FAQ Migration to convert them to the blog-pro/faq block.', 'blog-pro' ),
			admin_url( 'admin.php?page=blogpro-faq-migrate' ), __( 'Open FAQ Migration', 'blog-pro' )
		);
	}

	if ( $post_stats['no_toc_long'] > 0 ) {
		$findings[] = blogpro_it_finding(
			'geo', 'info',
			sprintf( _n( '%d long post (800+ words) lacks TOC / WebPageElement hasPart anchors.', '%d long posts (800+ words) lack TOC / WebPageElement hasPart anchors.', $post_stats['no_toc_long'], 'blog-pro' ), $post_stats['no_toc_long'] ),
			__( 'Long posts with fewer than 3 H2/H3 headings lose automatic TOC + BlogPosting.hasPart section anchors.', 'blog-pro' ),
			sprintf( __( '%d long posts', 'blog-pro' ), $post_stats['no_toc_long'] ),
			__( 'Break long articles into 3+ clear H2/H3 sections so the theme emits TOC & hasPart schema.', 'blog-pro' )
		);
	}

	/* -- D. Citation & E-E-A-T Provenance ------------------------------- */

	if ( $post_stats['total'] > 0 && $post_stats['no_citations'] > 0 ) {
		$pct = round( 100 * $post_stats['no_citations'] / $post_stats['total'] );
		$findings[] = blogpro_it_finding(
			'citation', $pct >= 50 ? 'warning' : 'info',
			sprintf( __( '%d of %d posts have zero external sources or citation links.', 'blog-pro' ), $post_stats['no_citations'], $post_stats['total'] ),
			__( 'Posts without outbound references or Sources & References (_blogpro_sources → BlogPosting.citation[]) appear less verifiable to AI citation engines.', 'blog-pro' ),
			sprintf( __( '%d%% uncited', 'blog-pro' ), $pct ),
			__( 'Add authoritative references in the Sources & References metabox (Title => URL) or cite primary sources in body text.', 'blog-pro' )
		);
	}

	if ( $post_stats['weak_authors'] > 0 ) {
		$findings[] = blogpro_it_finding(
			'citation', 'warning',
			sprintf( _n( '%d publishing author is missing E-E-A-T profile fields (bio, job title, or social sameAs).', '%d publishing authors are missing E-E-A-T profile fields (bio, job title, or social sameAs).', $post_stats['weak_authors'], 'blog-pro' ), $post_stats['weak_authors'] ),
			__( 'Person.jobTitle, Person.sameAs, and author bio power Google E-E-A-T and AI author-authority attribution.', 'blog-pro' ),
			sprintf( __( '%d authors incomplete', 'blog-pro' ), $post_stats['weak_authors'] ),
			__( 'Complete Biographical Info, Job Title, and social profile URLs under Users → Profile.', 'blog-pro' ),
			admin_url( 'users.php' ), __( 'Manage Authors', 'blog-pro' )
		);
	}

	if ( $post_stats['dup_titles'] > 0 || $post_stats['dup_descs'] > 0 ) {
		$findings[] = blogpro_it_finding(
			'search', 'warning',
			__( 'Duplicate SEO titles or meta descriptions detected across published posts.', 'blog-pro' ),
			__( 'Duplicate snippets cause keyword cannibalization and make Google rewrite or suppress one of the URLs.', 'blog-pro' ),
			sprintf( __( '%d duplicate title groups · %d duplicate description groups', 'blog-pro' ), $post_stats['dup_titles'], $post_stats['dup_descs'] ),
			__( 'Give each post a unique SEO Title & Meta Description in the post editor.', 'blog-pro' )
		);
	}

	if ( $post_stats['thin_posts'] > 0 ) {
		$findings[] = blogpro_it_finding(
			'geo', 'warning',
			sprintf( _n( '%d published post has thin content (< 300 words).', '%d published posts have thin content (< 300 words).', $post_stats['thin_posts'], 'blog-pro' ), $post_stats['thin_posts'] ),
			__( 'Google Helpful Content & AI engines routinely skip indexing or citing thin posts under 300 words.', 'blog-pro' ),
			sprintf( __( '%d thin posts', 'blog-pro' ), $post_stats['thin_posts'] ),
			__( 'Expand thin posts with practical details, examples, and FAQs, or mark non-essential ones noindex.', 'blog-pro' )
		);
	}

	if ( $post_stats['stale_posts'] > 0 ) {
		$findings[] = blogpro_it_finding(
			'citation', 'info',
			sprintf( _n( '%d post has not been updated in over 18 months.', '%d posts have not been updated in over 18 months.', $post_stats['stale_posts'], 'blog-pro' ), $post_stats['stale_posts'] ),
			__( 'AI answer engines strongly weight dateModified freshness when selecting citations.', 'blog-pro' ),
			sprintf( __( '%d stale posts', 'blog-pro' ), $post_stats['stale_posts'] ),
			__( 'Review older evergreen posts, refresh stats/links, and update them.', 'blog-pro' )
		);
	}

	if ( $post_stats['no_image'] > 0 ) {
		$findings[] = blogpro_it_finding(
			'citation', 'warning',
			sprintf( _n( '%d post has no featured image for BlogPosting / Open Graph.', '%d posts have no featured image for BlogPosting / Open Graph.', $post_stats['no_image'], 'blog-pro' ), $post_stats['no_image'] ),
			__( 'Rich results, Google Discover, and AI answer cards require a valid ImageObject with dimensions.', 'blog-pro' ),
			sprintf( __( '%d missing featured image', 'blog-pro' ), $post_stats['no_image'] ),
			__( 'Assign a featured image (1200×675+ WebP) to those posts.', 'blog-pro' )
		);
	}

	if ( $post_stats['excluded'] > 0 ) {
		$findings[] = blogpro_it_finding(
			'search', 'info',
			sprintf( _n( '%d published post is excluded from sitemap (_blogpro_noindex).', '%d published posts are excluded from sitemap (_blogpro_noindex).', $post_stats['excluded'], 'blog-pro' ), $post_stats['excluded'] ),
			__( 'These posts are intentionally omitted from /sitemap.xml.', 'blog-pro' ),
			sprintf( __( '%d excluded', 'blog-pro' ), $post_stats['excluded'] ),
			__( 'Review excluded posts in the table below if any should be indexed.', 'blog-pro' )
		);
	}

	// Calculate per-pillar scores (0-100).
	$pillars = array( 'search' => 100, 'ai' => 100, 'geo' => 100, 'citation' => 100 );
	foreach ( $findings as $f ) {
		$p = $f['pillar'];
		$deduct = 'error' === $f['severity'] ? 30 : ( 'warning' === $f['severity'] ? 12 : 3 );
		$pillars[ $p ] = max( 0, $pillars[ $p ] - $deduct );
	}
	$overall = (int) round( array_sum( $pillars ) / count( $pillars ) );

	return array(
		'findings' => $findings,
		'scores'   => $pillars,
		'overall'  => $overall,
	);
}

/* ---------------------------------------------------------------------
 * 3. Per-Post Indexing, GEO & Citation Audit
 * ------------------------------------------------------------------- */

/**
 * Audit published posts (and optionally pages) for indexing, GEO, and citation readiness.
 *
 * @return array{rows: array, stats: array}
 */
function blogpro_it_audit_posts() {
	$posts = get_posts( array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 300,
		'orderby'        => 'modified',
		'order'          => 'DESC',
	) );

	$site_host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$site_host = 0 === strpos( $site_host, 'www.' ) ? substr( $site_host, 4 ) : $site_host;
	$stale_cut = time() - ( 18 * MONTH_IN_SECONDS );

	$rows          = array();
	$title_counts  = array();
	$desc_counts   = array();
	$author_cache  = array();
	$weak_authors  = array();

	$stats = array(
		'total'        => count( $posts ),
		'indexable'    => 0,
		'excluded'     => 0,
		'protected'    => 0,
		'thin_posts'   => 0,
		'no_takeaways' => 0,
		'no_citations' => 0,
		'no_image'     => 0,
		'legacy_faq'   => 0,
		'no_toc_long'  => 0,
		'stale_posts'  => 0,
		'weak_authors' => 0,
		'dup_titles'   => 0,
		'dup_descs'    => 0,
	);

	foreach ( $posts as $p ) {
		$id      = (int) $p->ID;
		$content = (string) $p->post_content;
		$plain   = trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( strip_shortcodes( $content ) ), ENT_QUOTES, 'UTF-8' ) ) );
		$words   = '' === $plain ? 0 : count( preg_split( '/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY ) );

		$noindex   = ( '1' === get_post_meta( $id, '_blogpro_noindex', true ) );
		$protected = ! empty( $p->post_password );

		// Title & description uniqueness tracking.
		$meta_title = trim( (string) get_post_meta( $id, '_blogpro_meta_title', true ) );
		$eff_title  = mb_strtolower( html_entity_decode( wp_strip_all_tags( $meta_title ?: get_the_title( $id ) ), ENT_QUOTES, 'UTF-8' ) );
		if ( '' !== $eff_title ) {
			$title_counts[ $eff_title ] = ( $title_counts[ $eff_title ] ?? 0 ) + 1;
		}
		$meta_desc = trim( (string) get_post_meta( $id, '_blogpro_meta_description', true ) );
		$eff_desc  = mb_strtolower( html_entity_decode( wp_strip_all_tags( $meta_desc ?: ( has_excerpt( $id ) ? get_the_excerpt( $p ) : '' ) ), ENT_QUOTES, 'UTF-8' ) );
		if ( '' !== $eff_desc ) {
			$desc_counts[ $eff_desc ] = ( $desc_counts[ $eff_desc ] ?? 0 ) + 1;
		}

		// GEO signals.
		$takeaways = function_exists( 'blogpro_takeaways_for_post' ) ? blogpro_takeaways_for_post( $id ) : array();
		$has_takeaways = ! empty( $takeaways );
		if ( ! $has_takeaways ) {
			$stats['no_takeaways']++;
		}

		$has_toc = ( false !== strpos( $content, '<!-- wp:blog-pro/toc' ) )
			|| ( function_exists( 'blogpro_toc_auto_enabled' ) && blogpro_toc_auto_enabled( $id ) );
		$no_toc_long = ( $words > 800 && ! $has_toc );
		if ( $no_toc_long ) {
			$stats['no_toc_long']++;
		}

		$has_legacy_faq = ( (bool) preg_match( '/class\s*=\s*["\'][^"\']*\bfaq-group\b/i', $content ) || ( false !== stripos( $content, '<details' ) && false !== stripos( $content, '<summary' ) ) )
			&& false === strpos( $content, '<!-- wp:blog-pro/faq' );
		if ( $has_legacy_faq ) {
			$stats['legacy_faq']++;
		}
		$has_faq_schema = ( false !== strpos( $content, '<!-- wp:blog-pro/faq' ) )
			|| ( function_exists( 'blogpro_faq_for_post' ) && ! empty( blogpro_faq_for_post( $id ) ) );

		// Citation signals: Sources metabox + external body links.
		$sources = function_exists( 'blogpro_sources_for_post' ) ? blogpro_sources_for_post( $id ) : array();
		$ext_links = 0;
		if ( preg_match_all( '/<a\b[^>]*\bhref\s*=\s*(["\'])(https?:\/\/[^"\']+)\1/i', $content, $lm ) ) {
			foreach ( $lm[2] as $href ) {
				$lh = strtolower( (string) wp_parse_url( $href, PHP_URL_HOST ) );
				$lh = 0 === strpos( $lh, 'www.' ) ? substr( $lh, 4 ) : $lh;
				if ( '' !== $lh && $lh !== $site_host ) {
					$ext_links++;
				}
			}
		}
		$citations_count = count( $sources ) + $ext_links;
		if ( 0 === $citations_count ) {
			$stats['no_citations']++;
		}

		// Author E-E-A-T check (cached per author).
		$aid = (int) $p->post_author;
		if ( ! isset( $author_cache[ $aid ] ) ) {
			$bio   = trim( (string) get_the_author_meta( 'description', $aid ) );
			$job   = trim( (string) get_user_meta( $aid, 'blogpro_job_title', true ) );
			$same  = function_exists( 'blogpro_author_same_as' ) ? blogpro_author_same_as( $aid ) : array();
			$author_cache[ $aid ] = ( '' !== $bio && ( '' !== $job || ! empty( $same ) ) );
			if ( ! $author_cache[ $aid ] ) {
				$weak_authors[ $aid ] = true;
			}
		}
		$author_ok = $author_cache[ $aid ];

		$has_image = has_post_thumbnail( $id );
		if ( ! $has_image ) {
			$stats['no_image']++;
		}

		$mod_ts   = strtotime( $p->post_modified_gmt . ' UTC' );
		$is_stale = ( $mod_ts && $mod_ts < $stale_cut );
		if ( $is_stale ) {
			$stats['stale_posts']++;
		}

		$is_thin = ( $words < 300 );
		if ( $is_thin ) {
			$stats['thin_posts']++;
		}

		// Determine post-level indexing state & issues.
		$issues = array();
		$index_state = 'indexable';
		if ( $noindex ) {
			$index_state = 'excluded';
			$stats['excluded']++;
			$issues[] = __( 'Excluded from sitemap (_blogpro_noindex)', 'blog-pro' );
		} elseif ( $protected ) {
			$index_state = 'protected';
			$stats['protected']++;
			$issues[] = __( 'Password protected (not indexed/cached publicly)', 'blog-pro' );
		} else {
			$stats['indexable']++;
		}

		if ( $is_thin ) {
			$issues[] = sprintf( __( 'Thin content (%d words)', 'blog-pro' ), $words );
		}
		if ( ! $has_image ) {
			$issues[] = __( 'No featured image', 'blog-pro' );
		}
		if ( ! $has_takeaways ) {
			$issues[] = __( 'Missing Key Takeaways (abstract)', 'blog-pro' );
		}
		if ( 0 === $citations_count ) {
			$issues[] = __( 'No external citations / Sources', 'blog-pro' );
		}
		if ( $has_legacy_faq ) {
			$issues[] = __( 'Legacy FAQ HTML (needs FAQPage block)', 'blog-pro' );
		}
		if ( $no_toc_long ) {
			$issues[] = __( '800+ words without TOC / hasPart anchors', 'blog-pro' );
		}
		if ( ! $author_ok ) {
			$issues[] = __( 'Author E-E-A-T incomplete (bio/job/sameAs)', 'blog-pro' );
		}
		if ( $is_stale ) {
			$issues[] = __( 'Not updated in 18+ months', 'blog-pro' );
		}

		$rows[] = array(
			'id'            => $id,
			'title'         => get_the_title( $id ) ?: __( '(Untitled)', 'blog-pro' ),
			'url'           => get_permalink( $id ),
			'words'         => $words,
			'index_state'   => $index_state,
			'eff_title'     => $eff_title,
			'eff_desc'      => $eff_desc,
			'has_takeaways' => $has_takeaways,
			'has_toc'       => $has_toc,
			'has_faq'       => $has_faq_schema,
			'citations'     => $citations_count,
			'has_image'     => $has_image,
			'author_ok'     => $author_ok,
			'is_stale'      => $is_stale,
			'is_thin'       => $is_thin,
			'legacy_faq'    => $has_legacy_faq,
			'issues'        => $issues,
		);
	}

	// Second pass: mark duplicate titles & descriptions.
	foreach ( $title_counts as $cnt ) {
		if ( $cnt > 1 ) {
			$stats['dup_titles']++;
		}
	}
	foreach ( $desc_counts as $cnt ) {
		if ( $cnt > 1 ) {
			$stats['dup_descs']++;
		}
	}
	foreach ( $rows as $i => $row ) {
		if ( '' !== $row['eff_title'] && ( $title_counts[ $row['eff_title'] ] ?? 0 ) > 1 ) {
			$rows[ $i ]['issues'][] = __( 'Duplicate title across posts', 'blog-pro' );
		}
		if ( '' !== $row['eff_desc'] && ( $desc_counts[ $row['eff_desc'] ] ?? 0 ) > 1 ) {
			$rows[ $i ]['issues'][] = __( 'Duplicate description across posts', 'blog-pro' );
		}
	}

	$stats['weak_authors'] = count( $weak_authors );

	return array(
		'rows'  => $rows,
		'stats' => $stats,
	);
}

/* ---------------------------------------------------------------------
 * 4. Actions: Flush Rewrites, Live Endpoint Probe (AJAX), CSV Export
 * ------------------------------------------------------------------- */

function blogpro_it_handle_actions() {
	if ( ! isset( $_GET['page'] ) || 'blogpro-index-tracker' !== sanitize_key( $_GET['page'] ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	if ( isset( $_GET['blogpro_it_flush'] ) ) {
		check_admin_referer( 'blogpro_it_flush' );
		flush_rewrite_rules( false );
		wp_safe_redirect( add_query_arg( array( 'page' => 'blogpro-index-tracker', 'flushed' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	if ( isset( $_GET['blogpro_it_export'] ) ) {
		check_admin_referer( 'blogpro_it_export' );
		$audit = blogpro_it_audit_posts();

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="blogpro-index-tracker-' . gmdate( 'Y-m-d' ) . '.csv"' );

		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'Post ID', 'Title', 'URL', 'Index State', 'Words', 'Key Takeaways', 'TOC', 'FAQ Schema', 'Citations', 'Featured Image', 'Author E-E-A-T', 'Issues' ) );
		foreach ( $audit['rows'] as $r ) {
			fputcsv( $out, array_map( 'blogpro_csv_safe', array(
				$r['id'],
				$r['title'],
				$r['url'],
				$r['index_state'],
				$r['words'],
				$r['has_takeaways'] ? 'yes' : 'no',
				$r['has_toc'] ? 'yes' : 'no',
				$r['has_faq'] ? 'yes' : 'no',
				$r['citations'],
				$r['has_image'] ? 'yes' : 'no',
				$r['author_ok'] ? 'complete' : 'incomplete',
				implode( ' | ', $r['issues'] ),
			) ) );
		}
		fclose( $out );
		exit;
	}
}
add_action( 'admin_init', 'blogpro_it_handle_actions' );

/**
 * AJAX: probe live indexing/AI endpoints (/robots.txt, /sitemap.xml, /llms.txt, REST, homepage).
 */
function blogpro_it_ajax_probe() {
	check_ajax_referer( 'blogpro_it_probe', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( __( 'Permission denied.', 'blog-pro' ), 403 );
	}

	$targets = array(
		'robots'  => array( 'label' => '/robots.txt', 'url' => home_url( '/robots.txt' ) ),
		'sitemap' => array( 'label' => '/sitemap.xml', 'url' => home_url( '/sitemap.xml' ) ),
		'llms'    => array( 'label' => '/llms.txt', 'url' => home_url( '/llms.txt' ) ),
		'rest'    => array( 'label' => '/wp-json/blogpro/v1/posts', 'url' => rest_url( 'blogpro/v1/posts?per_page=1' ) ),
		'home'    => array( 'label' => 'Homepage HTML (Schema + Meta)', 'url' => home_url( '/' ) ),
	);

	// Verify TLS by default; only relax for genuinely local hosts (self-signed dev).
	$probe_host   = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$probe_local  = in_array( $probe_host, array( 'localhost', '127.0.0.1', '::1' ), true )
		|| substr( $probe_host, -6 ) === '.local' || substr( $probe_host, -5 ) === '.test';
	$ssl_verify   = (bool) apply_filters( 'https_local_ssl_verify', ! $probe_local );
	$results    = array();

	foreach ( $targets as $key => $t ) {
		$res = wp_remote_get( $t['url'], array(
			'timeout'     => 5,
			'redirection' => 3,
			'sslverify'   => $ssl_verify,
		) );

		if ( is_wp_error( $res ) ) {
			$results[] = array(
				'key'    => $key,
				'label'  => $t['label'],
				'url'    => $t['url'],
				'ok'     => false,
				'code'   => 0,
				'note'   => $res->get_error_message(),
			);
			continue;
		}

		$code = (int) wp_remote_retrieve_response_code( $res );
		$body = (string) wp_remote_retrieve_body( $res );
		$ok   = ( $code >= 200 && $code < 300 );
		$note = sprintf( 'HTTP %d', $code );

		if ( $ok ) {
			if ( 'robots' === $key ) {
				$note .= ( false !== stripos( $body, 'Sitemap:' ) ) ? ' · Sitemap directive present' : ' · Missing Sitemap directive';
				if ( false !== stripos( $body, 'GPTBot' ) ) {
					$note .= ' · AI bots allowed';
				}
			} elseif ( 'sitemap' === $key ) {
				$ok   = ( false !== stripos( $body, '<sitemapindex' ) || false !== stripos( $body, '<urlset' ) );
				$note .= $ok ? ' · Valid XML sitemap' : ' · Body is not XML sitemap';
			} elseif ( 'llms' === $key ) {
				$xrob = (string) wp_remote_retrieve_header( $res, 'x-robots-tag' );
				$note .= ( false !== stripos( $body, '# ' ) ) ? ' · Valid Markdown index' : ' · Unexpected body';
				if ( false !== stripos( $xrob, 'noindex' ) ) {
					$note .= ' · X-Robots-Tag: noindex';
				}
			} elseif ( 'rest' === $key ) {
				$json = json_decode( $body, true );
				$ok   = is_array( $json ) && array_key_exists( 'items', $json );
				$note .= $ok ? ' · Valid JSON payload' : ' · Invalid JSON response';
			} elseif ( 'home' === $key ) {
				$has_ld   = ( false !== stripos( $body, 'application/ld+json' ) );
				$has_llms = ( false !== stripos( $body, 'rel="llms-txt"' ) );
				$has_noix = (bool) (
					preg_match( '/<meta[^>]+name=["\']robots["\'][^>]*content=["\'][^"\']*noindex/i', $body )
					|| preg_match( '/<meta[^>]+content=["\'][^"\']*noindex[^"\']*["\'][^>]*name=["\']robots["\']/i', $body )
				);
				$note .= ( $has_ld ? ' · JSON-LD OK' : ' · Missing JSON-LD' )
					. ( $has_llms ? ' · llms-txt link OK' : ' · Missing llms-txt link' )
					. ( $has_noix ? ' · WARNING: noindex meta detected!' : '' );
				if ( $has_noix || ! $has_ld ) {
					$ok = false;
				}
			}
		}

		$results[] = array(
			'key'   => $key,
			'label' => $t['label'],
			'url'   => $t['url'],
			'ok'    => $ok,
			'code'  => $code,
			'note'  => $note,
		);
	}

	wp_send_json_success( array( 'results' => $results ) );
}
add_action( 'wp_ajax_blogpro_it_probe', 'blogpro_it_ajax_probe' );

/* ---------------------------------------------------------------------
 * 5. Dashboard Page Renderer
 * ------------------------------------------------------------------- */

function blogpro_render_index_tracker_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'blog-pro' ) );
	}

	$post_audit = blogpro_it_audit_posts();
	$site_audit = blogpro_it_site_audit( $post_audit['stats'] );
	$scores     = $site_audit['scores'];
	$overall    = $site_audit['overall'];
	$stats      = $post_audit['stats'];

	$pillar_filter = isset( $_GET['pillar'] ) ? sanitize_key( $_GET['pillar'] ) : 'all';
	$post_filter   = isset( $_GET['pfilter'] ) ? sanitize_key( $_GET['pfilter'] ) : 'issues';
	$search        = isset( $_GET['s'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['s'] ) ) ) : '';
	$paged         = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 );
	$per_page      = 30;

	$site_findings = array();
	foreach ( $site_audit['findings'] as $f ) {
		if ( 'all' === $pillar_filter || $f['pillar'] === $pillar_filter ) {
			$site_findings[] = $f;
		}
	}

	$filtered_posts = array();
	foreach ( $post_audit['rows'] as $row ) {
		if ( 'issues' === $post_filter && empty( $row['issues'] ) ) continue;
		if ( 'excluded' === $post_filter && 'excluded' !== $row['index_state'] && 'protected' !== $row['index_state'] ) continue;
		if ( 'no_takeaways' === $post_filter && $row['has_takeaways'] ) continue;
		if ( 'no_citations' === $post_filter && $row['citations'] > 0 ) continue;
		if ( 'thin' === $post_filter && ! $row['is_thin'] ) continue;
		if ( 'legacy_faq' === $post_filter && ! $row['legacy_faq'] ) continue;

		if ( '' !== $search ) {
			$hay = strtolower( $row['title'] . ' ' . $row['url'] . ' ' . implode( ' ', $row['issues'] ) );
			if ( false === strpos( $hay, strtolower( $search ) ) ) continue;
		}
		$filtered_posts[] = $row;
	}

	$total_posts_filtered = count( $filtered_posts );
	$total_pages          = max( 1, (int) ceil( $total_posts_filtered / $per_page ) );
	$paged                = min( $paged, $total_pages );
	$post_rows            = array_slice( $filtered_posts, ( $paged - 1 ) * $per_page, $per_page );
	$base_url             = admin_url( 'admin.php?page=blogpro-index-tracker' );
	$probe_nonce          = wp_create_nonce( 'blogpro_it_probe' );

	$score_cls = function ( $v ) {
		return $v >= 80 ? 'ok' : ( $v >= 60 ? 'mid' : 'bad' );
	};
	$pillar_labels = array(
		'search'   => __( 'Search Engine', 'blog-pro' ),
		'ai'       => __( 'AI Crawlers', 'blog-pro' ),
		'geo'      => __( 'GEO', 'blog-pro' ),
		'citation' => __( 'Citation / E-E-A-T', 'blog-pro' ),
	);
	?>
	<style>
	.bpit-wrap{ max-width:1180px; }
	.bpit-scores{ display:grid; grid-template-columns:repeat(auto-fit,minmax(175px,1fr)); gap:12px; margin:16px 0; }
	.bpit-score-card{ background:#fff; border:1px solid #dcdcde; border-radius:8px; padding:14px 16px; }
	.bpit-score-card .v{ font-size:26px; font-weight:700; line-height:1.15; }
	.bpit-score-card .k{ font-size:12px; color:#646970; margin-top:4px; }
	.bpit-score-card .v.ok{ color:#008a20; }
	.bpit-score-card .v.mid{ color:#c77700; }
	.bpit-score-card .v.bad{ color:#d63638; }
	.bpit-toolbar{ display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; margin:14px 0; }
	.bpit-card{ background:#fff; border:1px solid #dcdcde; border-radius:8px; overflow:hidden; margin:14px 0; }
	.bpit-card > h2{ margin:0; padding:12px 16px; background:#f6f7f7; border-bottom:1px solid #dcdcde; font-size:14px; }
	.bpit-finding{ display:grid; grid-template-columns:125px 1fr; gap:14px; padding:12px 16px; border-top:1px solid #f0f0f1; }
	.bpit-finding:first-of-type{ border-top:0; }
	.bpit-pill{ display:inline-block; font-size:11px; font-weight:600; text-transform:uppercase; padding:2px 7px; border-radius:4px; color:#fff; margin-bottom:4px; }
	.bpit-pill.error{ background:#d63638; }
	.bpit-pill.warning{ background:#c77700; }
	.bpit-pill.info{ background:#2271b1; }
	.bpit-pillar{ display:inline-block; font-size:11px; font-weight:600; padding:2px 7px; border-radius:4px; background:#f0f0f1; color:#3c434a; }
	.bpit-fix{ background:#f6f7f7; border-left:3px solid #2271b1; padding:6px 10px; margin-top:6px; font-size:12.5px; }
	.bpit-table{ width:100%; border-collapse:collapse; }
	.bpit-table th, .bpit-table td{ text-align:left; padding:9px 12px; border-bottom:1px solid #f0f0f1; font-size:12.5px; vertical-align:top; }
	.bpit-table th{ background:#f6f7f7; font-weight:600; }
	.bpit-table tr:hover td{ background:#f9f9fb; }
	.bpit-chip{ display:inline-block; font-size:11px; font-weight:600; padding:2px 6px; border-radius:4px; margin:1px 2px 1px 0; }
	.bpit-chip.ok{ background:#edfaef; color:#008a20; }
	.bpit-chip.warn{ background:#fcf9e8; color:#c77700; }
	.bpit-chip.bad{ background:#fcf0f1; color:#d63638; }
	.bpit-probe-box{ display:none; background:#fff; border:1px solid #dcdcde; border-radius:8px; padding:12px 16px; margin:12px 0; }
	</style>

	<div class="wrap bpit-wrap">
		<h1><?php esc_html_e( 'Index Tracker — Search, GEO, AI & Citation Audit', 'blog-pro' ); ?></h1>
		<p class="description">
			<?php esc_html_e( 'Detects current and potential indexing blockers for Google/Bing search engines, AI answer crawlers (llms.txt, GPTBot, PerplexityBot, ClaudeBot), Generative Engine Optimization (GEO), and citation/E-E-A-T signals.', 'blog-pro' ); ?>
		</p>

		<?php if ( isset( $_GET['flushed'] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Rewrite rules flushed. /sitemap.xml, /robots.txt, and /llms.txt routes refreshed.', 'blog-pro' ); ?></p></div>
		<?php endif; ?>

		<div class="bpit-scores">
			<div class="bpit-score-card">
				<div class="v <?php echo esc_attr( $score_cls( $overall ) ); ?>"><?php echo (int) $overall; ?>/100</div>
				<div class="k"><?php esc_html_e( 'Overall Readiness', 'blog-pro' ); ?></div>
			</div>
			<div class="bpit-score-card">
				<div class="v <?php echo esc_attr( $score_cls( $scores['search'] ) ); ?>"><?php echo (int) $scores['search']; ?>/100</div>
				<div class="k"><?php esc_html_e( 'Search Engine Indexing', 'blog-pro' ); ?></div>
			</div>
			<div class="bpit-score-card">
				<div class="v <?php echo esc_attr( $score_cls( $scores['ai'] ) ); ?>"><?php echo (int) $scores['ai']; ?>/100</div>
				<div class="k"><?php esc_html_e( 'AI Crawlers & llms.txt', 'blog-pro' ); ?></div>
			</div>
			<div class="bpit-score-card">
				<div class="v <?php echo esc_attr( $score_cls( $scores['geo'] ) ); ?>"><?php echo (int) $scores['geo']; ?>/100</div>
				<div class="k"><?php esc_html_e( 'GEO (Entity & Structure)', 'blog-pro' ); ?></div>
			</div>
			<div class="bpit-score-card">
				<div class="v <?php echo esc_attr( $score_cls( $scores['citation'] ) ); ?>"><?php echo (int) $scores['citation']; ?>/100</div>
				<div class="k"><?php esc_html_e( 'Citation & E-E-A-T', 'blog-pro' ); ?></div>
			</div>
			<div class="bpit-score-card">
				<div class="v"><?php echo (int) $stats['indexable']; ?> / <?php echo (int) $stats['total']; ?></div>
				<div class="k"><?php esc_html_e( 'Indexable Published Posts', 'blog-pro' ); ?></div>
			</div>
		</div>

		<div class="bpit-toolbar">
			<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
				<button type="button" id="bpit-probe-btn" class="button button-primary"><?php esc_html_e( 'Verify Live Endpoints', 'blog-pro' ); ?></button>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'blogpro_it_flush', '1', $base_url ), 'blogpro_it_flush' ) ); ?>">
					<?php esc_html_e( 'Flush Rewrite Rules', 'blog-pro' ); ?>
				</a>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'blogpro_it_export', '1', $base_url ), 'blogpro_it_export' ) ); ?>">
					<?php esc_html_e( 'Export Audit CSV', 'blog-pro' ); ?>
				</a>
			</div>
			<div style="display:flex;gap:6px;flex-wrap:wrap;">
				<?php
				$p_tabs = array(
					'all'      => __( 'All Signals', 'blog-pro' ),
					'search'   => __( 'Search Engine', 'blog-pro' ),
					'ai'       => __( 'AI Crawlers', 'blog-pro' ),
					'geo'      => __( 'GEO', 'blog-pro' ),
					'citation' => __( 'Citation', 'blog-pro' ),
				);
				foreach ( $p_tabs as $pk => $pl ) :
					$u = add_query_arg( array( 'pillar' => $pk, 'pfilter' => $post_filter, 's' => $search ), $base_url );
					?>
					<a href="<?php echo esc_url( $u ); ?>" class="button <?php echo $pillar_filter === $pk ? 'button-secondary' : ''; ?>" <?php echo $pillar_filter === $pk ? 'style="font-weight:700;border-color:#2271b1;color:#2271b1;"' : ''; ?>>
						<?php echo esc_html( $pl ); ?>
					</a>
				<?php endforeach; ?>
			</div>
		</div>

		<div id="bpit-probe-box" class="bpit-probe-box">
			<strong><?php esc_html_e( 'Live Endpoint Probe', 'blog-pro' ); ?></strong>
			<div id="bpit-probe-list" style="margin-top:8px;"></div>
		</div>

		<div class="bpit-card">
			<h2><?php printf( esc_html__( 'Current & Potential Site-Wide Indexing Issues (%d)', 'blog-pro' ), count( $site_findings ) ); ?></h2>
			<?php if ( empty( $site_findings ) ) : ?>
				<div style="padding:14px 16px;color:#008a20;font-weight:600;">
					<?php esc_html_e( 'No site-wide indexing, AI crawler, GEO, or citation issues detected in this view.', 'blog-pro' ); ?>
				</div>
			<?php else : ?>
				<?php foreach ( $site_findings as $f ) : ?>
					<div class="bpit-finding">
						<div>
							<span class="bpit-pill <?php echo esc_attr( $f['severity'] ); ?>"><?php echo esc_html( 'error' === $f['severity'] ? __( 'Critical', 'blog-pro' ) : ( 'warning' === $f['severity'] ? __( 'Warning', 'blog-pro' ) : __( 'Notice', 'blog-pro' ) ) ); ?></span><br>
							<span class="bpit-pillar"><?php echo esc_html( $pillar_labels[ $f['pillar'] ] ?? $f['pillar'] ); ?></span>
						</div>
						<div>
							<div style="font-weight:600;font-size:13.5px;"><?php echo esc_html( $f['title'] ); ?></div>
							<div style="color:#3c434a;margin-top:3px;"><?php echo esc_html( $f['detail'] ); ?></div>
							<?php if ( '' !== $f['measured'] ) : ?>
								<div style="font-size:12px;color:#646970;margin-top:4px;"><strong><?php esc_html_e( 'Detected:', 'blog-pro' ); ?></strong> <?php echo esc_html( $f['measured'] ); ?></div>
							<?php endif; ?>
							<?php if ( '' !== $f['fix'] ) : ?>
								<div class="bpit-fix">
									<strong><?php esc_html_e( 'Fix:', 'blog-pro' ); ?></strong> <?php echo esc_html( $f['fix'] ); ?>
									<?php if ( $f['action_url'] && $f['action_label'] ) : ?>
										&nbsp;<a href="<?php echo esc_url( $f['action_url'] ); ?>"><?php echo esc_html( $f['action_label'] ); ?> &rarr;</a>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>

		<div class="bpit-toolbar" style="margin-top:20px;">
			<ul class="subsubsub" style="margin:0;">
				<?php
				$post_tabs = array(
					'issues'       => __( 'With Issues', 'blog-pro' ),
					'all'          => sprintf( __( 'All Posts (%d)', 'blog-pro' ), $stats['total'] ),
					'excluded'     => sprintf( __( 'Noindex / Protected (%d)', 'blog-pro' ), $stats['excluded'] + $stats['protected'] ),
					'no_takeaways' => sprintf( __( 'No Takeaways (%d)', 'blog-pro' ), $stats['no_takeaways'] ),
					'no_citations' => sprintf( __( 'No Citations (%d)', 'blog-pro' ), $stats['no_citations'] ),
					'thin'         => sprintf( __( 'Thin <300w (%d)', 'blog-pro' ), $stats['thin_posts'] ),
					'legacy_faq'   => sprintf( __( 'Legacy FAQ (%d)', 'blog-pro' ), $stats['legacy_faq'] ),
				);
				$pt_keys = array_keys( $post_tabs );
				$pt_last = end( $pt_keys );
				foreach ( $post_tabs as $tk => $tl ) :
					$tu = add_query_arg( array( 'pillar' => $pillar_filter, 'pfilter' => $tk, 's' => $search ), $base_url );
					?>
					<li><a href="<?php echo esc_url( $tu ); ?>" class="<?php echo $post_filter === $tk ? 'current' : ''; ?>"><?php echo esc_html( $tl ); ?></a><?php echo $tk !== $pt_last ? ' |' : ''; ?></li>
				<?php endforeach; ?>
			</ul>

			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" style="display:flex;gap:6px;">
				<input type="hidden" name="page" value="blogpro-index-tracker">
				<input type="hidden" name="pillar" value="<?php echo esc_attr( $pillar_filter ); ?>">
				<input type="hidden" name="pfilter" value="<?php echo esc_attr( $post_filter ); ?>">
				<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search post or issue…', 'blog-pro' ); ?>" style="width:210px;">
				<button type="submit" class="button"><?php esc_html_e( 'Filter', 'blog-pro' ); ?></button>
			</form>
		</div>

		<div class="bpit-card">
			<h2><?php esc_html_e( 'Per-Post Indexing, GEO & Citation Breakdown', 'blog-pro' ); ?></h2>
			<table class="bpit-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Post', 'blog-pro' ); ?></th>
						<th style="width:120px;"><?php esc_html_e( 'Index State', 'blog-pro' ); ?></th>
						<th style="width:230px;"><?php esc_html_e( 'GEO & Citation Signals', 'blog-pro' ); ?></th>
						<th><?php esc_html_e( 'Current / Potential Issues', 'blog-pro' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $post_rows ) ) : ?>
						<tr><td colspan="4"><?php esc_html_e( 'No posts match this filter.', 'blog-pro' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $post_rows as $r ) : ?>
							<tr>
								<td>
									<a href="<?php echo esc_url( get_edit_post_link( $r['id'] ) ?: '#' ); ?>"><strong><?php echo esc_html( $r['title'] ); ?></strong></a>
									<div style="font-size:11.5px;color:#646970;margin-top:3px;">
										<?php echo (int) $r['words']; ?> <?php esc_html_e( 'words', 'blog-pro' ); ?> ·
										<a href="<?php echo esc_url( get_edit_post_link( $r['id'] ) ?: '#' ); ?>"><?php esc_html_e( 'Edit', 'blog-pro' ); ?></a> |
										<a href="<?php echo esc_url( admin_url( 'admin.php?page=blogpro-seo-checker&post_id=' . $r['id'] ) ); ?>"><?php esc_html_e( 'SEO Report', 'blog-pro' ); ?></a> |
										<a href="<?php echo esc_url( $r['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View', 'blog-pro' ); ?></a>
									</div>
								</td>
								<td>
									<?php if ( 'indexable' === $r['index_state'] ) : ?>
										<span class="bpit-chip ok"><?php esc_html_e( 'Indexable', 'blog-pro' ); ?></span>
									<?php elseif ( 'excluded' === $r['index_state'] ) : ?>
										<span class="bpit-chip warn"><?php esc_html_e( 'Noindex', 'blog-pro' ); ?></span>
									<?php else : ?>
										<span class="bpit-chip bad"><?php esc_html_e( 'Protected', 'blog-pro' ); ?></span>
									<?php endif; ?>
								</td>
								<td>
									<span class="bpit-chip <?php echo $r['has_takeaways'] ? 'ok' : 'warn'; ?>"><?php esc_html_e( 'Takeaways', 'blog-pro' ); ?></span>
									<span class="bpit-chip <?php echo $r['citations'] > 0 ? 'ok' : 'warn'; ?>"><?php echo (int) $r['citations']; ?> <?php esc_html_e( 'Cite', 'blog-pro' ); ?></span>
									<span class="bpit-chip <?php echo $r['has_toc'] ? 'ok' : 'warn'; ?>"><?php esc_html_e( 'TOC', 'blog-pro' ); ?></span>
									<span class="bpit-chip <?php echo $r['has_image'] ? 'ok' : 'bad'; ?>"><?php esc_html_e( 'Image', 'blog-pro' ); ?></span>
									<span class="bpit-chip <?php echo $r['author_ok'] ? 'ok' : 'warn'; ?>"><?php esc_html_e( 'Author', 'blog-pro' ); ?></span>
									<?php if ( $r['has_faq'] ) : ?>
										<span class="bpit-chip ok"><?php esc_html_e( 'FAQPage', 'blog-pro' ); ?></span>
									<?php endif; ?>
								</td>
								<td>
									<?php if ( empty( $r['issues'] ) ) : ?>
										<span style="color:#008a20;font-weight:600;"><?php esc_html_e( 'Ready for Search, AI & Citation', 'blog-pro' ); ?></span>
									<?php else : ?>
										<ul style="margin:0;padding-left:16px;">
											<?php foreach ( $r['issues'] as $iss ) : ?>
												<li><?php echo esc_html( $iss ); ?></li>
											<?php endforeach; ?>
										</ul>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>

		<?php if ( $total_pages > 1 ) : ?>
			<div class="tablenav">
				<div class="tablenav-pages">
					<?php
					echo wp_kses_post( paginate_links( array(
						'base'    => add_query_arg( array( 'pillar' => $pillar_filter, 'pfilter' => $post_filter, 's' => $search, 'paged' => '%#%' ), $base_url ),
						'format'  => '',
						'current' => $paged,
						'total'   => $total_pages,
					) ) );
					?>
				</div>
			</div>
		<?php endif; ?>
	</div>

	<script>
	(function () {
		var btn  = document.getElementById('bpit-probe-btn');
		var box  = document.getElementById('bpit-probe-box');
		var list = document.getElementById('bpit-probe-list');
		if (!btn) return;

		btn.addEventListener('click', function () {
			btn.disabled = true;
			box.style.display = 'block';
			list.textContent = <?php echo wp_json_encode( __( 'Probing /robots.txt, /sitemap.xml, /llms.txt, REST API, and homepage…', 'blog-pro' ) ); ?>;

			var body = new URLSearchParams();
			body.set('action', 'blogpro_it_probe');
			body.set('nonce', <?php echo wp_json_encode( $probe_nonce ); ?>);

			fetch(<?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>, {
				method: 'POST',
				credentials: 'same-origin',
				body: body
			})
				.then(function (r) { return r.json(); })
				.then(function (j) {
					btn.disabled = false;
					if (!j || !j.success) {
						list.textContent = (j && j.data) ? j.data : 'Probe failed.';
						return;
					}
					list.innerHTML = '';
					j.data.results.forEach(function (item) {
						var row = document.createElement('div');
						row.style.cssText = 'padding:4px 0;font-size:13px;';
						var badge = document.createElement('span');
						badge.className = 'bpit-chip ' + (item.ok ? 'ok' : 'bad');
						badge.textContent = item.ok ? 'OK' : 'ISSUE';
						row.appendChild(badge);
						row.appendChild(document.createTextNode(' ' + item.label + ' — ' + item.note));
						list.appendChild(row);
					});
				})
				.catch(function () {
					btn.disabled = false;
					list.textContent = 'Request failed.';
				});
		});
	})();
	</script>
	<?php
}
