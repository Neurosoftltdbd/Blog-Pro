<?php
/**
 * Blog Pro license verification endpoint.
 *
 * Place this file on your site (e.g., https://nhrepon.com/blogpro-license.php).
 * It expects a POST with a 'key' parameter and responds with JSON.
 *
 * Valid keys are read from blogpro-license-keys.json in the same directory.
 *
 * Supported formats:
 * 1. Structured (recommended):
 * {
 *   "version": 1,
 *   "keys": [
 *     { "key": "BP-PRO-ABCD-1234", "user": "Jane Doe", "siteUrl": "https://example.com" }
 *   ]
 * }
 *
 * 2. Simple array of key strings (legacy):
 * [ "BP-PRO-ABCD-1234" ]
 */
header( 'Content-Type: application/json; charset=utf-8' );

if ( $_SERVER['REQUEST_METHOD'] !== 'POST' ) {
	echo json_encode( array( 'valid' => false, 'error' => 'method_not_allowed' ) );
	exit;
}

$keysFile = __DIR__ . '/blogpro-license-keys.json';
$keys     = array();

if ( file_exists( $keysFile ) ) {
	$raw = file_get_contents( $keysFile );
	$data = json_decode( (string) $raw, true );

	if ( is_array( $data ) ) {
		if ( isset( $data['keys'] ) && is_array( $data['keys'] ) ) {
			// Structured format: each entry has a 'key' field.
			foreach ( $data['keys'] as $entry ) {
				if ( is_array( $entry ) && ! empty( $entry['key'] ) ) {
					$keys[] = $entry['key'];
				}
			}
		} elseif ( array_values( $data ) === $data ) {
			// Legacy format: a plain array of key strings.
			$keys = $data;
		}
	}
}

$key = isset( $_POST['key'] ) ? (string) $_POST['key'] : '';

if ( in_array( $key, $keys, true ) ) {
	echo json_encode( array( 'valid' => true, 'plan' => 'pro' ) );
} else {
	echo json_encode( array( 'valid' => false, 'reason' => 'invalid' ) );
}
