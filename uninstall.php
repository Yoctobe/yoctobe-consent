<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'ycc\_%' OR option_name LIKE '\_transient\_ycc\_%' OR option_name LIKE '\_transient\_timeout\_ycc\_%'" ); // phpcs:ignore
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}ycc_log" ); // phpcs:ignore
