const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

module.exports = {
	...defaultConfig,
	entry: {
        // Manually specify index if not present in default, to be safe
		index: './src/index.js', 
		view: './src/view.js',
	},
};
