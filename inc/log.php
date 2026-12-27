<?php
/**
 * Proof of consent. One line per choice: when, what, and the random number kept in the visitor's own consent cookie.
 * No IP address, browser details or account is stored.
 */
defined( 'ABSPATH' ) || exit;

function ycc_log_name() {
	global $wpdb;
	return $wpdb->prefix . 'ycc_log';
}

function ycc_log_table() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t = ycc_log_name();
	dbDelta( "CREATE TABLE $t (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  at datetime NOT NULL,
  ref varchar(32) NOT NULL DEFAULT '',
  choice varchar(10) NOT NULL DEFAULT '',
  analytics tinyint(1) NOT NULL DEFAULT 0,
  marketing tinyint(1) NOT NULL DEFAULT 0,
  preferences tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY at (at)
) {$wpdb->get_charset_collate()};" );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'ycc/v1', '/choice', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $r ) {
			global $wpdb;
			$choice = (string) $r['choice'];
			$ref    = (string) $r['ref'];
			if ( ! in_array( $choice, array( 'accept', 'reject', 'custom' ), true ) || ! preg_match( '/^[a-f0-9]{16,32}$/', $ref ) ) {
				return new WP_REST_Response( null, 400 );
			}
			$t = ycc_log_name();
			// A ceiling per day, so the table cannot be flooded.
			if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE at > %s", gmdate( 'Y-m-d 00:00:00' ) ) ) < 5000 ) { // phpcs:ignore
				$wpdb->insert( $t, array(
					'at'          => gmdate( 'Y-m-d H:i:s' ),
					'ref'         => $ref,
					'choice'      => $choice,
					'analytics'   => (int) (bool) $r['a'],
					'marketing'   => (int) (bool) $r['m'],
					'preferences' => (int) (bool) $r['p'],
				) );
			}
			return new WP_REST_Response( null, 204 );
		},
	) );
} );

add_action( 'wp_scheduled_delete', function () {
	global $wpdb;
	$t = ycc_log_name();
	$wpdb->query( $wpdb->prepare( "DELETE FROM $t WHERE at < %s", gmdate( 'Y-m-d H:i:s', strtotime( '-13 months' ) ) ) ); // phpcs:ignore
} );

function ycc_log_totals( $days = 30 ) {
	global $wpdb;
	$t   = ycc_log_name();
	$out = array( 'accept' => 0, 'reject' => 0, 'custom' => 0 );
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT choice, COUNT(*) n FROM $t WHERE at > %s GROUP BY choice", gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) ) as $r ) { // phpcs:ignore
		if ( isset( $out[ $r->choice ] ) ) {
			$out[ $r->choice ] = (int) $r->n;
		}
	}
	return $out;
}

add_action( 'admin_post_ycc_export', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( '', 403 );
	}
	check_admin_referer( 'ycc_export' );
	global $wpdb;
	$t = ycc_log_name();
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=consent-log-' . gmdate( 'Y-m-d' ) . '.csv' );
	$o = fopen( 'php://output', 'w' );
	fputcsv( $o, array( 'time_utc', 'reference', 'choice', 'analytics', 'marketing', 'preferences' ), ',', '"', '\\' );
	$last = 0;
	do {
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE id > %d ORDER BY id LIMIT 1000", $last ), ARRAY_A ); // phpcs:ignore
		foreach ( $rows as $r ) {
			$last = (int) $r['id'];
			unset( $r['id'] );
			fputcsv( $o, $r, ',', '"', '\\' );
		}
	} while ( count( $rows ) === 1000 );
	fclose( $o );
	exit;
} );
