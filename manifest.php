<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$manifest = array();

$manifest['name']        = __( 'Languages', 'fw' );
$manifest['slug']        = 'unysonplus-languages';
$manifest['description'] = __( 'Run the site in several languages: a language for every page and post, each translation linked to its original, /fr/-style addresses, hreflang, translated menus, and a Language Switcher element. Pairs with the AI Assistant\'s page translation.', 'fw' );

$manifest['version']    = '1.0.0';
$manifest['display']    = true;
$manifest['standalone'] = true;
$manifest['thumbnail']  = 'thumbnail.svg';

$manifest['github_update'] = 'UnysonPlus/UnysonPlus-Languages-Extension';
$manifest['github_repo']   = 'https://github.com/UnysonPlus/UnysonPlus-Languages-Extension';
$manifest['github_branch'] = 'main';

$manifest['author']     = 'UnysonPlus';
$manifest['author_uri'] = 'https://www.lastimosa.com.ph/unysonplus';

$manifest['license']      = 'GPL-2.0-or-later';
$manifest['text_domain']  = 'fw';
$manifest['requires_php'] = '7.4';
$manifest['requires_wp']  = '5.8';

/**
 * Changelog
 * -----------------------------------------------------------------------------
 * 1.0.0 - First release (roadmap 8h). Site languages (code, name, WordPress locale,
 *         address prefix; the first is the default and has no prefix), a language
 *         and a translation group on every public post type, /{prefix}/ routing
 *         with the language home at /{prefix}/, translated permalinks, <html lang>
 *         and locale per language, hreflang for each translation set, menus that
 *         point at the current language's pages, lists filtered by language, a
 *         Language box on the edit screen (make a translation copy, link an
 *         existing page), the Language Switcher element, and the link-up for the
 *         AI Assistant's translate_page (lang_code).
 */
