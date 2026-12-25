( function ( wp, config ) {
	var el = wp.element.createElement;
	var MenuItem = wp.editor.PluginMoreMenuItem;

	if ( ! config || ! MenuItem ) {
		return;
	}

	// Navigating copies the saved post; unsaved edits are not copied (SPEC F2).
	function DuplicateMenuItem() {
		return el(
			MenuItem,
			{
				icon: 'admin-page',
				onClick: function () {
					window.location.href = config.url;
				},
			},
			wp.i18n.__( 'Duplicate', 'performant-duplicate-page' )
		);
	}

	wp.plugins.registerPlugin( 'perfdup-duplicate', { render: DuplicateMenuItem } );
} )( window.wp, window.perfdupEditor );
