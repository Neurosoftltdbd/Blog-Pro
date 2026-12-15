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
		<article <?php post_class( 'flex flex-col bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-1' ); ?>>
			<a class="aspect-video bg-gray-100 block overflow-hidden shrink-0" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1">
				<?php if ( has_post_thumbnail() ) : $blogpro_img_args = array( 'alt' => '', 'class' => 'w-full h-full object-cover transform hover:scale-105 transition-transform duration-500', 'sizes' => '(max-width: 768px) 100vw, (max-width: 1024px) 50vw, 33vw' ); if ( 0 === $blogpro_card_idx ) { $blogpro_img_args['loading'] = 'eager'; } echo blogpro_responsive_img( get_post_thumbnail_id(), $blogpro_img_args ); else : ?>
					<div class="w-full h-full bg-linear-to-br from-indigo-100 to-purple-100"></div>
				<?php endif; $blogpro_card_idx++; ?>
			</a>
			<div class="flex flex-col flex-1 p-6">
				<div class="text-sm text-gray-700 mb-3"><?php blogpro_posted_on(); ?></div>
				<h2 class="text-lg font-bold text-gray-900 leading-snug mb-2 line-clamp-2"><a href="<?php the_permalink(); ?>" class="hover:text-indigo-600 transition-colors no-underline"><?php the_title(); ?></a></h2>
				<p class="text-gray-700 leading-relaxed text-sm line-clamp-3"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 20 ) ); ?></p>

				<div class="mt-auto pt-4">
					<a href="<?php the_permalink(); ?>" class="inline-flex items-center gap-1.5 text-sm font-semibold text-indigo-600 hover:text-indigo-800 transition-colors no-underline">
						<?php esc_html_e( 'Read more', 'blog-pro' ); ?> <span class="sr-only"><?php printf( esc_html__( 'about “%s”', 'blog-pro' ), esc_html( get_the_title() ) ); ?></span>
						<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
					</a>
				</div>
			</div>
		</article>
		<?php endwhile; ?>
	</div>

	<div class="mt-12">
		<?php blogpro_pagination(); ?>
	</div>

	<?php else : ?>
	<div class="text-center py-20">
		<div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-100 mb-6">
			<svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
		</div>
		<h2 class="text-2xl font-bold text-gray-900 mb-2"><?php esc_html_e( 'Nothing Found', 'blog-pro' ); ?></h2>
		<p class="text-gray-600 mb-6"><?php esc_html_e( 'Sorry, nothing matched your search terms. Try different keywords?', 'blog-pro' ); ?></p>
		<div class="max-w-md mx-auto"><?php get_search_form(); ?></div>
	</div>
	<?php endif; ?>
</div>
<?php get_footer(); ?>