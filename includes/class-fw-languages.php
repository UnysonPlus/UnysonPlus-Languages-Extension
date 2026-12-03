<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Languages (roadmap 8h).
 *
 * Model: the site languages come from the extension settings (the first is the default). Every post of a public type
 * may carry `_upw_lang` (a language code; none = the default language) and `_upw_tr` (its translation group: the ID of
 * the original, shared by every translation of it).
 *
 * Addresses: a page in another language lives under /{prefix}/ (its permalink gets the prefix). A request for
 * /{prefix}/… is read as that language and the prefix removed before WordPress parses it; /{prefix}/ alone opens that
 * language's translation of the front page. A post asked for under the wrong language is redirected to its address.
 *
 * Then: <html lang> and the WordPress locale per language, hreflang links for a translation set, menus that point at
 * the current language's translations, lists (blog, archives, search) limited to the current language, the Language
 * box on the edit screen, and the Language Switcher element (shortcodes/language-switcher).
 */
class FW_Languages {

	const META_LANG  = '_upw_lang';
	const META_GROUP = '_upw_tr';

	/** @var string the language of this request ('' = not decided yet) */
	private static $current = '';

	/** @var bool the request came in under a language prefix */
	private static $prefixed = false;

	public static function init() {
		if ( count( self::languages() ) < 1 ) {
			return;
		}
		if ( ! is_admin() && ! wp_doing_ajax() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) && PHP_SAPI !== 'cli' ) {
			self::route();
		}
		add_filter( 'request', array( __CLASS__, '_request' ) );
		add_filter( 'redirect_canonical', array( __CLASS__, '_redirect_canonical' ), 10, 2 );
		add_action( 'template_redirect', array( __CLASS__, '_wrong_language' ), 1 );
		foreach ( array( 'page_link', 'post_link', 'post_type_link' ) as $f ) {
			add_filter( $f, array( __CLASS__, '_permalink' ), 20, 2 );
		}
		add_filter( 'locale', array( __CLASS__, '_locale' ) );
		add_filter( 'language_attributes', array( __CLASS__, '_html_lang' ), 30 );
		add_action( 'wp_head', array( __CLASS__, '_hreflang' ), 2 );
		add_filter( 'wp_nav_menu_objects', array( __CLASS__, '_menu' ), 20 );
		add_action( 'pre_get_posts', array( __CLASS__, '_lists' ) );
		if ( is_admin() ) {
			add_action( 'add_meta_boxes', array( __CLASS__, '_meta_box' ) );
			add_action( 'save_post', array( __CLASS__, '_save' ), 10, 2 );
			add_action( 'admin_post_fw_lang_copy', array( __CLASS__, '_copy' ) );
			foreach ( self::post_types() as $pt ) {
				add_filter( "manage_{$pt}_posts_columns", array( __CLASS__, '_column' ) );
				add_action( "manage_{$pt}_posts_custom_column", array( __CLASS__, '_column_value' ), 10, 2 );
			}
		}
	}

	/* ---- the languages ------------------------------------------------------ */

	/**
	 * The site languages in order: code => [ name, code, locale, prefix, default ].
	 *
	 * @return array
	 */
	public static function languages() {
		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}
		$rows  = self::setting( 'languages', array( array( 'name' => 'English', 'code' => 'en', 'locale' => 'en_US', 'prefix' => '' ) ) );
		$cache = array();
		$first = true;
		foreach ( (array) $rows as $r ) {
			$code = self::clean_code( isset( $r['code'] ) ? $r['code'] : '' );
			if ( '' === $code || isset( $cache[ $code ] ) ) {
				continue;
			}
			$prefix = sanitize_title( isset( $r['prefix'] ) && '' !== trim( (string) $r['prefix'] ) ? $r['prefix'] : $code );
			$cache[ $code ] = array(
				'name'    => '' !== trim( (string) ( $r['name'] ?? '' ) ) ? sanitize_text_field( $r['name'] ) : $code,
				'code'    => $code,
				'locale'  => preg_replace( '/[^A-Za-z_]/', '', (string) ( $r['locale'] ?? '' ) ),
				'prefix'  => $first ? '' : $prefix,
				'default' => $first,
			);
			$first = false;
		}
		return $cache;
	}

	/**
	 * One saved setting, read RAW from the option (not fw_get_db_ext_settings_option, which loads the settings schema
	 * and so starts the option types early, before the page builder has registered its own: pages then fail to render).
	 */
	public static function setting( $key, $default = null ) {
		$all = get_option( 'fw_ext_settings_options:languages', array() );
		return ( is_array( $all ) && isset( $all[ $key ] ) && '' !== $all[ $key ] ) ? $all[ $key ] : $default;
	}

	/** A language code as hreflang writes it (en, pt-BR), or ''. */
	public static function clean_code( $code ) {
		$code = str_replace( '_', '-', trim( (string) $code ) );
		if ( ! preg_match( '/^([a-zA-Z]{2,3})(?:-([a-zA-Z]{2}|\d{3}))?$/', $code, $m ) ) {
			return '';
		}
		return strtolower( $m[1] ) . ( isset( $m[2] ) && '' !== $m[2] ? '-' . strtoupper( $m[2] ) : '' );
	}

	/** Match a code loosely (fr, FR, fr_fr, pt-br) to a site language code, or ''. */
	public static function find( $code ) {
		$c = strtolower( str_replace( '_', '-', trim( (string) $code ) ) );
		foreach ( self::languages() as $k => $l ) {
			if ( strtolower( $k ) === $c || strtolower( $l['prefix'] ) === $c ) {
				return $k;
			}
		}
		return '';
	}

	public static function default_code() {
		$l = self::languages();
		return $l ? (string) key( $l ) : '';
	}

	public static function current() {
		return '' !== self::$current ? self::$current : self::default_code();
	}

	public static function post_types() {
		$types = get_post_types( array( 'public' => true ), 'names' );
		unset( $types['attachment'] );
		return array_values( apply_filters( 'fw_languages_post_types', $types ) );
	}

	/* ---- a post's language and translations --------------------------------- */

	public static function of( $post_id ) {
		$c = self::find( get_post_meta( (int) $post_id, self::META_LANG, true ) );
		return '' !== $c ? $c : self::default_code();
	}

	public static function group( $post_id ) {
		$g = (int) get_post_meta( (int) $post_id, self::META_GROUP, true );
		return $g ? $g : (int) $post_id;
	}

	/**
	 * The translation set of a post: code => post_id (the post itself included). Published and private posts only,
	 * unless $all.
	 */
	public static function translations( $post_id, $all = false ) {
		$post_id = (int) $post_id;
		if ( ! $post_id ) {
			return array();
		}
		$g   = self::group( $post_id );
		$ids = get_posts( array(
			'post_type'        => 'any',
			'post_status'      => $all ? array( 'publish', 'private', 'draft', 'pending', 'future' ) : array( 'publish', 'private' ),
			'posts_per_page'   => 50,
			'fields'           => 'ids',
			'suppress_filters' => true,
			'meta_query'       => array( array( 'key' => self::META_GROUP, 'value' => $g ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		) );
		$ids[] = $g;
		$ids[] = $post_id;
		$out   = array();
		foreach ( array_unique( array_map( 'intval', $ids ) ) as $id ) {
			$p = get_post( $id );
			if ( ! $p || ( ! $all && ! in_array( $p->post_status, array( 'publish', 'private' ), true ) ) ) {
				continue;
			}
			if ( $id !== $g && self::group( $id ) !== $g ) {
				continue;
			}
			$code = self::of( $id );
			if ( ! isset( $out[ $code ] ) || $id === $post_id ) {
				$out[ $code ] = $id;
			}
		}
		return $out;
	}

	/** Link $new_id into $src_id's set as language $code. */
	public static function link( $src_id, $new_id, $code ) {
		$code = self::find( $code );
		if ( '' === $code ) {
			return false;
		}
		$g = self::group( (int) $src_id );
		update_post_meta( (int) $src_id, self::META_GROUP, $g );
		if ( ! get_post_meta( (int) $src_id, self::META_LANG, true ) ) {
			update_post_meta( (int) $src_id, self::META_LANG, self::of( (int) $src_id ) );
		}
		update_post_meta( (int) $new_id, self::META_GROUP, $g );
		update_post_meta( (int) $new_id, self::META_LANG, $code );
		return true;
	}

	/** The home address of a language. */
	public static function home( $code ) {
		$l = self::languages();
		if ( ! isset( $l[ $code ] ) || $l[ $code ]['default'] ) {
			return home_url( '/' );
		}
		return home_url( '/' . $l[ $code ]['prefix'] . '/' );
	}

	/** Where a language's version of the current view is: its translation, else its home. */
	public static function url_for( $code, $post_id = null ) {
		$post_id = null === $post_id ? ( is_singular() ? get_queried_object_id() : 0 ) : (int) $post_id;
		if ( $post_id ) {
			$set = self::translations( $post_id );
			if ( isset( $set[ $code ] ) ) {
				return get_permalink( $set[ $code ] );
			}
		}
		return self::home( $code );
	}

	/* ---- routing ---------------------------------------------------------------- */

	private static function home_path() {
		$p = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		return '' === $p ? '/' : trailingslashit( $p );
	}

	/** Read /{prefix}/… as that language and remove the prefix before WordPress parses the address. */
	private static function route() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		$base = self::home_path();
		if ( 0 !== strpos( $path, $base ) ) {
			return;
		}
		$rest = substr( $path, strlen( $base ) );
		foreach ( self::languages() as $code => $l ) {
			if ( $l['default'] || '' === $l['prefix'] ) {
				continue;
			}
			if ( $rest === $l['prefix'] || 0 === strpos( $rest, $l['prefix'] . '/' ) ) {
				self::$current  = $code;
				self::$prefixed = true;
				$q              = (string) wp_parse_url( $uri, PHP_URL_QUERY );
				$_SERVER['REQUEST_URI'] = $base . ltrim( substr( $rest, strlen( $l['prefix'] ) ), '/' ) . ( '' !== $q ? '?' . $q : '' );
				return;
			}
		}
		self::$current = self::default_code();
	}

	/** /{prefix}/ alone: that language's front page (its translation of the static front page). */
	public static function _request( $vars ) {
		if ( ! self::$prefixed || ! empty( $vars ) ) {
			return $vars;
		}
		$front = (int) get_option( 'page_on_front' );
		if ( 'page' === get_option( 'show_on_front' ) && $front ) {
			$set = self::translations( $front );
			if ( isset( $set[ self::$current ] ) ) {
				return array( 'page_id' => $set[ self::$current ] );
			}
		}
		return $vars;
	}

	/** WordPress compares the prefix-less address with the prefixed permalink: let our routing decide instead. */
	public static function _redirect_canonical( $redirect, $requested ) {
		return self::$prefixed ? false : $redirect;
	}

	/** A post asked for under another language's address goes to its own address. */
	public static function _wrong_language() {
		if ( ! is_singular() || is_preview() || isset( $_GET['fw-live-editor'] ) || isset( $_GET['fw-live-editor-frame'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$id = get_queried_object_id();
		if ( ! $id || ! in_array( get_post_type( $id ), self::post_types(), true ) ) {
			return;
		}
		if ( self::of( $id ) !== self::current() ) {
			$to = get_permalink( $id );
			if ( $to ) {
				wp_safe_redirect( $to, 301 );
				exit;
			}
		}
	}

	/** The prefix in a translation's permalink; a language's front page is /{prefix}/. */
	public static function _permalink( $url, $post ) {
		$post = get_post( $post );
		if ( ! $post || ! in_array( $post->post_type, self::post_types(), true ) ) {
			return $url;
		}
		$code = self::of( $post->ID );
		$l    = self::languages();
		if ( ! isset( $l[ $code ] ) || $l[ $code ]['default'] ) {
			return $url;
		}
		$front = (int) get_option( 'page_on_front' );
		if ( $front && 'page' === $post->post_type && $post->ID !== $front && self::group( $post->ID ) === self::group( $front ) ) {
			return self::home( $code );
		}
		$home = home_url( '/' );
		if ( 0 === strpos( $url, $home ) ) {
			return $home . $l[ $code ]['prefix'] . '/' . substr( $url, strlen( $home ) );
		}
		return $url;
	}

	/* ---- the page's language ------------------------------------------------------ */

	public static function _locale( $locale ) {
		if ( is_admin() || '' === self::$current ) {
			return $locale;
		}
		$l = self::languages();
		return ( isset( $l[ self::$current ]['locale'] ) && '' !== $l[ self::$current ]['locale'] ) ? $l[ self::$current ]['locale'] : $locale;
	}

	public static function _html_lang( $out ) {
		if ( is_admin() ) {
			return $out;
		}
		$code = self::current();
		return preg_match( '/\blang="[^"]*"/', $out ) ? preg_replace( '/\blang="[^"]*"/', 'lang="' . esc_attr( $code ) . '"', $out ) : $out . ' lang="' . esc_attr( $code ) . '"';
	}

	/** hreflang for every published translation of this page, plus x-default (the default language's). */
	public static function _hreflang() {
		if ( ! is_singular() || count( self::languages() ) < 2 ) {
			return;
		}
		$set = self::translations( get_queried_object_id() );
		if ( count( $set ) < 2 ) {
			return;
		}
		foreach ( self::languages() as $code => $l ) {
			if ( isset( $set[ $code ] ) ) {
				printf( '<link rel="alternate" hreflang="%s" href="%s" />' . "\n", esc_attr( $code ), esc_url( get_permalink( $set[ $code ] ) ) );
			}
		}
		$def = self::default_code();
		if ( isset( $set[ $def ] ) ) {
			printf( '<link rel="alternate" hreflang="x-default" href="%s" />' . "\n", esc_url( get_permalink( $set[ $def ] ) ) );
		}
	}

	/* ---- menus and lists ------------------------------------------------------------- */

	public static function _menu( $items ) {
		if ( is_admin() || self::current() === self::default_code() || 'no' === self::setting( 'translate_menus', 'yes' ) ) {
			return $items;
		}
		$code = self::current();
		$home = untrailingslashit( home_url( '/' ) );
		foreach ( $items as $it ) {
			if ( 'post_type' === $it->type && $it->object_id ) {
				$set = self::translations( (int) $it->object_id );
				if ( isset( $set[ $code ] ) ) {
					$orig_title = get_the_title( (int) $it->object_id );
					$it->url    = get_permalink( $set[ $code ] );
					if ( $it->title === $orig_title || '' === $it->title ) {
						$it->title = get_the_title( $set[ $code ] );
					}
				}
			} elseif ( 'custom' === $it->type && untrailingslashit( (string) $it->url ) === $home ) {
				$it->url = self::home( $code );
			}
		}
		return $items;
	}

	public static function _lists( $q ) {
		if ( is_admin() || ! $q->is_main_query() || $q->is_singular() || 'no' === self::setting( 'filter_lists', 'yes' ) ) {
			return;
		}
		if ( ! ( $q->is_home() || $q->is_archive() || $q->is_search() ) ) {
			return;
		}
		$code = self::current();
		if ( $code === self::default_code() ) {
			$mq = array( 'relation' => 'OR', array( 'key' => self::META_LANG, 'compare' => 'NOT EXISTS' ), array( 'key' => self::META_LANG, 'value' => array( '', $code ), 'compare' => 'IN' ) );
		} else {
			$mq = array( array( 'key' => self::META_LANG, 'value' => $code ) );
		}
		$existing = (array) $q->get( 'meta_query' );
		$q->set( 'meta_query', $existing ? array( 'relation' => 'AND', $existing, $mq ) : $mq );
	}

	/* ---- the edit screen ---------------------------------------------------------------- */

	public static function _meta_box() {
		foreach ( self::post_types() as $pt ) {
			add_meta_box( 'fw-languages', __( 'Language', 'fw' ), array( __CLASS__, '_meta_box_html' ), $pt, 'side', 'default' );
		}
	}

	public static function _meta_box_html( $post ) {
		$langs = self::languages();
		$mine  = self::of( $post->ID );
		$set   = self::translations( $post->ID, true );
		wp_nonce_field( 'fw_languages_save', 'fw_languages_nonce' );
		echo '<p><label for="fw-lang-of"><strong>' . esc_html__( 'This is in', 'fw' ) . '</strong></label><br><select id="fw-lang-of" name="fw_lang_of" style="width:100%">';
		foreach ( $langs as $code => $l ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $code ), selected( $mine, $code, false ), esc_html( $l['name'] . ' (' . $code . ')' ) );
		}
		echo '</select></p><p><strong>' . esc_html__( 'Translations', 'fw' ) . '</strong></p><ul style="margin:0">';
		foreach ( $langs as $code => $l ) {
			if ( $code === $mine ) {
				continue;
			}
			echo '<li style="margin-bottom:10px"><span style="display:block;font-weight:600">' . esc_html( $l['name'] ) . '</span>';
			if ( isset( $set[ $code ] ) && $set[ $code ] !== $post->ID ) {
				$t = $set[ $code ];
				printf(
					'<a href="%s">%s</a> <span class="description">(%s)</span> · <a href="%s" target="_blank" rel="noopener">%s</a>',
					esc_url( get_edit_post_link( $t ) ),
					esc_html( get_the_title( $t ) ),
					esc_html( get_post_status( $t ) ),
					esc_url( add_query_arg( 'fw-live-editor', '1', 'publish' === get_post_status( $t ) ? get_permalink( $t ) : get_preview_post_link( $t ) ) ),
					esc_html__( 'Live Editor', 'fw' )
				);
			} elseif ( 'auto-draft' !== $post->post_status ) {
				printf(
					'<a class="button button-small" href="%s">%s</a>',
					esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=fw_lang_copy&post=' . $post->ID . '&lang=' . rawurlencode( $code ) ), 'fw_lang_copy_' . $post->ID ) ),
					esc_html__( 'Make a copy to translate', 'fw' )
				);
				$others = get_posts( array( 'post_type' => $post->post_type, 'post_status' => array( 'publish', 'draft', 'private' ), 'posts_per_page' => 100, 'post__not_in' => array( $post->ID ), 'orderby' => 'title', 'order' => 'ASC', 'suppress_filters' => true ) );
				if ( $others ) {
					echo '<br><select name="fw_lang_link[' . esc_attr( $code ) . ']" style="width:100%;margin-top:4px"><option value="">' . esc_html__( '…or link an existing one', 'fw' ) . '</option>';
					foreach ( $others as $o ) {
						printf( '<option value="%d">%s</option>', (int) $o->ID, esc_html( get_the_title( $o ) . ' (' . self::of( $o->ID ) . ')' ) );
					}
					echo '</select>';
				}
			}
			echo '</li>';
		}
		echo '</ul><p class="description">' . esc_html__( 'Translate a copy by hand, or ask the AI Assistant to "translate this page into French": its copy is linked here by itself.', 'fw' ) . '</p>';
	}

	public static function _save( $post_id, $post ) {
		if ( ! isset( $_POST['fw_languages_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fw_languages_nonce'] ) ), 'fw_languages_save' ) ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$code = self::find( isset( $_POST['fw_lang_of'] ) ? sanitize_text_field( wp_unslash( $_POST['fw_lang_of'] ) ) : '' );
		if ( '' !== $code ) {
			update_post_meta( $post_id, self::META_LANG, $code );
		}
		foreach ( (array) ( isset( $_POST['fw_lang_link'] ) ? wp_unslash( $_POST['fw_lang_link'] ) : array() ) as $lc => $other ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$other = (int) $other;
			if ( $other && $other !== $post_id && current_user_can( 'edit_post', $other ) ) {
				self::link( $post_id, $other, sanitize_text_field( $lc ) );
			}
		}
	}

	/** Make a draft copy (content, builder content, SEO and other meta) as a translation to fill in. */
	public static function _copy() {
		$src  = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$code = self::find( isset( $_GET['lang'] ) ? sanitize_text_field( wp_unslash( $_GET['lang'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		check_admin_referer( 'fw_lang_copy_' . $src );
		$p = get_post( $src );
		if ( ! $p || '' === $code || ! current_user_can( 'edit_post', $src ) ) {
			wp_die( esc_html__( 'You cannot copy this.', 'fw' ) );
		}
		$new = self::copy( $src, $code );
		if ( is_wp_error( $new ) ) {
			wp_die( esc_html( $new->get_error_message() ) );
		}
		wp_safe_redirect( get_edit_post_link( $new, 'raw' ) );
		exit;
	}

	/** A draft copy of a post as language $code, linked into its set. Returns the new ID or a WP_Error. */
	public static function copy( $src, $code ) {
		$p    = get_post( (int) $src );
		$lang = self::languages();
		$code = self::find( $code );
		if ( ! $p || '' === $code ) {
			return new WP_Error( 'fw_lang', __( 'Unknown post or language.', 'fw' ) );
		}
		$new = wp_insert_post( wp_slash( array(
			'post_type'    => $p->post_type,
			'post_status'  => 'draft',
			'post_title'   => $p->post_title . ' (' . $lang[ $code ]['name'] . ')',
			'post_name'    => $p->post_name,
			'post_content' => $p->post_content,
			'post_excerpt' => $p->post_excerpt,
			'post_parent'  => $p->post_parent,
			'menu_order'   => $p->menu_order,
			'post_author'  => get_current_user_id(),
		) ), true );
		if ( is_wp_error( $new ) ) {
			return $new;
		}
		$skip = array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date', '_upw_import_hash', self::META_LANG, self::META_GROUP );
		foreach ( get_post_meta( $p->ID ) as $k => $vals ) {
			if ( in_array( $k, $skip, true ) ) {
				continue;
			}
			foreach ( $vals as $v ) {
				add_post_meta( $new, $k, wp_slash( maybe_unserialize( $v ) ) );
			}
		}
		foreach ( get_object_taxonomies( $p->post_type ) as $tax ) {
			$terms = wp_get_object_terms( $p->ID, $tax, array( 'fields' => 'ids' ) );
			if ( ! is_wp_error( $terms ) && $terms ) {
				wp_set_object_terms( $new, $terms, $tax );
			}
		}
		self::link( $p->ID, $new, $code );
		return (int) $new;
	}

	public static function _column( $cols ) {
		$cols['fw_lang'] = __( 'Language', 'fw' );
		return $cols;
	}

	public static function _column_value( $col, $post_id ) {
		if ( 'fw_lang' !== $col ) {
			return;
		}
		$set = self::translations( $post_id, true );
		$out = array();
		foreach ( $set as $code => $id ) {
			$out[] = $id === (int) $post_id ? '<strong>' . esc_html( $code ) . '</strong>' : '<a href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( $code ) . '</a>';
		}
		echo $out ? implode( ' · ', $out ) : esc_html( self::of( $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/* ---- helpers for themes and other extensions ------------------------------------------- */

if ( ! function_exists( 'fw_languages' ) ) {
	/** The site languages: code => [ name, code, locale, prefix, default ]. */
	function fw_languages() { return FW_Languages::languages(); }
}
if ( ! function_exists( 'fw_language_current' ) ) {
	/** The language of this request. */
	function fw_language_current() { return FW_Languages::current(); }
}
if ( ! function_exists( 'fw_language_of' ) ) {
	/** A post's language code. */
	function fw_language_of( $post_id ) { return FW_Languages::of( $post_id ); }
}
if ( ! function_exists( 'fw_language_translations' ) ) {
	/** A post's translation set: code => post ID. */
	function fw_language_translations( $post_id ) { return FW_Languages::translations( $post_id ); }
}
if ( ! function_exists( 'fw_language_url' ) ) {
	/** Where language $code's version of the current page (or $post_id) is. */
	function fw_language_url( $code, $post_id = null ) { return FW_Languages::url_for( $code, $post_id ); }
}
if ( ! function_exists( 'fw_languages_link' ) ) {
	/** Link $new_id as the $code translation of $src_id (used by the AI Assistant's translate_page). */
	function fw_languages_link( $src_id, $new_id, $code ) { return FW_Languages::link( $src_id, $new_id, $code ); }
}
