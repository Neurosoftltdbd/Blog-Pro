<?php
/**
 * Search results template: shows the query, matching posts grid and a
 * helpful no-results state (search form, topic shortcuts and latest posts).
 */
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();

$blogpro_search_query = get_search_query();
?>
<div class="max-w-7xl mx-auto px-4 pt-9">
	<?php blogpro_breadcrumbs(); ?>

	<div class="text-center justify-center items-center py-8">
		<h1 class="text-3xl md:text-5xl font-bold text-gray-900">
			<?php
			if ( '' !== $blogpro_search_query ) {
				printf(
					/* translators: %s: search query. */
					esc_html__( 'Search results for: %s', 'blog-pro' ),
					'<em>' . esc_html( $blogpro_search_query ) . '</em>'
				);
			} else {
				esc_html_e( 'Search', 'blog-pro' );
			}
			?>
		</h1>
		<?php if ( have_posts() ) : ?>
			<p class="mt-4 text-gray-700"><?php printf( esc_html( _n( '%s result found', '%s results found', (int) $wp_query->found_posts, 'blog-pro' ) ), esc_html( number_format_i18n( (int) $wp_query->found_posts ) ) ); ?></p>
		<?php endif; ?>
	</div>

	<?php if ( have_posts() ) : ?>
	<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
		<?php $blogpro_card_idx = 0; while ( have_posts() ) : the_post(); ?>
		<?php blogpro_post_card( $blogpro_card_idx, false ); $blogpro_card_idx++; ?>
		<?php endwhile; ?>
	</div>

	<div class="mt-12">
		<?php blogpro_pagination(); ?>
	</div>

	<?php else : ?>
	<div class="py-12 md:py-16 max-w-4xl mx-auto">
		<div class="text-center">
			<div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-100 mb-6">
				<svg class="w-8 h-8 text-gray-400" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
			</div>
			<h2 class="text-2xl md:text-3xl font-bold text-gray-900 mb-2"><?php esc_html_e( 'Nothing found for that search', 'blog-pro' ); ?></h2>
			<p class="text-gray-600 mb-7 max-w-xl mx-auto"><?php esc_html_e( 'Try a shorter or more general keyword, check the spelling, or explore the topics and latest articles below.', 'blog-pro' ); ?></p>
			<div class="max-w-md mx-auto"><?php get_search_form(); ?></div>
		</div>

		<div class="mt-14 grid gap-10 md:grid-cols-2">
			<section aria-labelledby="bp-search-topics">
				<h2 id="bp-search-topics" class="text-lg font-bold text-gray-900 mb-4"><?php esc_html_e( 'Browse topics', 'blog-pro' ); ?></h2>
				<?php
				$blogpro_topics = get_categories(
					array(
						'orderby'    => 'count',
						'order'      => 'DESC',
						'number'     => 12,
						'hide_empty' => true,
					)
				);
				if ( ! empty( $blogpro_topics ) ) :
					?>
					<ul class="flex flex-wrap gap-2 list-none p-0 m-0">
						<?php foreach ( $blogpro_topics as $blogpro_topic ) : ?>
							<li>
								<a href="<?php echo esc_url( get_category_link( $blogpro_topic ) ); ?>" class="inline-block px-4 py-2 bg-indigo-50 text-indigo-700 rounded-full text-sm font-semibold hover:bg-indigo-100 hover:text-indigo-900 transition-colors no-underline">
									<?php echo esc_html( $blogpro_topic->name ); ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="text-gray-500 text-sm"><?php esc_html_e( 'No topics yet.', 'blog-pro' ); ?></p>
				<?php endif; ?>
			</section>

			<section aria-labelledby="bp-search-latest">
				<h2 id="bp-search-latest" class="text-lg font-bold text-gray-900 mb-4"><?php esc_html_e( 'Latest articles', 'blog-pro' ); ?></h2>
				<?php
				$blogpro_latest = new WP_Query(
					array(
						'post_type'           => 'post',
						'posts_per_page'      => 5,
						'ignore_sticky_posts' => true,
						'no_found_rows'       => true,
					)
				);
				if ( $blogpro_latest->have_posts() ) {
					blogpro_widget_post_list( $blogpro_latest );
				} else {
					echo '<p class="text-gray-500 text-sm">' . esc_html__( 'No articles published yet.', 'blog-pro' ) . '</p>';
				}
				?>
			</section>
		</div>

		<?php
		$blogpro_posts_page = (int) get_option( 'page_for_posts' );
		$blogpro_blog_url   = $blogpro_posts_page ? get_permalink( $blogpro_posts_page ) : home_url( '/' );
		?>
		<div class="text-center mt-12">
			<a href="<?php echo esc_url( $blogpro_blog_url ); ?>" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-indigo-600 text-white font-semibold hover:bg-indigo-700 transition-colors no-underline">
				<?php esc_html_e( 'Browse all articles', 'blog-pro' ); ?>
				<span aria-hidden="true">&rarr;</span>
			</a>
		</div>
	</div>
	<?php endif; ?>
</div>
<?php get_footer(); ?>
