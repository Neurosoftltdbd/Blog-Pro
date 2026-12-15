/**
 * Contact Form block — editor registration.
 * Plain JS (no build step; theme has no @wordpress/scripts pipeline),
 * matching the faq/howto/toc blocks. The previous version used ES
 * imports + JSX, which never parse in the browser without a build.
 */
(function ( wp ) {
	var registerBlockType = wp.blocks.registerBlockType;
	var el = wp.element.createElement;
	var __ = wp.i18n.__;

	registerBlockType( 'blog-pro/contact-form', {
		edit: function () {
			var blockProps = wp.blockEditor.useBlockProps();
			return el(
				'div',
				blockProps,
				el( 'p', null, __( 'Contact form will render on frontend.', 'blog-pro' ) ),
				el( 'small', null, __( 'Edit in the block settings panel.', 'blog-pro' ) )
			);
		},
		save: function () {
			return null; // dynamic block, server-rendered
		},
	} );
})( window.wp );
