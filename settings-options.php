<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Languages → settings. The first language is the site's default: its pages keep their addresses; the others live
 * under /{prefix}/.
 */
$options = array(
	'languages_box' => array(
		'title'   => __( 'Languages', 'fw' ),
		'type'    => 'box',
		'options' => array(
			'languages' => array(
				'label'           => __( 'Site languages', 'fw' ),
				'type'            => 'addable-box',
				'value'           => array(
					array( 'name' => 'English', 'code' => 'en', 'locale' => 'en_US', 'prefix' => '' ),
				),
				'desc'            => __( 'The FIRST language is the default: its pages keep their usual addresses. Every other language gets its own prefix, so its pages live under /prefix/ (for example /fr/). Drag to reorder; the switcher lists them in this order.', 'fw' ),
				'sortable'        => true,
				'add-button-text' => __( 'Add a language', 'fw' ),
				'box-options'     => array(
					'name'   => array( 'label' => __( 'Name', 'fw' ), 'type' => 'text', 'value' => '', 'desc' => __( 'As visitors see it in the switcher, usually in its own language: Français, Deutsch, Español.', 'fw' ) ),
					'code'   => array( 'label' => __( 'Language code', 'fw' ), 'type' => 'text', 'value' => '', 'desc' => __( 'For search engines and the page\'s lang: fr, de, es, pt-BR, en-GB.', 'fw' ) ),
					'locale' => array( 'label' => __( 'WordPress locale', 'fw' ), 'type' => 'text', 'value' => '', 'desc' => __( 'Optional: fr_FR, de_DE … so WordPress\'s own words (dates, buttons) follow, when that language pack is installed.', 'fw' ) ),
					'prefix' => array( 'label' => __( 'Address prefix', 'fw' ), 'type' => 'text', 'value' => '', 'desc' => __( 'The folder in the address: fr gives example.com/fr/. Empty = the language code. Ignored for the first (default) language.', 'fw' ) ),
				),
				'template'        => '{{- name }} ({{- code }})',
			),
		),
	),
	'behaviour_box' => array(
		'title'   => __( 'Behaviour', 'fw' ),
		'type'    => 'box',
		'options' => array(
			'translate_menus' => array(
				'label'        => __( 'Translate menus', 'fw' ),
				'desc'         => __( 'On a page in another language, menu links to pages and posts go to their translation (with its title), and a link to the home page goes to that language\'s home.', 'fw' ),
				'type'         => 'switch',
				'value'        => 'yes',
				'right-choice' => array( 'value' => 'yes', 'label' => __( 'On', 'fw' ) ),
				'left-choice'  => array( 'value' => 'no', 'label' => __( 'Off', 'fw' ) ),
			),
			'filter_lists' => array(
				'label'        => __( 'Lists show one language', 'fw' ),
				'desc'         => __( 'Blog pages, archives and search results show only the current language\'s posts.', 'fw' ),
				'type'         => 'switch',
				'value'        => 'yes',
				'right-choice' => array( 'value' => 'yes', 'label' => __( 'On', 'fw' ) ),
				'left-choice'  => array( 'value' => 'no', 'label' => __( 'Off', 'fw' ) ),
			),
		),
	),
);
