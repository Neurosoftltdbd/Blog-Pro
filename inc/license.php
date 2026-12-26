<?php
/**
 * Blog Pro license activation.
 *
 * The theme is pro-only: without a valid license key the site shows a
 * notice, and the "License" admin screen (Blog Pro → License) asks for
 * the key. The key is verified against a standalone endpoint
 * (blogpro-license.php, to be hosted on the site, e.g.
 * https://nhrepon.com/blogpro-license.php). On success the pro flag is
 * stored in the option `blogpro_pro_active`.
 *
 * Options:
 * - blogpro_license_server (string, default '') — endpoint URL.
 * - blogpro_pro_active (bool) — 1 when activated.
 * - blogpro_license_key (string) — SHA-256 hash of the key (debug/backup).
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * URL of the license verification endpoint.
 *
 * @return string
 */
function blogpro_license_server_url() {
	$url = (string) get_option( 'blogpro_license_server', '' );
	return apply_filters( 'blogpro_license_server_url', $url );
}

/**
 * Verify a license key against the endpoint.
 *
 * @param string $key License key.
 * @return array Response data (with 'valid' => true/false), or empty on failure.
 */
function blogpro_license_verify_key( $key ) {
	$url = blogpro_license_server_url();
	if ( empty( $url ) ) {
		return array();
	}

	$args = array(
		'method' => 'POST',
		'body'   => array( 'key' => $key ),
		'timeout' => 5,
	);

	$response = wp_safe_remote_post( $url, $args );
	if ( is_wp_error( $response ) ) {
		return array();
	}

	if ( (int) wp_remote_retrieve_response_code( $response ) !== 200 ) {
		return array();
	}

	$body = wp_remote_retrieve_body( $response );
	$data = json_decode( (string) $body, true );
	if ( ! is_array( $data ) ) {
		return array();
	}

	return $data;
}

/**
 * Whether the pro license is active.
 *
 * @return bool
 */
function blogpro_license_is_active() {
	return (bool) get_option( 'blogpro_pro_active', false );
}

/**
 * Admin URL for the License submenu.
 *
 * @return string
 */
function blogpro_license_admin_url() {
	$base = admin_url( 'options-general.php?page=blogpro-dashboard' );
	return $base . ( strpos( $base, '?' ) ? '&' : '?' ) . 'blogpro-license';
}

/**
 * Admin notice shown when the license is missing.
 */
function blogpro_license_missing_notice() {
	if ( blogpro_license_is_active() ) {
		return;
	}
	$url     = esc_url( blogpro_license_admin_url() );
	$label   = esc_html__( 'License', 'blog-pro' );
	$anchor  = '<a href="' . $url . '">' . $label . '</a>';
	$msg     = sprintf(
		esc_html__( 'Blog Pro license key required to use the theme. Go to Blog Pro → %s to activate.', 'blog-pro' ),
		$anchor
	);
	echo '<div class="notice notice-warning is-dismissible"><p>' . $msg . '</p></div>';
}
add_action( 'admin_notices', 'blogpro_license_missing_notice' );

/**
 * Handle the license activation form submission.
 */
function blogpro_license_process_activation() {
	if ( ! isset( $_POST['blogpro_license_key'] ) ) {
		return;
	}
	check_admin_referer( 'blogpro_license_activate', 'blogpro_license_nonce' );

	$key = sanitize_text_field( wp_unslash( $_POST['blogpro_license_key'] ) );
	if ( '' === $key ) {
		return;
	}

	// Allow the server URL to be set via the form.
	if ( isset( $_POST['blogpro_license_server'] ) ) {
		$server = sanitize_text_field( wp_unslash( $_POST['blogpro_license_server'] ) );
		if ( '' !== $server ) {
			update_option( 'blogpro_license_server', $server );
		}
	}

	// Store the user name (informational).
	if ( isset( $_POST['blogpro_license_user'] ) ) {
		$user = sanitize_text_field( wp_unslash( $_POST['blogpro_license_user'] ) );
		if ( '' !== $user ) {
			update_option( 'blogpro_license_user', $user );
		}
	}

	$result = blogpro_license_verify_key( $key );
	if ( ! empty( $result['valid'] ) ) {
		update_option( 'blogpro_pro_active', 1 );
		update_option( 'blogpro_license_key', hash( 'sha256', $key ) );
		wp_redirect( add_query_arg( 'blogpro_license', 'activated', wp_get_current_uri() ) );
		exit;
	}

	wp_redirect( add_query_arg( 'blogpro_license', 'invalid', wp_get_current_uri() ) );
	exit;
}
add_action( 'admin_init', 'blogpro_license_process_activation' );

/**
 * Render the License admin screen.
 *
 * @return void
 */
function blogpro_render_license_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$active = blogpro_license_is_active();
	$server = blogpro_license_server_url();

	echo '<div class="wrap blogpro-license-wrap">';
	echo '<h1>' . esc_html__( 'Blog Pro License', 'blog-pro' ) . '</h1>';

	if ( isset( $_GET['blogpro_license'] ) ) {
		if ( 'activated' === $_GET['blogpro_license'] ) {
			echo '<div class="notice notice-success is-dismissible"><p>'
				. esc_html__( 'License activated. All Blog Pro features are now available.', 'blog-pro' )
				. '</p></div>';
		} else {
			echo '<div class="notice notice-error is-dismissible"><p>'
				. esc_html__( 'Invalid license key.', 'blog-pro' )
				. '</p></div>';
		}
	}

	if ( $active ) {
		echo '<div class="notice notice-success is-dismissible"><p>'
			. esc_html__( 'Your license is active. All Blog Pro features are available.', 'blog-pro' )
			. '</p></div>';
		echo '<p><a href="' . esc_url( admin_url( 'options-general.php?page=blogpro-dashboard' ) ) . '">'
			. esc_html__( 'Back to Dashboard', 'blog-pro' )
			. '</a></p>';
	} else {
		echo '<p>' . esc_html__( 'Enter your license key to activate the theme.', 'blog-pro' ) . '</p>';
		echo '<form method="post">';
		echo wp_nonce_field( 'blogpro_license_activate', 'blogpro_license_nonce' );
		echo '<table class="form-table">';
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'License key', 'blog-pro' ) . '</th>';
		echo '<td><input type="text" name="blogpro_license_key" class="regular-text" /></td>';
		echo '</tr>';
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'User name', 'blog-pro' ) . '</th>';
		echo '<td><input type="text" name="blogpro_license_user" class="regular-text" value="' . esc_attr( get_option( 'blogpro_license_user', '' ) ) . '" /></td>';
		echo '</tr>';
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'License server URL', 'blog-pro' ) . '</th>';
		echo '<td><input type="text" name="blogpro_license_server" class="regular-text" value="' . esc_attr( $server ) . '" />';
		echo '<p class="description">' . esc_html__( 'Optional: the endpoint URL (e.g. https://nhrepon.com/blogpro-license.php).', 'blog-pro' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		echo '</table>';
		echo '<p class="submit"><input type="submit" class="button-primary" value="' . esc_attr__( 'Activate', 'blog-pro' ) . '" /></p>';
		echo '</form>';
	}

	echo '</div>';
}
