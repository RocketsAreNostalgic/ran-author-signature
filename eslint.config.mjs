import ranWordPress from '@rocketsarenostalgic/quality-config/eslint/wordpress';

export default [
	{
		ignores: ['build/**', 'node_modules/**', 'vendor/**', '.agents/**'],
	},
	...ranWordPress,
	{
		files: ['blocks/**/*.js', 'assets/*.js', 'webpack.config.js'],
		rules: {
			'jsdoc/require-jsdoc': [
				'error',
				{
					enableFixer: false,
					contexts: [
						'VariableDeclarator > ArrowFunctionExpression',
						'VariableDeclarator > FunctionExpression',
						'ExportDefaultDeclaration > ArrowFunctionExpression',
					],
					require: { FunctionDeclaration: true },
				},
			],
		},
	},
	{
		files: ['blocks/**/*.js'],
		settings: {
			'import/core-modules': [
				'@wordpress/block-editor',
				'@wordpress/blocks',
				'@wordpress/components',
				'@wordpress/core-data',
				'@wordpress/data',
				'@wordpress/element',
				'@wordpress/i18n',
				'@wordpress/server-side-render',
			],
		},
		rules: {
			'@wordpress/no-unsafe-wp-apis': 'off',
		},
	},
	{
		files: ['webpack.config.js'],
		languageOptions: {
			sourceType: 'commonjs',
			globals: {
				__dirname: 'readonly',
				module: 'readonly',
				process: 'readonly',
				require: 'readonly',
			},
		},
	},
];
