<?php
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
while ( have_posts() ) : the_post();
?>
<article <?php post_class( 'w-full flex flex-col items-center px-4 md:px-0 pt-2 pb-8 overflow-x-clip' ); ?>>
	<div class="w-full max-w-7xl ">
		<?php blogpro_breadcrumbs(); ?>
	</div>
	<?php $blogpro_toc_on = function_exists( 'blogpro_toc_auto_enabled' ) && blogpro_toc_auto_enabled( get_the_ID() ); ?>
	<?php // Password posts: no TOC outline, tags, share, author box or related chrome around the form. ?>
	<?php $blogpro_toc_on = $blogpro_toc_on && ! post_password_required(); ?>
	<div class="w-full <?php echo $blogpro_toc_on ? 'max-w-5xl xl:max-w-6xl' : 'max-w-4xl'; ?> mx-auto py-2">
		<h1 class="entry-title text-2xl md:text-5xl text-center font-extrabold tracking-tight text-gray-900 py-2 leading-tight"><?php the_title(); ?></h1>
		
		<?php if ( has_post_thumbnail() ) : ?>
			<div class="w-full rounded-lg overflow-hidden my-8 bg-gray-100">
				<?php echo blogpro_responsive_img( get_post_thumbnail_id(), array( 'class' => 'w-full h-full object-cover aspect-video rounded-lg', 'sizes' => '(max-width: 820px) calc(100vw - 2rem), 665px', 'loading' => 'eager' ) ); ?>
			</div>
		<?php endif; ?>
		<div class="text-sm font-semibold text-indigo-600 tracking-widest py-4"><?php blogpro_posted_on(); ?></div>

		<div class="<?php echo $blogpro_toc_on ? 'lg:grid lg:grid-cols-[minmax(0,1fr)_260px] xl:grid-cols-[minmax(0,1fr)_300px] lg:gap-10 items-start' : ''; ?> [&_h2]:scroll-mt-24 [&_h3]:scroll-mt-24">
			<div class="entry-content prose prose-lg md:prose-xl prose-indigo prose-a:no-underline! prose-a:hover:underline! prose-table:m-0 max-w-none mx-auto mb-16 text-gray-800 leading-relaxed">
			<?php the_content(); wp_link_pages( array( 'before' => '<nav class="wp-link-pages my-6 flex flex-wrap gap-2" aria-label="' . esc_attr__( 'Page navigation', 'blog-pro' ) . '">', 'after' => '</nav>', 'link_before' => '<span class="px-3 py-1.5 rounded-lg border border-gray-200 text-indigo-600 font-semibold">', 'link_after' => '</span>' ) ); ?>
		</div>
		<?php if ( $blogpro_toc_on ) : ?>
			<aside class="hidden lg:block sticky top-20 max-h-[calc(100vh-6rem)] overflow-y-auto pb-2 scrollbar-none z-30">
				<?php echo blogpro_toc_nav( array( 'post_id' => get_the_ID(), 'compact' => true, 'progress' => true, 'class' => 'lg:block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
				<?php if ( function_exists( 'blogpro_ad' ) ) : blogpro_ad( 'sidebar' ); endif; ?>
			</aside>
		<?php endif; ?>
		</div>

		<?php
		// One related query for both the early mobile CTA and the full
		// related grid below (the grid reuses this same object).
		$related = post_password_required() ? null : blogpro_related_posts( get_the_ID(), 6 );
		if ( $related && $related->have_posts() && ! empty( $related->posts[0] ) ) :
			$blogpro_next_read = $related->posts[0];
			?>
			<a href="<?php echo esc_url( get_permalink( $blogpro_next_read ) ); ?>" class="md:hidden group flex items-center gap-4 p-4 mb-10 rounded-2xl border border-indigo-100 bg-indigo-50/70 no-underline">
				<span class="min-w-0 flex-1">
					<span class="block text-[11px] font-bold uppercase tracking-[0.14em] text-indigo-600 mb-1"><?php esc_html_e( 'Keep reading', 'blog-pro' ); ?></span>
					<span class="block font-bold text-gray-900 leading-snug line-clamp-2 group-hover:text-indigo-700 transition-colors"><?php echo esc_html( get_the_title( $blogpro_next_read ) ); ?></span>
					<span class="block text-xs text-gray-500 mt-1.5"><?php echo esc_html( get_the_date( '', $blogpro_next_read ) ); ?> &middot; <?php echo esc_html( blogpro_reading_time( $blogpro_next_read->ID ) ); ?></span>
				</span>
				<span class="shrink-0 w-10 h-10 rounded-full bg-indigo-600 text-white flex items-center justify-center group-hover:translate-x-0.5 transition-transform" aria-hidden="true">
					<svg viewBox="0 0 24 24" class="w-5 h-5 fill-none stroke-current" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
				</span>
			</a>
		<?php endif; ?>

		<?php if ( ! post_password_required() ) : ?>
		<?php
		$tags = get_the_tags();
		if ( $tags ) :
		?>
		<div class="flex flex-wrap gap-3 mb-16">
			<?php foreach ( $tags as $tag ) : ?>
				<a href="<?php echo esc_url( get_tag_link( $tag ) ); ?>" class="no-underline px-4 py-2 bg-indigo-50 text-indigo-700 rounded-full text-sm font-semibold hover:bg-indigo-100 hover:text-indigo-900 transition-colors">
					#<?php echo esc_html( $tag->name ); ?>
				</a>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>

	<div class="w-full max-w-7xl mx-auto flex flex-wrap items-center gap-4 my-16">
			<?php
			$share = blogpro_social_share();
			if ( $share ) :
				$settings = blogpro_social_share_settings();
			?>
			<p class="text-gray-900 font-bold shrink-0"><?php esc_html_e( 'Share:', 'blog-pro' ); ?></p>
			<div class="flex flex-wrap items-center gap-2" role="group" aria-label="<?php esc_attr_e( 'Share', 'blog-pro' ); ?>">
				<?php foreach ( $share as $platform => $data ) : ?>
					<a href="<?php echo esc_url( $data['url'] ); ?>" target="_blank" rel="noopener noreferrer" data-share-popup class="share-button flex items-center justify-center w-11 h-11 rounded-full text-white shadow-sm hover:scale-110 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-indigo-500 transition-transform duration-200 <?php echo esc_attr( $data['class'] ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Share on %s', 'blog-pro' ), $data['label'] ) ); ?>" title="<?php echo esc_attr( $data['label'] ); ?>">
						<svg viewBox="0 0 24 24" class="w-5 h-5 fill-current" aria-hidden="true" focusable="false"><?php echo $data['svg']; // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG path data from registered networks. ?></svg>
					</a>
				<?php endforeach; ?>
				<?php if ( ! empty( $settings['copy_link'] ) ) : ?>
					<button type="button" class="share-copy flex items-center justify-center w-11 h-11 rounded-full bg-white text-gray-700 border border-gray-200 shadow-sm hover:scale-110 hover:text-indigo-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-indigo-500 transition-transform duration-200" aria-label="<?php esc_attr_e( 'Copy link', 'blog-pro' ); ?>" title="<?php esc_attr_e( 'Copy link', 'blog-pro' ); ?>" data-share-copy data-copy-msg="<?php esc_attr_e( 'Link copied!', 'blog-pro' ); ?>" data-copy-fail="<?php esc_attr_e( 'Could not copy link', 'blog-pro' ); ?>">
						<svg viewBox="0 0 24 24" class="w-5 h-5 fill-current" aria-hidden="true" focusable="false"><path d="M16 1H4a2 2 0 00-2 2v14h2V3h12V1zm3 4H8a2 2 0 00-2 2v14a2 2 0 002 2h11a2 2 0 002-2V7a2 2 0 00-2-2zm0 16H8V7h11v14z"/></svg>
						<span class="sr-only"><?php esc_html_e( 'Copy link', 'blog-pro' ); ?></span>
					</button>
				<?php endif; ?>
			</div>
			<?php endif; ?>
		</div>

		<?php blogpro_post_nav(); ?>

		<div class="flex flex-col sm:flex-row items-center gap-6 p-8 bg-gray-50 border border-gray-100 rounded-3xl mb-20 shadow-sm">
			<div class="shrink-0">
				<?php echo get_avatar( get_the_author_meta( 'ID' ), 80, '', '', array( 'class' => 'rounded-full shadow-md w-20 h-20' ) ); ?>
			</div>
			<div class="text-center sm:text-left">
				<p class="text-xl font-bold text-gray-900 mb-1"><?php the_author(); ?></p>
				<?php $author_job = trim( (string) get_the_author_meta( 'blogpro_job_title' ) ); ?>
				<?php if ( $author_job ) : ?>
					<p class="text-sm font-semibold text-indigo-600 mb-1"><?php echo esc_html( $author_job ); ?></p>
				<?php endif; ?>
				<p class="text-gray-700 leading-relaxed"><?php echo esc_html( get_the_author_meta( 'description' ) ); ?></p>
			</div>
		</div>

		<?php if ( $related && $related->have_posts() ) : ?>
		<div class="mb-20">
			<h2 class="text-3xl font-bold text-gray-900 mb-8 border-b-2 border-indigo-500 inline-block pb-2"><?php esc_html_e( 'Related Posts', 'blog-pro' ); ?></h2>
			<div class="grid grid-cols-1 md:grid-cols-3 gap-8">
				<?php while ( $related->have_posts() ) : $related->the_post(); ?>
					<article class="flex flex-col bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-sm hover:shadow-xl transition-shadow duration-300">
						<a href="<?php the_permalink(); ?>" class="aspect-video bg-gray-100 block overflow-hidden" aria-hidden="true" tabindex="-1">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php echo blogpro_responsive_img( get_post_thumbnail_id(), array( 'alt' => '', 'class' => 'w-full h-full object-cover transform hover:scale-105 transition-transform duration-500', 'sizes' => '(max-width: 768px) 100vw, 33vw' ) ); ?>
							<?php else : ?>
								<div class="w-full h-full bg-linear-to-br from-indigo-100 to-purple-100"></div>
							<?php endif; ?>
						</a>
						<div class="p-2">
							<div class="text-sm text-gray-700 mb-1"><?php echo esc_html( get_the_date() ); ?> &middot; <?php echo esc_html( blogpro_reading_time() ); ?></div>
							<h3 class="text-base font-semibold text-gray-900 leading-snug line-clamp-2"><a href="<?php the_permalink(); ?>" class="hover:text-indigo-600 transition-colors no-underline"><?php the_title(); ?></a></h3>
						</div>
					</article>
				<?php endwhile; wp_reset_postdata(); ?>
			</div>
		</div>
		<?php endif; ?>

		<?php endif; // ! post_password_required() ?>

		<div class="mt-10">
			<?php if ( comments_open() || get_comments_number() ) : comments_template(); endif; ?>
		</div>
	</div>
</article>
<?php endwhile; get_footer(); ?>
