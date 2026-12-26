/**
 * Build settings for the block scripts.
 */
const defaultConfig = require('./tools/wordpress-build/node_modules/@wordpress/scripts/config/webpack.config');

// Release assets are committed without source maps.
module.exports = Array.isArray(defaultConfig)
	? defaultConfig.map((config) => ({ ...config, devtool: false }))
	: { ...defaultConfig, devtool: false };
