<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Language Switcher (roadmap 8h). Each language links to this page's translation, or to that language's home.
 *
 * @var array $atts
 */
if ( ! class_exists( 'FW_Languages' ) || count( FW_Languages::languages() ) < 2 ) {
	if ( current_user_can( 'edit_posts' ) ) {
		echo '<p class="upw-lang-note">' . esc_html__( 'Language Switcher: add a second language in Unyson+ → Extensions → Languages → Settings.', 'fw' ) . '</p>';
	}
	return;
}

$layout = isset( $atts['layout'] ) && 'dropdown' === $atts['layout'] ? 'dropdown' : 'inline';
$label  = isset( $atts['label'] ) ? (string) $atts['label'] : 'name';
$hide   = isset( $atts['hide_current'] ) && 'yes' === $atts['hide_current'];
$skip   = isset( $atts['untranslated'] ) && 'hide' === $atts['untranslated'];
$post   = is_singular() ? get_queried_object_id() : 0;
$set    = $post ? FW_Languages::translations( $post ) : array();
$cur    = FW_Languages::current();
$items  = array();

foreach ( FW_Languages::languages() as $code => $l ) {
	$is_cur = $code === $cur;
	if ( $is_cur && $hide ) {
		continue;
	}
	if ( ! $is_cur && $post && ! isset( $set[ $code ] ) && $skip ) {
		continue;
	}
	$text    = 'code' === $label ? strtoupper( $code ) : ( 'both' === $label ? strtoupper( $code ) . ' · ' . $l['name'] : $l['name'] );
	$items[] = array(
		'code'    => $code,
		'text'    => $text,
		'url'     => $is_cur ? '' : FW_Languages::url_for( $code, $post ? $post : null ),
		'current' => $is_cur,
	);
}

$attr = function_exists( 'sc_build_wrapper_attr' ) ? sc_build_wrapper_attr( $atts ) : array();
$cls  = trim( ( isset( $attr['class'] ) ? $attr['class'] : '' ) . ' upw-lang upw-lang--' . $layout );
unset( $attr['class'] );
?>
<nav class="<?php echo esc_attr( $cls ); ?>" aria-label="<?php esc_attr_e( 'Language', 'fw' ); ?>" <?php echo function_exists( 'fw_attr_to_html' ) ? fw_attr_to_html( $attr ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
<?php if ( 'dropdown' === $layout ) :
	$current = null;
	foreach ( $items as $it ) {
		if ( $it['current'] ) {
			$current = $it;
		}
	}
	?>
	<details class="upw-lang__menu">
		<summary class="upw-lang__current" lang="<?php echo esc_attr( $cur ); ?>"><?php echo esc_html( $current ? $current['text'] : strtoupper( $cur ) ); ?></summary>
		<ul class="upw-lang__list">
			<?php foreach ( $items as $it ) : if ( $it['current'] ) { continue; } ?>
				<li><a href="<?php echo esc_url( $it['url'] ); ?>" hreflang="<?php echo esc_attr( $it['code'] ); ?>" lang="<?php echo esc_attr( $it['code'] ); ?>"><?php echo esc_html( $it['text'] ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</details>
<?php else : ?>
	<ul class="upw-lang__list">
		<?php foreach ( $items as $it ) : ?>
			<li><?php if ( $it['current'] ) : ?><span class="upw-lang__item is-current" aria-current="true" lang="<?php echo esc_attr( $it['code'] ); ?>"><?php echo esc_html( $it['text'] ); ?></span><?php else : ?><a class="upw-lang__item" href="<?php echo esc_url( $it['url'] ); ?>" hreflang="<?php echo esc_attr( $it['code'] ); ?>" lang="<?php echo esc_attr( $it['code'] ); ?>"><?php echo esc_html( $it['text'] ); ?></a><?php endif; ?></li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>
</nav>
