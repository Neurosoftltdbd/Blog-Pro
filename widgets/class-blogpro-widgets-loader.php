<?php
/**
 * Loads and registers all Blog Pro custom widgets.
 * Widget classes live in this folder, one per file.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function blogpro_load_widget_classes() {
	require_once BLOGPRO_DIR . '/widgets/class-blogpro-recent-posts-widget.php';
	require_once BLOGPRO_DIR . '/widgets/class-blogpro-related-posts-widget.php';
	require_once BLOGPRO_DIR . '/widgets/class-blogpro-popular-posts-widget.php';
	require_once BLOGPRO_DIR . '/widgets/class-blogpro-categories-widget.php';
}
add_action( 'widgets_init', 'blogpro_load_widget_classes' );

/**
 * Shared thumb+title+date list for the Recent/Related widgets
 * (identical markup previously copy-pasted in both classes).
 * Thumb link is aria-hidden: the adjacent title link names the post,
 * and the thumbnail alt is "" so AT doesn't hear the filename twice.
 *
 * @param WP_Query $q Query already positioned at loop start.
 */
function blogpro_widget_post_list( $q ) {
	?>
	<ul class="space-y-4 list-none p-0 m-0">
		<?php while ( $q->have_posts() ) : $q->the_post(); ?>
			<li class="flex gap-3 items-start">
				<a href="<?php the_permalink(); ?>" class="shrink-0 w-16 h-16 rounded-lg overflow-hidden block bg-gray-100" aria-hidden="true" tabindex="-1">
					<?php if ( has_post_thumbnail() ) : ?>
						<?php echo blogpro_responsive_img( get_post_thumbnail_id(), array( 'alt' => '', 'class' => 'w-full h-full object-cover', 'sizes' => '64px' ) ); ?>
					<?php endif; ?>
				</a>
				<div class="min-w-0 flex-1">
					<h3 class="text-sm font-semibold leading-snug mb-1 line-clamp-2">
						<a href="<?php the_permalink(); ?>" class="hover:text-indigo-400 transition-colors no-underline"><?php the_title(); ?></a>
					</h3>
					<span class="text-xs opacity-70"><?php echo esc_html( get_the_date() ); ?></span>
				</div>
			</li>
		<?php endwhile; wp_reset_postdata(); ?>
	</ul>
	<?php
}

function blogpro_register_widgets() {
	register_widget( 'BlogPro_Recent_Posts_Widget' );
	register_widget( 'BlogPro_Related_Posts_Widget' );
	register_widget( 'BlogPro_Popular_Posts_Widget' );
	register_widget( 'BlogPro_Categories_Widget' );
}
add_action( 'widgets_init', 'blogpro_register_widgets', 99 );
