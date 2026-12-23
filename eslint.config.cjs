/**
 * The defaults of @wordpress/scripts, plus one adjustment.
 *
 * WordPress provides the @wordpress/* packages in the browser, so they are
 * not installed here and the import rules must not look for them.
 */
const defaults = require( '@wordpress/scripts/config/eslint.config.cjs' );

module.exports = [
	...defaults,
	{
		rules: {
			'import/no-unresolved': [ 'error', { ignore: [ '^@wordpress/' ] } ],
			'import/no-extraneous-dependencies': 'off',
		},
	},
];
