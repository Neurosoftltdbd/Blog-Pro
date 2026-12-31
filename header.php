<?php if ( ! defined( 'ABSPATH' ) ) exit; ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="manifest" href="<?php echo esc_url( home_url( '/manifest.json' ) ); ?>">
<?php wp_head(); ?>
</head>
<body <?php body_class( 'bg-white' ); ?> >
<?php wp_body_open(); ?>
<a class="fixed left-[-9999px] top-0 bg-gray-900 text-white px-4 py-2.5 z-999 focus:left-2.5 focus:top-2.5 no-underline" href="#main"><?php esc_html_e( 'Skip to content', 'blog-pro' ); ?></a>

<header class="w-full bg-white/80 backdrop-blur-md border-b border-gray-100 sticky top-0 z-50">
	<div class="w-full max-w-7xl h-15 mx-auto flex justify-between items-center px-4">
		<div class="site-branding min-w-0 max-w-45">
			<?php
			$logo_id = get_theme_mod( 'custom_logo' );
			if ( $logo_id ) :
			?>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
					<?php echo blogpro_responsive_img( $logo_id, array(
						'class'   => 'w-full h-15 object-contain',
						'alt'     => '',
						'sizes'   => '(max-width: 200px) 100vw, 200px',
						// Eager (=fetchpriority high in the img builder) only
						// where the logo can be the LCP; on singulars the hero
						// image is LCP and must not share top priority.
						'loading' => is_singular() ? 'lazy' : 'eager',
					) ); ?>
				</a>
			<?php else : ?>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home" class="text-xl font-bold tracking-tighter text-indigo-600 hover:text-indigo-800 transition-colors no-underline pl-2 md:pl-0"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></a>
			<?php endif; ?>
			</div>

<!-- Desktop menu -->
		<nav role="navigation" class="primary-nav hidden md:flex" id="primary-menu" aria-label="<?php esc_attr_e( 'Primary', 'blog-pro' ); ?>">
			<?php
			$menu_classes = 'flex flex-col md:flex-row md:space-x-8 space-y-4 md:space-y-0 w-full text-gray-700 font-medium [&_a]:transition-colors [&_a:hover]:text-indigo-600 [&_li:hover]:font-bold [&_li]:transition-all [&_li]:ease-in-out [&_li]:duration-300';
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu( array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => $menu_classes,
					'depth'          => 2,
					'walker'         => new Blogpro_Nav_Walker(),
					'is_mobile'      => false,
				) );
			} else {
				echo '<ul class="' . esc_attr($menu_classes) . '">';
				echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'blog-pro' ) . '</a></li>';
				echo '<li><a href="' . esc_url( home_url( '/blog/' ) ) . '">' . esc_html__( 'Blog', 'blog-pro' ) . '</a></li>';
				echo '<li><a href="' . esc_url( home_url( '/about/' ) ) . '">' . esc_html__( 'About', 'blog-pro' ) . '</a></li>';
				echo '<li><a href="' . esc_url( home_url( '/contact/' ) ) . '">' . esc_html__( 'Contact', 'blog-pro' ) . '</a></li></ul>';
			}
			?>
		</nav>
		<?php if ( function_exists( 'blogpro_wcom_cart_icon' ) ) blogpro_wcom_cart_icon(); ?>
			<button type="button" class="header-search-toggle p-2.5 text-gray-600 hover:text-indigo-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 cursor-pointer" aria-label="<?php esc_attr_e( 'Open search', 'blog-pro' ); ?>" aria-expanded="false" aria-controls="header-search">
				<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
			</button>
			<button class="nav-toggle md:hidden p-2.5 text-gray-600 hover:text-indigo-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 cursor-pointer" aria-label="<?php esc_attr_e( 'Toggle menu', 'blog-pro' ); ?>" aria-expanded="false" aria-controls="mobile-menu">
				<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
			</button>
	</div>
	<!-- Header search (site-wide; live suggestions enhanced by main.js) -->
	<div id="header-search" class="hidden border-t border-gray-100 bg-white/95 backdrop-blur-md">
		<div class="max-w-xl mx-auto px-4 py-3">
			<?php get_search_form(); ?>
		</div>
	</div>
	<!-- Mobile menu -->
		<nav class="mobile-nav w-full bg-blue-50 border-b border-gray-100 hidden p-0 max-h-[calc(100dvh-3.75rem)] overflow-y-auto" id="mobile-menu" aria-label="<?php esc_attr_e( 'Primary', 'blog-pro' ); ?>">
			<?php
			$menu_classes = 'flex flex-col bg-gray-50 p-0 pl-0 [&_li:hover]:bg-gray-600 [&_li:hover]:text-white [&_li]:py-2 [&_li]:px-4 [&_li]:transition-all [&_li]:ease-in-out [&_li]:duration-500 [&_li]:w-full  [&_a]:w-full';
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu( array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => $menu_classes,
					'depth'          => 2,
					'walker'         => new Blogpro_Nav_Walker(),
					'is_mobile'      => true
				) );
			} else {
				echo '<ul class="' . esc_attr($menu_classes) . '">';
				echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'blog-pro' ) . '</a></li>';
				echo '<li><a href="' . esc_url( home_url( '/blog/' ) ) . '">' . esc_html__( 'Blog', 'blog-pro' ) . '</a></li>';
				echo '<li><a href="' . esc_url( home_url( '/about/' ) ) . '">' . esc_html__( 'About', 'blog-pro' ) . '</a></li>';
				echo '<li><a href="' . esc_url( home_url( '/contact/' ) ) . '">' . esc_html__( 'Contact', 'blog-pro' ) . '</a></li></ul>';
			}
			?>
		</nav>
		<noscript><style>#mobile-menu{display:block}.nav-toggle{display:none}</style></noscript>
</header>

<main class="w-full min-h-screen" id="main" tabindex="-1">
