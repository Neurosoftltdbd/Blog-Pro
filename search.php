<?php
/**
 * Search results template: shows the query, matching posts grid and a
 * no-results state with the search form.
 */
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
?>
<div class="max-w-7xl mx-auto px-4 pt-9">
	<?php blogpro_breadcrumbs(); ?>

	<div class="text-center justify-center items-center py-8">
		<h1 class="text-3xl md:text-5xl font-bold text-gray-900">
			<?php printf( esc_html__( 'Search results for: %s', 'blog-pro' ), '<em>' . esc_html( get_search_query() ) . '</em>' ); ?>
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
	<div class="text-center py-20">
		<div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-100 mb-6">
			<svg class="w-8 h-8 text-gray-400" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
		</div>
		<h2 class="text-2xl font-bold text-gray-900 mb-2"><?php esc_html_e( 'Nothing Found', 'blog-pro' ); ?></h2>
		<p class="text-gray-600 mb-6"><?php esc_html_e( 'Sorry, nothing matched your search terms. Try different keywords?', 'blog-pro' ); ?></p>
		<div class="max-w-md mx-auto"><?php get_search_form(); ?></div>
	</div>
	<?php endif; ?>
</div>
<?php get_footer(); ?>