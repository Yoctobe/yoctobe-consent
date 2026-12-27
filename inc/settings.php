<?php
/**
 * Settings and texts. Texts can differ per language; a text left empty uses the built-in English or French one.
 */
defined( 'ABSPATH' ) || exit;

const YCC_CATS = array( 'necessary', 'analytics', 'marketing', 'preferences' );

function ycc_defaults() {
	return array(
		'banner_style'          => 'corner',
		'text_style_mode'       => 'theme',
		'banner_bg_color'       => '#ffffff',
		'heading_color'         => '#1f2937',
		'body_color'            => '#4b5563',
		'primary_color'         => '#475569',
		'primary_text_color'    => '#ffffff',
		'secondary_color'       => '#e8edf2',
		'secondary_text_color'  => '#475569',
		'show_floating_btn'     => 1,
		'policy_page_id'        => 0,
		'consent_mode'          => 1,
		'consent_mode_advanced' => 0,
		'block_iframes'         => 1,
		'block_html_scripts'    => 1,
		'rules'                 => '',
	);
}

/** Built-in texts. */
function ycc_builtin( $lang ) {
	static $t = null;
	if ( null === $t ) {
		$t = array(
			'en' => array(
				'heading_text'            => 'We use cookies',
				'description_text'        => 'We use cookies to improve your experience and analyze site traffic. Choose which cookies you allow.',
				'accept_text'             => 'Accept all',
				'reject_text'             => 'Reject all',
				'customize_text'          => 'Customize',
				'save_text'               => 'Save preferences',
				'policy_link_text'        => 'Cookie Policy',
				'settings_link_text'      => 'Cookie settings',
				'banner_label'            => 'Cookie consent',
				'iframe_placeholder_text' => 'This content comes from another site (such as YouTube) and uses cookies.',
				'iframe_accept_text'      => 'Accept and view',
				'category_name_necessary'   => 'Necessary',
				'category_desc_necessary'   => 'Required for the website to function. Cannot be disabled.',
				'category_name_analytics'   => 'Analytics',
				'category_desc_analytics'   => 'Help us understand how visitors interact with the website.',
				'category_name_marketing'   => 'Marketing and videos',
				'category_desc_marketing'   => 'Embedded videos from other sites, and measuring our campaigns.',
				'category_name_preferences' => 'Preferences',
				'category_desc_preferences' => 'Remember your settings and preferences for a better experience.',
				'policy_status_heading'   => 'Your current choice',
				'status_no_choice'        => 'You have not made a choice yet.',
				'status_allowed'          => 'Allowed',
				'status_denied'           => 'Denied',
				'status_always_active'    => 'Always active',
				'policy_edit_button'      => 'Change my choice',
				'policy_no_cookies'       => 'No cookies have been listed yet.',
				'policy_col_cookie'       => 'Cookie',
				'policy_col_provider'     => 'Provider',
				'policy_col_purpose'      => 'Purpose',
				'policy_col_duration'     => 'Duration',
				'new_tab'                 => '(opens in a new tab)',
			),
			'fr' => array(
				'heading_text'            => 'Nous utilisons des cookies',
				'description_text'        => 'Nous utilisons des cookies pour améliorer votre expérience et analyser le trafic du site. Choisissez les cookies que vous autorisez.',
				'accept_text'             => 'Tout accepter',
				'reject_text'             => 'Tout refuser',
				'customize_text'          => 'Personnaliser',
				'save_text'               => 'Enregistrer mes choix',
				'policy_link_text'        => 'Politique de cookies',
				'settings_link_text'      => 'Paramètres des cookies',
				'banner_label'            => 'Consentement aux cookies',
				'iframe_placeholder_text' => 'Ce contenu provient d’un autre site (YouTube, par exemple) et utilise des cookies.',
				'iframe_accept_text'      => 'Accepter et afficher',
				'category_name_necessary'   => 'Nécessaires',
				'category_desc_necessary'   => 'Nécessaires au fonctionnement du site. Ne peuvent pas être désactivés.',
				'category_name_analytics'   => 'Statistiques',
				'category_desc_analytics'   => 'Nous aident à comprendre comment les visiteurs interagissent avec le site.',
				'category_name_marketing'   => 'Marketing et vidéos',
				'category_desc_marketing'   => 'Vidéos intégrées d’autres sites et mesure de nos campagnes.',
				'category_name_preferences' => 'Préférences',
				'category_desc_preferences' => 'Mémorisent vos paramètres et préférences pour une meilleure expérience.',
				'policy_status_heading'   => 'Votre choix actuel',
				'status_no_choice'        => 'Vous n’avez pas encore fait de choix.',
				'status_allowed'          => 'Autorisé',
				'status_denied'           => 'Refusé',
				'status_always_active'    => 'Toujours actif',
				'policy_edit_button'      => 'Modifier mon choix',
				'policy_no_cookies'       => 'Aucun cookie n’a encore été répertorié.',
				'policy_col_cookie'       => 'Cookie',
				'policy_col_provider'     => 'Fournisseur',
				'policy_col_purpose'      => 'Finalité',
				'policy_col_duration'     => 'Durée',
				'new_tab'                 => '(s’ouvre dans un nouvel onglet)',
			),
		);
	}
	return 0 === strpos( (string) $lang, 'fr' ) ? $t['fr'] : $t['en'];
}

/** Languages of the site: slug => name. The first one is the default. Empty when the site has one language. */
function ycc_langs() {
	if ( function_exists( 'pll_languages_list' ) && function_exists( 'pll_default_language' ) ) {
		$slugs = (array) pll_languages_list( array( 'fields' => 'slug' ) );
		$names = (array) pll_languages_list( array( 'fields' => 'name' ) );
		$all   = count( $slugs ) === count( $names ) && $slugs ? array_combine( $slugs, $names ) : array();
		$def   = pll_default_language();
		return isset( $all[ $def ] ) ? array( $def => $all[ $def ] ) + $all : $all;
	}
	$wpml = apply_filters( 'wpml_active_languages', null, 'skip_missing=0' );
	if ( is_array( $wpml ) && $wpml ) {
		$all = wp_list_pluck( $wpml, 'native_name' );
		$def = apply_filters( 'wpml_default_language', '' );
		return isset( $all[ $def ] ) ? array( $def => $all[ $def ] ) + $all : $all;
	}
	return array();
}

/** Language of the page being shown. */
function ycc_lang() {
	if ( function_exists( 'pll_current_language' ) && pll_current_language() ) {
		return pll_current_language();
	}
	$wpml = apply_filters( 'wpml_current_language', null );
	return $wpml ? $wpml : substr( get_locale(), 0, 2 );
}

function ycc_default_lang() {
	$l = ycc_langs();
	return $l ? (string) key( $l ) : substr( get_locale(), 0, 2 );
}

/** Everything for one language: shared settings, that language's own values, built-in texts for what is left empty. */
function ycc_settings( $lang = null ) {
	$lang = null === $lang ? ycc_lang() : $lang;
	$base = array_filter( (array) get_option( 'ycc_settings', array() ), 'ycc_filled' );
	$text = ycc_builtin( $lang );
	if ( $lang !== ycc_default_lang() ) {
		$own = array_filter( (array) get_option( 'ycc_texts_' . $lang, array() ), 'ycc_filled' );
		// A text written for the default language must not show up in another one.
		$base = array_merge( array_diff_key( $base, $text ), $own );
	}
	return array_merge( ycc_defaults(), $text, $base );
}

function ycc_filled( $v ) {
	return null !== $v && '' !== $v;
}

function ycc_cookies( $lang = null ) {
	$lang = null === $lang ? ycc_lang() : $lang;
	$list = (array) get_option( 'ycc_cookies', array() );
	$own  = $lang !== ycc_default_lang() ? (array) get_option( 'ycc_cookie_descriptions_' . $lang, array() ) : array();
	foreach ( $list as $k => $c ) {
		if ( ! is_array( $c ) || empty( $c['name'] ) ) {
			unset( $list[ $k ] );
			continue;
		}
		if ( ! empty( $own[ $c['name'] ] ) && is_string( $own[ $c['name'] ] ) ) {
			$list[ $k ]['description'] = $own[ $c['name'] ];
		}
	}
	return array_values( $list );
}

function ycc_activate() {
	ycc_import();
	ycc_log_table();
}

/** Take over the settings, texts and cookie list of Kansleri Cookie Consent, once. Nothing of it is changed. */
function ycc_import() {
	if ( false !== get_option( 'ycc_settings' ) ) {
		return;
	}
	global $wpdb;
	$from = get_option( 'kncc_settings' );
	if ( ! is_array( $from ) ) {
		$from = array();
	}
	add_option( 'ycc_settings', $from, '', true );
	foreach ( array( 'kncc_cookies' => 'ycc_cookies' ) as $a => $b ) {
		$v = get_option( $a );
		if ( is_array( $v ) ) {
			add_option( $b, $v, '', false );
		}
	}
	foreach ( array( 'kncc_texts_' => 'ycc_texts_', 'kncc_cookie_descriptions_' => 'ycc_cookie_descriptions_' ) as $a => $b ) {
		$names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( $a ) . '%' ) );
		foreach ( $names as $n ) {
			$v = get_option( $n );
			if ( is_array( $v ) ) {
				add_option( $b . sanitize_key( substr( $n, strlen( $a ) ) ), $v, '', true );
			}
		}
	}
	$blocked = get_option( 'kncc_blocked_scripts' );
	if ( is_array( $blocked ) && $blocked ) {
		$h = array();
		foreach ( $blocked as $k => $v ) {
			$h[ sanitize_key( $k ) ] = is_array( $v ) && isset( $v['category'] ) ? $v['category'] : 'analytics';
		}
		add_option( 'ycc_handles', $h, '', true );
	}
}
