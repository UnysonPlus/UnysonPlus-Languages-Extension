<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Languages (roadmap 8h): a built-in way to run a site in several languages. The logic lives in
 * includes/class-fw-languages.php; the public helpers (fw_languages(), fw_language_current(), …) in helpers.php.
 */
class FW_Extension_Languages extends FW_Extension {

	public function _init() {
		require_once dirname( __FILE__ ) . '/includes/class-fw-languages.php';
		FW_Languages::init();
	}
}
