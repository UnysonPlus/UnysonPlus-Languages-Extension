<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$ext = fw_ext( 'languages' );

if ( $ext ) {
	wp_enqueue_style(
		'fw-shortcode-language-switcher',
		$ext->get_declared_URI( '/shortcodes/language-switcher/static/css/styles.css' ),
		array(),
		$ext->manifest->get_version()
	);
}
