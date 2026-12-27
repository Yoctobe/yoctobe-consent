<?php
/**
 * Plugin Name:       Yoctobe Consent
 * Plugin URI:        https://github.com/yoctobe/yoctobe-consent
 * Description:       Light cookie banner that asks once. Holds videos and trackers until the visitor agrees, remembers the choice for a year, and works with popups, page caches, Polylang, WooCommerce and Google Consent Mode v2.
 * Version:           1.0.2
 * Requires at least: 6.1
 * Requires PHP:      7.4
 * Author:            Yoctobe
 * Author URI:        https://yoctobe.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       yoctobe-consent
 * Update URI:        https://github.com/yoctobe/yoctobe-consent
 *
 * The banner's class names and styles come from Kansleri Cookie Consent (GPLv2 or later, https://kansleri.fi).
 */
defined( 'ABSPATH' ) || exit;

if ( defined( 'YCC_VER' ) ) {
	return;
}
define( 'YCC_VER', '1.0.2' );
define( 'YCC_FILE', __FILE__ );
define( 'YCC_DIR', plugin_dir_path( __FILE__ ) );
define( 'YCC_URL', plugin_dir_url( __FILE__ ) );

require YCC_DIR . 'inc/settings.php';
require YCC_DIR . 'inc/update.php';
require YCC_DIR . 'inc/log.php';
require YCC_DIR . 'inc/admin.php';

register_activation_hook( __FILE__, 'ycc_activate' );

/** Two banners on one page would ask twice: while the Kansleri plugin is active, this one stays silent. */
add_action( 'plugins_loaded', function () {
	if ( defined( 'KNCC_VERSION' ) ) {
		add_action( 'admin_notices', function () {
			if ( current_user_can( 'activate_plugins' ) ) {
				echo '<div class="notice notice-info"><p>' . esc_html__( 'Yoctobe Consent has copied your cookie banner settings. It starts working as soon as Kansleri Cookie Consent is deactivated.', 'yoctobe-consent' ) . '</p></div>';
			}
		} );
		return;
	}
	require YCC_DIR . 'inc/front.php';
}, 5 );
