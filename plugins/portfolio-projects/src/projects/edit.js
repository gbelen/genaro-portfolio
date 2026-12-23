import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { Disabled, PanelBody, SelectControl } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

const LAYOUTS = [
	{
		value: 'feature',
		label: __( 'Large, one per row', 'portfolio-projects' ),
	},
	{ value: 'card', label: __( 'Cards', 'portfolio-projects' ) },
	{ value: 'list', label: __( 'Names only', 'portfolio-projects' ) },
	{ value: 'wall', label: __( 'Product wall', 'portfolio-projects' ) },
];

export default function Edit( { attributes, setAttributes, name, context } ) {
	const { projectType, layout } = attributes;

	const types = useSelect(
		( select ) =>
			select( coreStore ).getEntityRecords( 'taxonomy', 'project_type', {
				per_page: -1,
			} ),
		[]
	);

	const typeOptions = types
		? types.map( ( type ) => ( { value: type.slug, label: type.name } ) )
		: [
				{
					value: projectType,
					label: __( 'Loading…', 'portfolio-projects' ),
				},
			];

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'What to show', 'portfolio-projects' ) }>
					<SelectControl
						label={ __( 'Type', 'portfolio-projects' ) }
						value={ projectType }
						options={ typeOptions }
						onChange={ ( value ) =>
							setAttributes( { projectType: value } )
						}
						__next40pxDefaultSize
						__nextHasNoMarginBottom
					/>
					<SelectControl
						label={ __( 'Layout', 'portfolio-projects' ) }
						help={ __(
							'Large, Cards and Names only show the projects with that size. The wall shows all of them.',
							'portfolio-projects'
						) }
						value={ layout }
						options={ LAYOUTS }
						onChange={ ( value ) =>
							setAttributes( { layout: value } )
						}
						__next40pxDefaultSize
						__nextHasNoMarginBottom
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...useBlockProps() }>
				<Disabled>
					<ServerSideRender
						block={ name }
						attributes={ attributes }
						skipBlockSupportAttributes
						// The server shows the language of this page.
						urlQueryArgs={ { post_id: context.postId } }
					/>
				</Disabled>
			</div>
		</>
	);
}
