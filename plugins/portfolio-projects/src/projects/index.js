import { registerBlockType } from '@wordpress/blocks';

import metadata from './block.json';
import Edit from './edit';
import './style.css';
import '../fields';

// No save(): the server draws the block (render.php), so it is always up to date.
registerBlockType( metadata.name, { edit: Edit } );
