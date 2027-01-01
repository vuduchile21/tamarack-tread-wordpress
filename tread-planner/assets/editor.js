/* Shows each Tread Planner block in the editor as visitors will see it. */
( function ( wp ) {
	const el = wp.element.createElement;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, TextControl, TextareaControl, RangeControl, Disabled } = wp.components;
	const Render = wp.serverSideRender.ServerSideRender || wp.serverSideRender;
	const { __ } = wp.i18n;
	const blocks = {
		estimator: [ __( 'Deck planner', 'tread-planner' ), 'calculator' ],
		'quote-form': [ __( 'Quote form', 'tread-planner' ), 'email-alt' ],
		'project-grid': [ __( 'Project grid', 'tread-planner' ), 'grid-view' ],
		'project-sheet': [ __( 'Project plan and facts', 'tread-planner' ), 'media-spreadsheet' ],
		'service-map': [ __( 'Service area', 'tread-planner' ), 'location-alt' ],
		materials: [ __( 'Decking compared', 'tread-planner' ), 'editor-table' ],
	};
	Object.entries( blocks ).forEach( ( [ name, [ title, icon ] ] ) => {
		wp.blocks.registerBlockType( 'tread/' + name, {
			apiVersion: 3,
			title,
			icon,
			category: 'widgets',
			usesContext: [ 'postId', 'postType' ],
			edit( { attributes, setAttributes, context } ) {
				const fields = [];
				if ( name === 'estimator' ) {
					fields.push(
						el( TextControl, { key: 'h', label: __( 'Heading', 'tread-planner' ), value: attributes.heading, onChange: ( heading ) => setAttributes( { heading } ) } ),
						el( TextareaControl, { key: 't', label: __( 'Text', 'tread-planner' ), value: attributes.text, onChange: ( text ) => setAttributes( { text } ) } )
					);
				}
				if ( name === 'project-grid' ) {
					fields.push( el( RangeControl, { key: 'c', label: __( 'How many', 'tread-planner' ), min: 1, max: 24, value: attributes.count, onChange: ( count ) => setAttributes( { count } ) } ) );
				}
				return el( 'div', useBlockProps(),
					fields.length ? el( InspectorControls, {}, el( PanelBody, { title: __( 'Settings', 'tread-planner' ) }, fields ) ) : null,
					el( Disabled, {}, el( Render, { block: 'tread/' + name, attributes, urlQueryArgs: context.postId ? { post_id: context.postId } : {} } ) )
				);
			},
			save: () => null,
		} );
	} );
} )( window.wp );
