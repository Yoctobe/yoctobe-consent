<?php
/**
 * Settings > Cookie banner.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_options_page( 'Yoctobe Consent', __( 'Cookie banner', 'yoctobe-consent' ), 'manage_options', 'yoctobe-consent', 'ycc_admin' );
} );
add_filter( 'plugin_action_links_' . plugin_basename( YCC_FILE ), function ( $l ) {
	array_unshift( $l, '<a href="' . esc_url( admin_url( 'options-general.php?page=yoctobe-consent' ) ) . '">' . esc_html__( 'Settings', 'yoctobe-consent' ) . '</a>' );
	return $l;
} );

function ycc_fields() {
	return array(
		'texts'  => array(
			'heading_text' => 'Heading', 'description_text' => 'Description', 'accept_text' => 'Accept button', 'reject_text' => 'Reject button',
			'customize_text' => 'Customize button', 'save_text' => 'Save button', 'policy_link_text' => 'Policy link', 'settings_link_text' => 'Settings button label',
			'iframe_placeholder_text' => 'Message on a held video', 'iframe_accept_text' => 'Button on a held video',
			'category_name_necessary' => 'Necessary: name', 'category_desc_necessary' => 'Necessary: description',
			'category_name_analytics' => 'Analytics: name', 'category_desc_analytics' => 'Analytics: description',
			'category_name_marketing' => 'Marketing: name', 'category_desc_marketing' => 'Marketing: description',
			'category_name_preferences' => 'Preferences: name', 'category_desc_preferences' => 'Preferences: description',
		),
		'colors' => array(
			'banner_bg_color' => 'Background', 'heading_color' => 'Heading', 'body_color' => 'Text', 'primary_color' => 'Main button', 'primary_text_color' => 'Main button text',
			'secondary_color' => 'Second button', 'secondary_text_color' => 'Second button text',
		),
		'checks' => array(
			'show_floating_btn' => 'Show a small button that reopens the banner', 'block_iframes' => 'Hold videos until consent', 'block_html_scripts' => 'Hold trackers until consent',
			'consent_mode' => 'Google Consent Mode v2', 'consent_mode_advanced' => 'Load Google tags before consent, without cookies (advanced mode)',
		),
	);
}

add_action( 'admin_post_ycc_save', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( '', 403 );
	}
	check_admin_referer( 'ycc_save' );
	$in    = wp_unslash( $_POST ); // phpcs:ignore
	$langs = ycc_langs();
	$lang  = isset( $in['ycc_lang'], $langs[ $in['ycc_lang'] ] ) ? $in['ycc_lang'] : ycc_default_lang();
	$main  = $lang === ycc_default_lang();
	$name  = $main ? 'ycc_settings' : 'ycc_texts_' . $lang;
	$opt   = (array) get_option( $name, array() );
	$f     = ycc_fields();
	$auto  = ycc_builtin( $lang );
	foreach ( $f['texts'] as $k => $label ) {
		$v         = isset( $in[ $k ] ) && is_string( $in[ $k ] ) ? sanitize_textarea_field( $in[ $k ] ) : '';
		$opt[ $k ] = $v === $auto[ $k ] ? '' : $v;
	}
	if ( $main ) {
		foreach ( $f['colors'] as $k => $label ) {
			$c = isset( $in[ $k ] ) ? sanitize_hex_color( $in[ $k ] ) : '';
			if ( $c ) {
				$opt[ $k ] = $c;
			}
		}
		foreach ( $f['checks'] as $k => $label ) {
			$opt[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		$opt['banner_style']    = in_array( $in['banner_style'], array( 'corner', 'bar', 'modal' ), true ) ? $in['banner_style'] : 'corner';
		$opt['text_style_mode'] = 'plugin' === $in['text_style_mode'] ? 'plugin' : 'theme';
		$opt['policy_page_id']  = isset( $in['policy_page_id'] ) ? absint( $in['policy_page_id'] ) : $opt['policy_page_id'];
		$opt['rules']           = sanitize_textarea_field( $in['rules'] );
	} else {
		// Colours and layout are the same in every language.
		$opt = array_intersect_key( $opt, $auto );
	}
	update_option( $name, $opt, true );

	$list = array();
	$desc = array();
	foreach ( isset( $in['cookies'] ) && is_array( $in['cookies'] ) ? $in['cookies'] : array() as $c ) {
		$c = array_map( 'sanitize_text_field', array_filter( (array) $c, 'is_string' ) ) + array( 'name' => '', 'category' => 'necessary', 'provider' => '', 'duration' => '', 'description' => '' );
		if ( '' === $c['name'] ) {
			continue;
		}
		$c['category']      = in_array( $c['category'], YCC_CATS, true ) ? $c['category'] : 'necessary';
		$list[]             = $c;
		$desc[ $c['name'] ] = $c['description'];
	}
	if ( $main ) {
		update_option( 'ycc_cookies', $list, false );
	} else {
		update_option( 'ycc_cookie_descriptions_' . $lang, $desc, false );
	}
	ycc_purge();
	wp_safe_redirect( admin_url( 'options-general.php?page=yoctobe-consent&ycc_lang=' . rawurlencode( $lang ) . '&done=1' ) );
	exit;
} );

/** The banner is part of the page, so saved pages have to be made again. */
function ycc_purge() {
	do_action( 'litespeed_purge_all' );
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
	if ( function_exists( 'wpfc_clear_all_cache' ) ) {
		wpfc_clear_all_cache();
	}
	if ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain();
	}
	if ( function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all();
	}
}
add_action( 'upgrader_process_complete', function ( $u, $x ) {
	if ( isset( $x['type'], $x['plugins'] ) && 'plugin' === $x['type'] && in_array( plugin_basename( YCC_FILE ), (array) $x['plugins'], true ) ) {
		ycc_purge();
	}
}, 10, 2 );

function ycc_admin() {
	$langs = ycc_langs();
	$lang  = isset( $_GET['ycc_lang'], $langs[ $_GET['ycc_lang'] ] ) ? sanitize_key( $_GET['ycc_lang'] ) : ycc_default_lang(); // phpcs:ignore
	$main  = $lang === ycc_default_lang();
	$s     = ycc_settings( $lang );
	$f     = ycc_fields();
	$n     = ycc_log_totals();
	$sum   = max( 1, array_sum( $n ) );
	?>
<div class="wrap ycc">
	<h1><?php esc_html_e( 'Cookie banner', 'yoctobe-consent' ); ?></h1>
	<style>
	.ycc .box{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:4px 20px 16px;margin:16px 0;max-width:980px}
	.ycc .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:12px 20px}
	.ycc label span{display:block;margin-bottom:4px;font-weight:600}.ycc .grid input[type=text],.ycc textarea,.ycc .grid select{width:100%}
	.ycc td input,.ycc td select{width:100%}.ycc input[type=color]{width:64px;height:34px;padding:2px}.ycc .on{display:block;margin:8px 0}
	</style>
	<?php if ( isset( $_GET['done'] ) ) : // phpcs:ignore ?>
	<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved. Page caches were cleared.', 'yoctobe-consent' ); ?></p></div>
	<?php endif; ?>
	<p>
		<?php
		/* translators: 1-3: percentages, 4: number of choices */
		echo esc_html( sprintf( __( 'Last 30 days: %1$d%% accepted, %2$d%% refused, %3$d%% chose for themselves (%4$d choices).', 'yoctobe-consent' ), round( 100 * $n['accept'] / $sum ), round( 100 * $n['reject'] / $sum ), round( 100 * $n['custom'] / $sum ), array_sum( $n ) ) );
		?>
		<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ycc_export' ), 'ycc_export' ) ); ?>"><?php esc_html_e( 'Download the consent log', 'yoctobe-consent' ); ?></a>
	</p>
	<?php if ( count( $langs ) > 1 ) : ?>
	<nav class="nav-tab-wrapper">
		<?php foreach ( $langs as $k => $label ) : ?>
		<a class="nav-tab<?php echo $k === $lang ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'options-general.php?page=yoctobe-consent&ycc_lang=' . rawurlencode( $k ) ) ); ?>"><?php echo esc_html( $label ); ?></a>
		<?php endforeach; ?>
	</nav>
	<?php endif; ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="ycc_save"><input type="hidden" name="ycc_lang" value="<?php echo esc_attr( $lang ); ?>">
		<?php wp_nonce_field( 'ycc_save' ); ?>
		<div class="box"><h2><?php esc_html_e( 'Texts', 'yoctobe-consent' ); ?></h2><div class="grid">
		<?php foreach ( $f['texts'] as $k => $label ) : ?>
			<label><span><?php echo esc_html( $label ); ?></span>
			<?php if ( preg_match( '/desc|placeholder/', $k ) ) : ?>
				<textarea rows="3" name="<?php echo esc_attr( $k ); ?>"><?php echo esc_textarea( $s[ $k ] ); ?></textarea>
			<?php else : ?>
				<input type="text" name="<?php echo esc_attr( $k ); ?>" value="<?php echo esc_attr( $s[ $k ] ); ?>">
			<?php endif; ?>
			</label>
		<?php endforeach; ?>
		</div></div>
		<?php if ( $main ) : ?>
		<div class="box"><h2><?php esc_html_e( 'Look', 'yoctobe-consent' ); ?></h2><div class="grid">
			<label><span><?php esc_html_e( 'Position', 'yoctobe-consent' ); ?></span><select name="banner_style">
				<?php foreach ( array( 'corner' => 'Corner', 'bar' => 'Bar at the bottom', 'modal' => 'Centre of the screen' ) as $k => $label ) : ?>
				<option value="<?php echo esc_attr( $k ); ?>"<?php selected( $s['banner_style'], $k ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select></label>
			<label><span><?php esc_html_e( 'Font', 'yoctobe-consent' ); ?></span><select name="text_style_mode">
				<option value="theme"<?php selected( $s['text_style_mode'], 'theme' ); ?>>Same as the site</option><option value="plugin"<?php selected( $s['text_style_mode'], 'plugin' ); ?>>Plain system font</option>
			</select></label>
			<label><span><?php esc_html_e( 'Cookie policy page', 'yoctobe-consent' ); ?></span><select name="policy_page_id"><option value="0">-</option>
				<?php foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 500, 'orderby' => 'title', 'order' => 'ASC', 'lang' => '', 'suppress_filters' => false ) ) as $p ) : // Pages of every language. ?>
				<option value="<?php echo (int) $p->ID; ?>"<?php selected( (int) $s['policy_page_id'], $p->ID ); ?>><?php echo esc_html( get_the_title( $p ) ); ?></option>
				<?php endforeach; ?>
			</select></label>
			<?php foreach ( $f['colors'] as $k => $label ) : ?>
			<label><span><?php echo esc_html( $label ); ?></span><input type="color" name="<?php echo esc_attr( $k ); ?>" value="<?php echo esc_attr( $s[ $k ] ); ?>"></label>
			<?php endforeach; ?>
		</div></div>
		<div class="box"><h2><?php esc_html_e( 'Behaviour', 'yoctobe-consent' ); ?></h2>
			<?php foreach ( $f['checks'] as $k => $label ) : ?>
			<label class="on"><input type="checkbox" name="<?php echo esc_attr( $k ); ?>" value="1"<?php checked( (bool) $s[ $k ] ); ?>> <?php echo esc_html( $label ); ?></label>
			<?php endforeach; ?>
			<label><span><?php esc_html_e( 'Extra rules, one per line: part of an address | necessary, analytics, marketing or preferences', 'yoctobe-consent' ); ?></span>
			<textarea name="rules" rows="3" placeholder="google.com/maps/embed | marketing"><?php echo esc_textarea( $s['rules'] ); ?></textarea></label>
		</div>
		<?php endif; ?>
		<div class="box"><h2><?php esc_html_e( 'Cookies listed on the policy page', 'yoctobe-consent' ); ?></h2>
			<table class="widefat" id="ycc-cookies"><thead><tr><th>Name</th><th>Category</th><th>Provider</th><th>Duration</th><th>Purpose</th></tr></thead><tbody>
			<?php
			$rows = ycc_cookies( $lang );
			if ( $main ) {
				$rows = array_merge( $rows, array_fill( 0, 3, array( 'name' => '' ) ) );
			}
			foreach ( $rows as $i => $c ) :
				$c += array( 'category' => 'necessary', 'provider' => '', 'duration' => '', 'description' => '' );
				?>
				<tr>
				<?php foreach ( array( 'name', 'category', 'provider', 'duration', 'description' ) as $k ) : ?>
					<td>
					<?php if ( 'category' === $k ) : ?>
						<select name="cookies[<?php echo (int) $i; ?>][category]"<?php disabled( ! $main ); ?>>
						<?php foreach ( YCC_CATS as $o ) : ?>
							<option<?php selected( $c['category'], $o ); ?>><?php echo esc_html( $o ); ?></option>
						<?php endforeach; ?>
						</select>
					<?php else : ?>
						<input type="text" name="cookies[<?php echo (int) $i; ?>][<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( is_scalar( $c[ $k ] ) ? $c[ $k ] : '' ); ?>"<?php echo $main || 'description' === $k ? '' : ' readonly'; ?>>
					<?php endif; ?>
					</td>
				<?php endforeach; ?>
				</tr>
			<?php endforeach; ?>
			</tbody></table>
			<p class="description"><?php esc_html_e( 'Clear a name to remove its line. Show the list on a page with [yoctobe_cookie_policy].', 'yoctobe-consent' ); ?></p>
		</div>
		<?php submit_button(); ?>
	</form>
</div>
	<?php
}
