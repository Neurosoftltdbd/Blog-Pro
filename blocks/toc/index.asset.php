<?php
return array(
	'dependencies' => array(
		'wp-blocks',
		'wp-element',
		'wp-i18n',
		'wp-block-editor',
		'wp-components', // index.js uses wp.components (PanelBody/TextControl)
	),
	'version'      => filemtime( __DIR__ . '/index.js' ), // busts on editor-JS edits without a theme bump
);
