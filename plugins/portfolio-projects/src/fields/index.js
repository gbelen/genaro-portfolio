/**
 * "Project details" panel in the sidebar of the project editor.
 */
import { MediaUpload, MediaUploadCheck } from '@wordpress/block-editor';
import {
	BaseControl,
	Button,
	SelectControl,
	TextControl,
} from '@wordpress/components';
import { store as coreStore, useEntityProp } from '@wordpress/core-data';
import { useSelect } from '@wordpress/data';
import {
	PluginDocumentSettingPanel,
	store as editorStore,
} from '@wordpress/editor';
import { __ } from '@wordpress/i18n';
import { registerPlugin } from '@wordpress/plugins';

const TEXT_FIELDS = [
	{
		key: 'project_url',
		label: __( 'Link', 'portfolio-projects' ),
		help: __(
			'Leave it empty if the live site is no longer yours.',
			'portfolio-projects'
		),
		type: 'url',
	},
	{
		key: 'project_link_text',
		label: __( 'Link text', 'portfolio-projects' ),
		help: __( 'Empty: “Visit website”.', 'portfolio-projects' ),
	},
	{
		key: 'project_details',
		label: __( 'Short line under the name', 'portfolio-projects' ),
	},
	{
		key: 'project_stack',
		label: __( 'Technologies', 'portfolio-projects' ),
		help: __( 'Only shown in the product wall.', 'portfolio-projects' ),
	},
	{
		key: 'project_caption',
		label: __( 'Text above the screenshot', 'portfolio-projects' ),
		help: __( 'Empty: the domain of the link.', 'portfolio-projects' ),
	},
];

function ImageField( { label, value, onChange } ) {
	const image = useSelect(
		( select ) =>
			value
				? select( coreStore ).getEntityRecord(
						'postType',
						'attachment',
						value
					)
				: null,
		[ value ]
	);

	return (
		<BaseControl __nextHasNoMarginBottom>
			<BaseControl.VisualLabel>{ label }</BaseControl.VisualLabel>
			{ image && (
				<img
					src={ image.source_url }
					alt=""
					style={ {
						display: 'block',
						maxWidth: 96,
						marginBottom: 8,
					} }
				/>
			) }
			<MediaUploadCheck>
				<MediaUpload
					allowedTypes={ [ 'image' ] }
					value={ value }
					onSelect={ ( media ) => onChange( media.id ) }
					render={ ( { open } ) => (
						<Button
							variant="secondary"
							onClick={ open }
							__next40pxDefaultSize
						>
							{ value
								? __( 'Replace', 'portfolio-projects' )
								: __( 'Choose image', 'portfolio-projects' ) }
						</Button>
					) }
				/>
			</MediaUploadCheck>
			{ !! value && (
				<Button
					isDestructive
					variant="tertiary"
					onClick={ () => onChange( 0 ) }
					__next40pxDefaultSize
				>
					{ __( 'Remove', 'portfolio-projects' ) }
				</Button>
			) }
		</BaseControl>
	);
}

function ProjectFields() {
	const [ meta, setMeta ] = useEntityProp( 'postType', 'project', 'meta' );
	const set = ( key ) => ( value ) => setMeta( { ...meta, [ key ]: value } );

	if ( ! meta ) {
		return null;
	}

	return (
		<PluginDocumentSettingPanel
			name="project-details"
			title={ __( 'Project details', 'portfolio-projects' ) }
		>
			<div style={ { display: 'grid', gap: 16 } }>
				<SelectControl
					label={ __( 'Size', 'portfolio-projects' ) }
					value={ meta.project_layout }
					options={ [
						{
							value: 'feature',
							label: __( 'Large', 'portfolio-projects' ),
						},
						{
							value: 'card',
							label: __( 'Card', 'portfolio-projects' ),
						},
						{
							value: 'list',
							label: __( 'Name only', 'portfolio-projects' ),
						},
					] }
					onChange={ set( 'project_layout' ) }
					__next40pxDefaultSize
					__nextHasNoMarginBottom
				/>
				{ TEXT_FIELDS.map( ( { key, ...field } ) => (
					<TextControl
						key={ key }
						{ ...field }
						value={ meta[ key ] }
						onChange={ set( key ) }
						__next40pxDefaultSize
						__nextHasNoMarginBottom
					/>
				) ) }
				<ImageField
					label={ __( 'Logo', 'portfolio-projects' ) }
					value={ meta.project_icon }
					onChange={ set( 'project_icon' ) }
				/>
				<ImageField
					label={ __( 'Phone screenshot', 'portfolio-projects' ) }
					value={ meta.project_mobile_image }
					onChange={ set( 'project_mobile_image' ) }
				/>
			</div>
		</PluginDocumentSettingPanel>
	);
}

// Other post types share this editor, so the panel checks where it is.
function ProjectPanel() {
	const postType = useSelect(
		( select ) => select( editorStore ).getCurrentPostType(),
		[]
	);
	return postType === 'project' ? <ProjectFields /> : null;
}

registerPlugin( 'portfolio-project-fields', { render: ProjectPanel } );
