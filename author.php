<?php
/**
 * Author archive template: author bio card plus the author's posts grid.
 */
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
?>
<div class="max-w-7xl mx-auto px-4 pt-9">
	<?php blogpro_breadcrumbs(); ?>

	<?php $blogpro_author = get_queried_object(); $author_posts = $blogpro_author ? (int) count_user_posts( $blogpro_author->ID ) : 0; ?>
	<div class="flex flex-col sm:flex-row items-center gap-6 p-8 bg-gray-50 border border-gray-100 rounded-3xl mb-10 shadow-sm">
		<div class="shrink-0">
			<?php echo get_avatar( $blogpro_author ? $blogpro_author->ID : 0, 80, '', '', array( 'class' => 'rounded-full shadow-md w-20 h-20' ) ); ?>
		</div>
		<div class="text-center sm:text-left">
			<h1 class="text-3xl md:text-4xl font-bold text-gray-900 mb-1"><?php echo esc_html( $blogpro_author ? $blogpro_author->display_name : '' ); ?></h1>
			<p class="text-gray-700 leading-relaxed"><?php echo esc_html( $blogpro_author ? get_the_author_meta( 'description', $blogpro_author->ID ) : '' ); ?></p>
			<p class="mt-2 text-sm text-gray-700">
				<?php
				printf(
					/* translators: %s: Number of posts by the author. */
					esc_html( _n( '%s post published', '%s posts published', $author_posts, 'blog-pro' ) ),
					esc_html( number_format_i18n( $author_posts ) )
				);
				?>
			</p>
		</div>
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
		<h2 class="text-2xl font-bold text-gray-900 mb-2"><?php esc_html_e( 'Nothing Found', 'blog-pro' ); ?></h2>
		<p class="text-gray-600"><?php esc_html_e( 'This author has not published any posts yet.', 'blog-pro' ); ?></p>
	</div>
	<?php endif; ?>
</div>
<?php get_footer(); ?>