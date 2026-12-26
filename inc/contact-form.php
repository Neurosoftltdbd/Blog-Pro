<?php
/**
 * Handle contact form submissions — save to DB as custom post type
 * (view under Dashboard → Blog Pro → Contact) and mail the admin.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function blogpro_handle_contact_form() {
	if ( empty( $_POST['blogpro_contact_submit'] ) ) return;

	if ( ! isset( $_POST['blogpro_contact_nonce'] ) || ! is_string( $_POST['blogpro_contact_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['blogpro_contact_nonce'] ) ), 'blogpro_contact' ) ) {
		set_transient( 'blogpro_contact_status_' . blogpro_visitor_key(), 'error', 60 );
		return;
	}

	// Honeypot — bots fill every field, humans never see this one.
	if ( ! empty( $_POST['website_url'] ) ) {
		set_transient( 'blogpro_contact_status_' . blogpro_visitor_key(), 'success', 60 ); // pretend success, drop silently
		return;
	}

	// Support contact_name, name, or first_name + last_name
	$name = '';
	if ( ! empty( $_POST['contact_name'] ) ) {
		$name = sanitize_text_field( wp_unslash( $_POST['contact_name'] ) );
	} elseif ( ! empty( $_POST['name'] ) ) {
		$name = sanitize_text_field( wp_unslash( $_POST['name'] ) );
	} elseif ( ! empty( $_POST['first_name'] ) || ! empty( $_POST['last_name'] ) ) {
		$name = trim( sanitize_text_field( wp_unslash( $_POST['first_name'] ?? '' ) ) . ' ' . sanitize_text_field( wp_unslash( $_POST['last_name'] ?? '' ) ) );
	}

	// Support contact_email or email
	$email = '';
	if ( ! empty( $_POST['contact_email'] ) ) {
		$email = sanitize_email( wp_unslash( $_POST['contact_email'] ) );
	} elseif ( ! empty( $_POST['email'] ) ) {
		$email = sanitize_email( wp_unslash( $_POST['email'] ) );
	}

	// Quotation & business fields (essential for Bangladesh business inquiries)
	$phone   = ! empty( $_POST['contact_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['contact_phone'] ) ) : ( ! empty( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '' );
	$service = ! empty( $_POST['service'] ) ? sanitize_text_field( wp_unslash( $_POST['service'] ) ) : ( ! empty( $_POST['service_needed'] ) ? sanitize_text_field( wp_unslash( $_POST['service_needed'] ) ) : '' );
	$company = ! empty( $_POST['company'] ) ? sanitize_text_field( wp_unslash( $_POST['company'] ) ) : '';
	$budget  = ! empty( $_POST['budget'] ) ? sanitize_text_field( wp_unslash( $_POST['budget'] ) ) : ( ! empty( $_POST['package'] ) ? sanitize_text_field( wp_unslash( $_POST['package'] ) ) : '' );

	$user_message = '';
	if ( ! empty( $_POST['contact_message'] ) ) {
		$user_message = sanitize_textarea_field( wp_unslash( $_POST['contact_message'] ) );
	} elseif ( ! empty( $_POST['message'] ) ) {
		$user_message = sanitize_textarea_field( wp_unslash( $_POST['message'] ) );
	}

	// For quick quotation forms, message might be brief
	if ( empty( $user_message ) && ( $service || $budget ) ) {
		$user_message = sprintf( 'Quotation requested for service: %s', $service ?: 'General inquiry' );
	}

	if ( ! $name || ! is_email( $email ) || ! $user_message ) {
		set_transient( 'blogpro_contact_status_' . blogpro_visitor_key(), 'error', 60 );
		return;
	}

	// Bound field lengths before storage/mail (anti-flood).
	$name         = mb_substr( $name, 0, 100 );
	$phone        = mb_substr( $phone, 0, 40 );
	$service      = mb_substr( $service, 0, 100 );
	$company      = mb_substr( $company, 0, 100 );
	$budget       = mb_substr( $budget, 0, 100 );
	$user_message = mb_substr( $user_message, 0, 5000 );

	// Per-IP rate limit: the public nonce is fetchable by bots, so
	// accepted submissions are capped per connection IP per hour.
	// Use the proxy-aware client-IP resolver (shared with the analytics
	// module) so a site behind Cloudflare/reverse proxy doesn't throttle
	// every visitor to the edge IP's 5-submission shared budget.
	$rate_ip = '';
	if ( function_exists( 'blogpro_analytics_client_ip' ) ) {
		$rate_ip = blogpro_analytics_client_ip();
	}
	if ( '' === $rate_ip && ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
		$rate_ip = filter_var( (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ), FILTER_VALIDATE_IP ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
	}
	$rate_limit = (int) apply_filters( 'blogpro_contact_rate_limit', 5 );
	// Atomic check-and-increment (flock) — a get/set transient pair let
	// concurrent bursts all pass before any of them wrote.
	if ( ! blogpro_rate_limit_allow( 'contact:' . ( $rate_ip ?: 'anon' ), max( 1, $rate_limit ), HOUR_IN_SECONDS ) ) {
		set_transient( 'blogpro_contact_status_' . blogpro_visitor_key(), 'error', 60 );
		return;
	}

	$is_quote   = ( ! empty( $service ) || ! empty( $budget ) || ! empty( $_POST['is_quotation'] ) );
	$lead_type  = $is_quote ? 'Quotation Request' : 'Contact Message';

	// Build human-friendly formatted message block
	$meta_details = array();
	if ( $phone )   $meta_details[] = 'Phone / WhatsApp: ' . $phone;
	if ( $company ) $meta_details[] = 'Company: ' . $company;
	if ( $service ) $meta_details[] = 'Service: ' . $service;
	if ( $budget )  $meta_details[] = 'Package / Budget: ' . $budget;

	$formatted_message = '';
	if ( ! empty( $meta_details ) ) {
		$formatted_message .= "[" . $lead_type . "]\n" . implode( "\n", $meta_details ) . "\n\nDetails / Requirements:\n";
	}
	$formatted_message .= $user_message;

	$meta_input = array(
		'_blogpro_contact_name'    => $name,
		'_blogpro_contact_email'   => $email,
		'_blogpro_contact_message' => $formatted_message,
		'_blogpro_contact_type'    => $is_quote ? 'quotation' : 'general',
	);
	if ( $phone )   $meta_input['_blogpro_contact_phone']   = $phone;
	if ( $service ) $meta_input['_blogpro_contact_service'] = $service;
	if ( $company ) $meta_input['_blogpro_contact_company'] = $company;
	if ( $budget )  $meta_input['_blogpro_contact_budget']  = $budget;

	$post_id = wp_insert_post( array(
		'post_type'    => 'blogpro_contact',
		'post_status'  => 'private',
		'post_title'   => sprintf( '[%s] %s — %s', $is_quote ? 'Quotation' : 'Message', $name, $email ),
		'post_content' => $formatted_message,
		'meta_input'   => $meta_input,
	) );

	if ( ! $post_id || is_wp_error( $post_id ) ) {
		set_transient( 'blogpro_contact_status_' . blogpro_visitor_key(), 'error', 60 );
		return;
	}

	$to      = get_option( 'admin_email' );
	$subject = sprintf( '[%s] New %s from %s', get_bloginfo( 'name' ), $lead_type, $name );
	$body    = "Type: $lead_type\nName: $name\nEmail: $email\n";
	if ( $phone )   $body .= "Phone / WhatsApp: $phone\n";
	if ( $company ) $body .= "Company: $company\n";
	if ( $service ) $body .= "Service: $service\n";
	if ( $budget )  $body .= "Package / Budget: $budget\n";
	$body   .= "\nMessage / Requirements:\n$user_message";
	$headers = array( 'Reply-To: <' . $email . '>' );

	// Best-effort email notification
	wp_mail( $to, $subject, $body, $headers );

	set_transient( 'blogpro_contact_status_' . blogpro_visitor_key(), 'success', 60 );
}
add_action( 'init', 'blogpro_handle_contact_form' );

function blogpro_visitor_key() {
	return md5( ( isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : 'anon' ) . ( isset( $_SERVER['HTTP_USER_AGENT'] ) ? $_SERVER['HTTP_USER_AGENT'] : '' ) );
}

/**
 * Register the contact submission CPT.
 * Called on init (theme load) and on-demand in the contact page.
 * Lives here (always loaded) rather than in the admin-menu file so the
 * front-end form handler can rely on it; see inc/inc.php gating.
 */
function blogpro_contact_register_cpt() {
	register_post_type( 'blogpro_contact', array(
		'labels' => array(
			'name'          => __( 'Contact Messages', 'blog-pro' ),
			'singular_name' => __( 'Contact Message', 'blog-pro' ),
		),
		'public'       => false,
		'show_ui'      => false,
		'show_in_menu' => false,
		'supports'     => array( 'title' ),
		'capability_type' => 'post',
		'map_meta_cap' => true,
	) );
}
// Priority 5: must exist before blogpro_handle_contact_form() (priority 10)
// inserts a submission via wp_insert_post().
add_action( 'init', 'blogpro_contact_register_cpt', 5 );

/**
 * Contact submissions hold visitor PII (name/email/phone). The menus and
 * handlers already require manage_options, but the CPT's generic 'post'
 * capability_type would otherwise grant read/edit/delete meta caps to
 * Editors via their private-post caps (visible through any future
 * REST/XML-RPC exposure). Map the meta caps for this type to
 * manage_options at the core level so every path agrees.
 */
add_filter( 'map_meta_cap', function ( $caps, $cap, $user_id, $args ) {
	if ( ! in_array( $cap, array( 'read_post', 'edit_post', 'delete_post' ), true ) || empty( $args[0] ) ) {
		return $caps;
	}
	$post = get_post( $args[0] );
	if ( $post && 'blogpro_contact' === $post->post_type ) {
		return array( 'manage_options' );
	}
	return $caps;
}, 10, 4 );

function blogpro_contact_form_status() {
	$key    = blogpro_visitor_key();
	$status = get_transient( 'blogpro_contact_status_' . $key );
	if ( $status ) delete_transient( 'blogpro_contact_status_' . $key );
	return $status;
}
