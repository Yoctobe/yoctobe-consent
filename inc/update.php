<?php
/**
 * Updates from GitHub. The site reads the version number of the published plugin about once an hour. When it is newer,
 * WordPress's own updater downloads and installs it. Nothing has to be uploaded to the site.
 */
defined( 'ABSPATH' ) || exit;

defined( 'YCC_REPO' ) || define( 'YCC_REPO', 'yoctobe/yoctobe-consent' );

function ycc_latest( $fresh = false ) {
	$v = $fresh ? false : get_transient( 'ycc_latest' );
	if ( false === $v ) {
		$url = apply_filters( 'ycc_update_version_url', 'https://raw.githubusercontent.com/' . YCC_REPO . '/main/yoctobe-consent.php' );
		$r   = wp_remote_get( $url, array( 'timeout' => 10, 'limit_response_size' => 4096 ) );
		$v   = 200 === wp_remote_retrieve_response_code( $r ) && preg_match( '/^ \* Version:\s*(\d+(?:\.\d+){1,3})\s*$/m', wp_remote_retrieve_body( $r ), $m ) ? $m[1] : '';
		set_transient( 'ycc_latest', $v, $v ? 30 * MINUTE_IN_SECONDS : 10 * MINUTE_IN_SECONDS );
	}
	return $v;
}

add_filter( 'update_plugins_github.com', function ( $update, $data, $file ) {
	if ( plugin_basename( YCC_FILE ) !== $file ) {
		return $update;
	}
	$v = ycc_latest();
	return $v ? array(
		'slug'         => dirname( $file ),
		'version'      => $v,
		'url'          => 'https://github.com/' . YCC_REPO,
		'package'      => apply_filters( 'ycc_update_package_url', 'https://github.com/' . YCC_REPO . '/archive/refs/heads/main.zip', $v ),
		'requires'     => '6.1',
		'requires_php' => '7.4',
	) : $update;
}, 10, 3 );

add_filter( 'auto_update_plugin', function ( $on, $item ) {
	return isset( $item->plugin ) && plugin_basename( YCC_FILE ) === $item->plugin ? true : $on;
}, 10, 2 );

/** GitHub names the folder after the branch. Keep the folder this site already uses, and refuse a wrong or older package. */
add_filter( 'upgrader_source_selection', function ( $source, $remote, $upgrader, $extra = array() ) {
	global $wp_filesystem;
	if ( is_wp_error( $source ) || empty( $extra['plugin'] ) || plugin_basename( YCC_FILE ) !== $extra['plugin'] || ! $wp_filesystem ) {
		return $source;
	}
	$main = trailingslashit( $source ) . 'yoctobe-consent.php';
	$code = $wp_filesystem->exists( $main ) ? (string) $wp_filesystem->get_contents( $main ) : '';
	if ( ! preg_match( '/^ \* Version:\s*(\d+(?:\.\d+){1,3})\s*$/m', $code, $m ) || ! $wp_filesystem->exists( trailingslashit( $source ) . 'inc/front.php' ) ) {
		return new WP_Error( 'ycc_package', 'The downloaded package is not Yoctobe Consent.' );
	}
	if ( version_compare( $m[1], YCC_VER, '<' ) ) {
		return new WP_Error( 'ycc_stale', 'The downloaded package is older than the installed version.' );
	}
	$want = trailingslashit( $remote ) . dirname( $extra['plugin'] );
	if ( untrailingslashit( $source ) !== $want ) {
		if ( ! $wp_filesystem->move( untrailingslashit( $source ), $want, true ) ) {
			return new WP_Error( 'ycc_folder', 'The package folder could not be renamed.' );
		}
		$source = trailingslashit( $want );
	}
	return $source;
}, 20, 4 );

add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'ycc_update_check' ) ) {
		wp_schedule_event( time() + wp_rand( 60, 900 ), 'hourly', 'ycc_update_check' );
	}
} );
register_deactivation_hook( YCC_FILE, function () {
	wp_clear_scheduled_hook( 'ycc_update_check' );
} );

add_action( 'ycc_update_check', 'ycc_self_update' );
function ycc_self_update() {
	$v = ycc_latest( true );
	if ( ! $v || ! version_compare( $v, YCC_VER, '>' ) ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/admin.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
	delete_site_transient( 'update_plugins' );
	wp_update_plugins();
	$list = get_site_transient( 'update_plugins' );
	$file = plugin_basename( YCC_FILE );
	if ( empty( $list->response[ $file ] ) ) {
		return;
	}
	if ( ! WP_Upgrader::create_lock( 'ycc_update', 10 * MINUTE_IN_SECONDS ) ) {
		return;
	}
	$done = ( new WP_Automatic_Updater() )->update( 'plugin', $list->response[ $file ] );
	WP_Upgrader::release_lock( 'ycc_update' );
	update_option( 'ycc_update_log', gmdate( 'Y-m-d H:i' ) . ' UTC: ' . YCC_VER . ' to ' . $v . ': ' . ( $done && ! is_wp_error( $done ) ? 'installed' : ( is_wp_error( $done ) ? $done->get_error_message() : 'not installed' ) ), false );
}

/** Address to call right after a release, so the site does not wait for the hourly check. At most one check a minute. */
add_action( 'rest_api_init', function () {
	register_rest_route( 'ycc/v1', '/update', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			if ( ! get_transient( 'ycc_ping' ) ) {
				set_transient( 'ycc_ping', 1, MINUTE_IN_SECONDS );
				wp_schedule_single_event( time() - 1, 'ycc_update_check', array( 'ping' ) );
				spawn_cron();
			}
			$r = new WP_REST_Response( array( 'installed' => YCC_VER, 'last' => (string) get_option( 'ycc_update_log', '' ) ) );
			$r->header( 'Cache-Control', 'no-store' );
			$r->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
			return $r;
		},
	) );
} );
