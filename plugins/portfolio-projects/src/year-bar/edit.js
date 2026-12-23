import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	Disabled,
	PanelBody,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

const MONTHS = [
	{ key: 'start', label: __( 'From', 'portfolio-projects' ) },
	{
		key: 'end',
		label: __( 'To', 'portfolio-projects' ),
		help: __( 'Leave it empty for “until now”.', 'portfolio-projects' ),
	},
	{
		key: 'lighterFrom',
		label: __( 'Lighter color from', 'portfolio-projects' ),
		help: __( 'Optional. When it became freelance.', 'portfolio-projects' ),
	},
];

const TOGGLES = [
	{
		key: 'highlight',
		label: __( 'Current job (green)', 'portfolio-projects' ),
	},
	{
		key: 'showYears',
		label: __( 'Show the years above', 'portfolio-projects' ),
	},
];

export default function Edit( { attributes, setAttributes, name } ) {
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Dates', 'portfolio-projects' ) }>
					{ MONTHS.map( ( { key, ...field } ) => (
						<TextControl
							key={ key }
							type="month"
							{ ...field }
							value={ attributes[ key ] }
							onChange={ ( value ) =>
								setAttributes( { [ key ]: value } )
							}
							__next40pxDefaultSize
							__nextHasNoMarginBottom
						/>
					) ) }
					{ TOGGLES.map( ( { key, label } ) => (
						<ToggleControl
							key={ key }
							label={ label }
							checked={ attributes[ key ] }
							onChange={ ( value ) =>
								setAttributes( { [ key ]: value } )
							}
							__nextHasNoMarginBottom
						/>
					) ) }
				</PanelBody>
			</InspectorControls>
			<div { ...useBlockProps() }>
				<Disabled>
					<ServerSideRender
						block={ name }
						attributes={ attributes }
					/>
				</Disabled>
			</div>
		</>
	);
}
