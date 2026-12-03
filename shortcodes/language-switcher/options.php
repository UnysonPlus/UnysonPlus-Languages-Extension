<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$options = array(
	'layout' => array(
		'label'   => __( 'Show as', 'fw' ),
		'type'    => 'select',
		'value'   => 'inline',
		'choices' => array(
			'inline'   => __( 'A row of links', 'fw' ),
			'dropdown' => __( 'A drop-down (the current language, then the others)', 'fw' ),
		),
	),
	'label' => array(
		'label'   => __( 'Label', 'fw' ),
		'type'    => 'select',
		'value'   => 'name',
		'choices' => array(
			'name' => __( 'Language name (Français)', 'fw' ),
			'code' => __( 'Code (FR)', 'fw' ),
			'both' => __( 'Code and name', 'fw' ),
		),
	),
	'hide_current' => array(
		'label'        => __( 'Hide the current language', 'fw' ),
		'type'         => 'switch',
		'value'        => 'no',
		'right-choice' => array( 'value' => 'yes', 'label' => __( 'Yes', 'fw' ) ),
		'left-choice'  => array( 'value' => 'no', 'label' => __( 'No', 'fw' ) ),
	),
	'untranslated' => array(
		'label'   => __( 'When this page has no translation', 'fw' ),
		'type'    => 'select',
		'value'   => 'home',
		'choices' => array(
			'home' => __( 'Link to that language\'s home page', 'fw' ),
			'hide' => __( 'Leave the language out', 'fw' ),
		),
	),
);
