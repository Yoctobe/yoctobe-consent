<?php
/**
 * What visitors get: the guard in the head, the banner, and pages in which videos and trackers wait for consent.
 * The page is the same for everyone, so page caches can keep it; the visitor's choice is applied in the browser.
 */
defined( 'ABSPATH' ) || exit;

/** Frames that wait: part of the address => category. */
function ycc_frames() {
	return array(
		'youtube.com/embed'           => 'marketing',
		'youtube-nocookie.com/embed'  => 'marketing',
		'player.vimeo.com'            => 'marketing',
		'dailymotion.com/embed'       => 'marketing',
		'geo.dailymotion.com/player'  => 'marketing',
		'tiktok.com/embed'            => 'marketing',
		'tiktok.com/player'           => 'marketing',
		'facebook.com/plugins'        => 'marketing',
	);
}

/** Trackers that wait: part of the address => category. */
function ycc_scripts() {
	$google = array(
		'googletagmanager.com/gtag'   => 'analytics',
		'googletagmanager.com/gtm.js' => 'analytics marketing',
		'gtg/measurement.php'         => 'analytics',
		'google-analytics.com'        => 'analytics',
		'googleadservices.com'        => 'marketing',
	);
	$other  = array(
		'clarity.ms'                  => 'analytics',
		'hotjar.com'                  => 'analytics',
		'plausible.io'                => 'analytics',
		'matomo'                      => 'analytics',
		'mc.yandex.'                  => 'analytics',
		'cdn.segment.com'             => 'analytics',
		'connect.facebook.net'        => 'marketing',
		'fbevents.js'                 => 'marketing',
		'snap.licdn.com'              => 'marketing',
		'js.hs-scripts.com'           => 'marketing',
		'js.hs-analytics.net'         => 'marketing',
		'analytics.tiktok.com'        => 'marketing',
		'static.ads-twitter.com'      => 'marketing',
		's.pinimg.com/ct'             => 'marketing',
		'sc-static.net/scevent'       => 'marketing',
		'bat.bing.com'                => 'marketing',
		'widget.trustpilot.com'       => 'marketing',
		'widget.intercom.io'          => 'preferences',
		'client.crisp.chat'           => 'preferences',
		'assets.calendly.com'         => 'preferences',
	);
	$s = ycc_settings();
	return empty( $s['consent_mode_advanced'] ) || empty( $s['consent_mode'] ) ? $google + $other : $other;
}

/** The site's own rules, one per line: "part of an address | category". They come first. */
function ycc_rules() {
	$out = array();
	foreach ( preg_split( '/\R/', (string) ycc_settings()['rules'] ) as $line ) {
		$p = array_map( 'trim', explode( '|', $line ) );
		if ( 2 === count( $p ) && strlen( $p[0] ) > 3 && in_array( $p[1], YCC_CATS, true ) ) {
			$out[ strtolower( $p[0] ) ] = $p[1];
		}
	}
	return $out;
}

function ycc_match( $list, $url ) {
	foreach ( $list as $part => $cat ) {
		if ( false !== stripos( $url, $part ) ) {
			return 'necessary' === $cat ? '' : $cat;
		}
	}
	return '';
}

function ycc_off() {
	return is_admin() || is_feed() || is_embed() || isset( $_GET['elementor-preview'] ) || isset( $_GET['et_fb'] ); // phpcs:ignore
}

/* ---------- The page ---------- */

add_action( 'template_redirect', function () {
	$s = ycc_settings();
	if ( ! ycc_off() && ( $s['block_iframes'] || $s['block_html_scripts'] ) ) {
		ob_start( 'ycc_page' );
	}
}, 0 );

function ycc_page( $html ) {
	if ( false === stripos( $html, '<html' ) ) {
		return $html;
	}
	$s     = ycc_settings();
	$rules = ycc_rules();
	if ( $s['block_html_scripts'] ) {
		$list    = $rules + ycc_scripts();
		$handles = (array) get_option( 'ycc_handles', array() );
		$new     = preg_replace_callback( '~<script\b([^>]*)>(.*?)</script>~is', function ( $m ) use ( $list, $handles ) {
			if ( preg_match( '~\sid=["\']?ycc-|\sdata-kncc-~i', $m[1] ) ) {
				return $m[0];
			}
			$type = preg_match( '~\stype\s*=\s*["\']?([^"\'\s>]+)~i', $m[1], $t ) ? strtolower( $t[1] ) : '';
			if ( $type && 'module' !== $type && ! preg_match( '~^(text|application)/(x-)?(java|ecma)script$~', $type ) ) {
				return $m[0];
			}
			$id  = preg_match( '~\sid\s*=\s*["\']([^"\']+)~i', $m[1], $i ) ? preg_replace( '~-js(-(after|before|extra))?$~', '', $i[1] ) : '';
			$cat = $id && isset( $handles[ $id ] ) ? $handles[ $id ] : '';
			if ( ! $cat && preg_match( '~\ssrc\s*=\s*["\']?([^"\'\s>]+)~i', $m[1], $u ) ) {
				$cat = ycc_match( $list, html_entity_decode( $u[1] ) );
			} elseif ( ! $cat && isset( $list['googletagmanager.com/gtag'] ) && preg_match( '~\bgtag\(\s*["\'](config|js)["\']~', $m[2] ) ) {
				$cat = 'analytics';
			} elseif ( ! $cat && preg_match( '~\bfbq\(\s*["\']init|_linkedin_partner_id|\bttq\.load\(~', $m[2] ) ) {
				$cat = 'marketing';
			} elseif ( ! $cat && preg_match( '~_hjSettings|\bclarity\.ms/tag~', $m[2] ) ) {
				$cat = 'analytics';
			}
			if ( ! $cat || 'necessary' === $cat ) {
				return $m[0];
			}
			$attr = preg_replace( '~\stype\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)~i', '', $m[1] );
			return '<script type="text/plain" data-kncc-category="' . esc_attr( $cat ) . '"' . ( 'module' === $type ? ' data-kncc-type="module"' : '' ) . $attr . '>' . $m[2] . '</script>';
		}, $html );
		$html = null === $new ? $html : $new;
	}
	if ( $s['block_iframes'] ) {
		$list = $rules + ycc_frames();
		// Also inside scripts: some popups keep the frame's code as text until they are opened.
		$new = preg_replace_callback( '~<iframe\b([^>]*?)\ssrc(\s*=\s*)(["\'])(.*?)\3~is', function ( $m ) use ( $list ) {
			$cat = ycc_match( $list, $m[4] );
			return $cat ? '<iframe data-kncc-category="' . esc_attr( $cat ) . '"' . $m[1] . ' data-kncc-src' . $m[2] . $m[3] . $m[4] . $m[3] : $m[0];
		}, $html );
		$html = null === $new ? $html : $new;
	}
	return $html;
}

/* ---------- Head ---------- */

add_action( 'wp_head', function () {
	if ( ycc_off() ) {
		return;
	}
	$s     = ycc_settings();
	$pairs = function ( $a ) {
		$o = array();
		foreach ( $a as $k => $v ) {
			$o[] = array( $k, $v );
		}
		return $o;
	};
	$rules = array_filter( ycc_rules(), function ( $c ) {
		return 'necessary' !== $c;
	} );
	$skip  = array_keys( ycc_rules(), 'necessary', true );
	$conf  = array(
		'mode'    => (bool) $s['consent_mode'],
		'text'    => array( $s['iframe_placeholder_text'], $s['iframe_accept_text'] ),
		'frames'  => $pairs( $s['block_iframes'] ? $rules + array_diff_key( ycc_frames(), array_flip( $skip ) ) : $rules ),
		'scripts' => $pairs( $s['block_html_scripts'] ? $rules + array_diff_key( ycc_scripts(), array_flip( $skip ) ) : array() ),
		'cookies' => array(
			'analytics'   => array( '_ga', '_gid', '_ga_*', '_gat*', '_dc_gtm_*', 'tk_*', 'mailpoet_*', 'plausible_*', '_hj*', '_clck', '_clsk', '_ym_*', 'ajs_*' ),
			'marketing'   => array( '_gcl_*', '_fbp', '_fbc', 'hubspotutk', '__hs*', 'li_sugr', 'bcookie', 'lidc', 'sbjs_*', '_uetsid', '_uetvid' ),
			'preferences' => array( 'intercom-*', 'crisp-client*' ),
		),
		'log'     => rest_url( 'ycc/v1/choice' ),
	);
	$file  = YCC_DIR . ( file_exists( YCC_DIR . 'assets/guard.min.js' ) && ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? 'assets/guard.min.js' : 'assets/guard.js' );
	// The attributes tell Cloudflare, LiteSpeed Cache, WP Fastest Cache and WP Rocket to leave it where it is.
	wp_print_inline_script_tag( 'window.yccConfig=' . wp_json_encode( $conf, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ';' . file_get_contents( $file ), array(
		'id'               => 'ycc-guard',
		'data-cfasync'     => 'false',
		'data-no-optimize' => '1',
		'data-no-defer'    => '1',
		'data-wpfc-render' => 'false',
	) );
}, PHP_INT_MIN );

add_action( 'wp_enqueue_scripts', function () {
	if ( ycc_off() ) {
		return;
	}
	$s   = ycc_settings();
	$min = file_exists( YCC_DIR . 'assets/consent.min.js' ) && ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '.min' : '';
	wp_enqueue_style( 'ycc', YCC_URL . 'assets/consent.css', array(), YCC_VER );
	wp_enqueue_script( 'ycc', YCC_URL . "assets/consent$min.js", array(), YCC_VER, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	$v = array(
		'banner-bg'       => $s['banner_bg_color'],
		'heading'         => $s['heading_color'],
		'body'            => $s['body_color'],
		'primary'         => $s['primary_color'],
		'primary-hover'   => ycc_darker( $s['primary_color'], 38 ),
		'primary-text'    => $s['primary_text_color'],
		'secondary'       => $s['secondary_color'],
		'secondary-hover' => ycc_darker( $s['secondary_color'], 20 ),
		'secondary-text'  => $s['secondary_text_color'],
	);
	$css = '';
	foreach ( $v as $k => $c ) {
		$css .= sanitize_hex_color( $c ) ? "--kncc-$k:$c;" : '';
	}
	wp_add_inline_style( 'ycc', ":root{{$css}}" );
} );

add_filter( 'wp_script_attributes', function ( $a ) {
	if ( isset( $a['id'] ) && 'ycc-js' === $a['id'] ) {
		$a += array( 'data-cfasync' => 'false', 'data-no-optimize' => '1' );
	}
	return $a;
} );

function ycc_darker( $hex, $by ) {
	$hex = ltrim( (string) sanitize_hex_color( $hex ), '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	return 6 === strlen( $hex ) ? sprintf( '#%02x%02x%02x', max( 0, hexdec( substr( $hex, 0, 2 ) ) - $by ), max( 0, hexdec( substr( $hex, 2, 2 ) ) - $by ), max( 0, hexdec( substr( $hex, 4, 2 ) ) - $by ) ) : '#000000';
}

/* ---------- Banner ---------- */

/** Categories to offer. "Preferences" only when something on the site uses it. */
function ycc_shown() {
	$used = array_merge( wp_list_pluck( ycc_cookies(), 'category' ), array_values( ycc_rules() ) );
	return in_array( 'preferences', $used, true ) ? YCC_CATS : array( 'necessary', 'analytics', 'marketing' );
}

function ycc_policy_url( $s ) {
	$id = (int) $s['policy_page_id'];
	if ( $id && function_exists( 'pll_get_post' ) && pll_get_post( $id ) ) {
		$id = pll_get_post( $id );
	}
	$id = $id ? apply_filters( 'wpml_object_id', $id, 'page', true ) : 0;
	return $id && 'publish' === get_post_status( $id ) ? get_permalink( $id ) : '';
}

add_action( 'wp_footer', function () {
	if ( ycc_off() ) {
		return;
	}
	$s     = ycc_settings();
	$style = in_array( $s['banner_style'], array( 'bar', 'modal', 'corner' ), true ) ? $s['banner_style'] : 'corner';
	$type  = 'plugin' === $s['text_style_mode'] ? 'plugin' : 'theme';
	$url   = ycc_policy_url( $s );
	?>
<div id="kncc-banner" class="kncc-banner kncc-banner--<?php echo esc_attr( "$style kncc-typography--$type" ); ?>" role="<?php echo 'modal' === $style ? 'dialog" aria-modal="true' : 'region'; ?>" data-kncc-modal="<?php echo 'modal' === $style ? 1 : 0; ?>" aria-label="<?php echo esc_attr( $s['banner_label'] ); ?>" style="display:none;">
	<?php echo 'modal' === $style ? '<div class="kncc-overlay"></div>' : ''; ?>
	<div class="kncc-inner">
		<div class="kncc-main">
			<h2 class="kncc-heading"><?php echo esc_html( $s['heading_text'] ); ?></h2>
			<p class="kncc-desc"><?php echo esc_html( $s['description_text'] ); ?>
			<?php if ( $url ) : ?>
				<a href="<?php echo esc_url( $url ); ?>" class="kncc-policy-link" target="_blank"><?php echo esc_html( $s['policy_link_text'] ); ?><span class="kncc-sr-only"> <?php echo esc_html( $s['new_tab'] ); ?></span></a>
			<?php endif; ?>
			</p>
			<div class="kncc-actions">
				<button type="button" class="kncc-btn kncc-btn--primary" data-kncc="accept"><?php echo esc_html( $s['accept_text'] ); ?></button>
				<button type="button" class="kncc-btn kncc-btn--secondary" data-kncc="reject"><?php echo esc_html( $s['reject_text'] ); ?></button>
				<button type="button" class="kncc-btn kncc-btn--link" data-kncc="toggle-details" aria-expanded="false" aria-controls="ycc-details"><?php echo esc_html( $s['customize_text'] ); ?></button>
			</div>
		</div>
		<div class="kncc-details" id="ycc-details" style="display:none;">
			<?php foreach ( ycc_shown() as $c ) : ?>
			<div class="kncc-category">
				<label class="kncc-category__label">
					<input type="checkbox" class="kncc-category__check" data-category="<?php echo esc_attr( $c ); ?>"<?php echo 'necessary' === $c ? ' checked disabled' : ''; ?>>
					<span class="kncc-category__toggle"></span>
					<span class="kncc-category__name"><?php echo esc_html( $s[ "category_name_$c" ] ); ?></span>
				</label>
				<p class="kncc-category__desc"><?php echo esc_html( $s[ "category_desc_$c" ] ); ?></p>
			</div>
			<?php endforeach; ?>
			<div class="kncc-details-actions"><button type="button" class="kncc-btn kncc-btn--primary" data-kncc="save"><?php echo esc_html( $s['save_text'] ); ?></button></div>
		</div>
	</div>
</div>
	<?php if ( $s['show_floating_btn'] ) : ?>
<button type="button" id="kncc-floating-btn" class="kncc-floating-btn" aria-label="<?php echo esc_attr( $s['settings_link_text'] ); ?>" title="<?php echo esc_attr( $s['settings_link_text'] ); ?>" style="display:none;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><circle cx="8" cy="9" r="1.5" fill="currentColor" stroke="none"/><circle cx="15" cy="11" r="1" fill="currentColor" stroke="none"/><circle cx="10" cy="15" r="1.5" fill="currentColor" stroke="none"/><circle cx="15" cy="16" r="1" fill="currentColor" stroke="none"/></svg></button>
		<?php
	endif;
}, 100 );

/* ---------- Shortcodes. The kncc_ names keep pages written for the earlier plugin working. ---------- */

function ycc_link_shortcode( $a ) {
	$a = shortcode_atts( array( 'text' => ycc_settings()['settings_link_text'] ), $a );
	return '<a href="#" role="button" class="kncc-open-settings">' . esc_html( $a['text'] ) . '</a>';
}

function ycc_policy_shortcode() {
	$s     = ycc_settings();
	$names = array();
	foreach ( ycc_shown() as $c ) {
		$names[ $c ] = $s[ "category_name_$c" ];
	}
	$text = array( 'none' => $s['status_no_choice'], 'yes' => $s['status_allowed'], 'no' => $s['status_denied'], 'always' => $s['status_always_active'] );
	$by   = array();
	foreach ( ycc_cookies() as $c ) {
		$by[ isset( $c['category'] ) && in_array( $c['category'], YCC_CATS, true ) ? $c['category'] : 'necessary' ][] = $c;
	}
	$h = '<div class="kncc-policy kncc-typography--theme"><div class="kncc-policy__consent-status"><p class="kncc-policy__consent-status-heading"><strong>' . esc_html( $s['policy_status_heading'] ) . '</strong></p><div id="kncc-policy-consent-status" data-text="' . esc_attr( wp_json_encode( $text ) ) . '" data-names="' . esc_attr( wp_json_encode( $names ) ) . '"></div></div>'
		. '<p class="kncc-policy__edit-consent"><button type="button" class="kncc-btn kncc-btn--primary kncc-edit-consent-btn">' . esc_html( $s['policy_edit_button'] ) . '</button></p>';
	if ( ! $by ) {
		$h .= '<p>' . esc_html( $s['policy_no_cookies'] ) . '</p>';
	}
	$cols = array( 'name' => 'cookie', 'provider' => 'provider', 'description' => 'purpose', 'duration' => 'duration' );
	foreach ( YCC_CATS as $c ) {
		if ( empty( $by[ $c ] ) ) {
			continue;
		}
		$h .= '<div class="kncc-policy__section"><h3>' . esc_html( $s[ "category_name_$c" ] ) . '</h3><p class="kncc-policy__cat-desc">' . esc_html( $s[ "category_desc_$c" ] ) . '</p><table class="kncc-policy__table"><thead><tr>';
		foreach ( $cols as $k ) {
			$h .= '<th scope="col">' . esc_html( $s[ "policy_col_$k" ] ) . '</th>';
		}
		$h .= '</tr></thead><tbody>';
		foreach ( $by[ $c ] as $r ) {
			$h .= '<tr>';
			foreach ( $cols as $f => $k ) {
				$v  = isset( $r[ $f ] ) && is_scalar( $r[ $f ] ) ? esc_html( $r[ $f ] ) : '';
				$h .= '<td data-label="' . esc_attr( $s[ "policy_col_$k" ] ) . '">' . ( 'name' === $f ? "<code>$v</code>" : $v ) . '</td>';
			}
			$h .= '</tr>';
		}
		$h .= '</tbody></table></div>';
	}
	return $h . '</div>';
}

foreach ( array( 'yoctobe', 'kncc' ) as $ycc_p ) {
	add_shortcode( $ycc_p . '_cookie_settings', 'ycc_link_shortcode' );
	add_shortcode( $ycc_p . '_cookie_policy', 'ycc_policy_shortcode' );
}

/* ---------- Other plugins ---------- */

// WooCommerce remembers where a buyer came from. It starts with that off; guard.js turns it on after consent.
add_filter( 'wc_order_attribution_allow_tracking', '__return_false' );
add_filter( 'wp_consent_api_registered_' . plugin_basename( YCC_FILE ), '__return_true' );
add_filter( 'wp_get_consent_type', function ( $t ) {
	return $t ? $t : 'optin';
} );
