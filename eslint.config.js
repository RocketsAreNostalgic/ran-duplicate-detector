import ranWordPress from '@rocketsarenostalgic/quality-config/eslint/wordpress';

export default [
	{
		ignores: ['assets/dist/**', 'node_modules/**', 'vendor/**'],
	},
	...ranWordPress,
	{
		settings: {
			react: {
				version: '999.999.999',
			},
		},
	},
	{
		rules: {
			'jsdoc/require-jsdoc': [
				'error',
				{
					enableFixer: false,
					contexts: [
						'VariableDeclarator > ArrowFunctionExpression',
						'VariableDeclarator > FunctionExpression',
						'ExportDefaultDeclaration > ArrowFunctionExpression',
						'Property[method=true] > FunctionExpression',
					],
					require: { FunctionDeclaration: true },
				},
			],
		},
	},
	{
		files: ['assets/src/**/*.js'],
		rules: {
			'no-console': 'warn',
			// Translators can't see text in the built scripts, so it comes from PHP.
			'no-restricted-syntax': [
				'error',
				{
					selector: 'Identifier[name=/^_[_nx]x?$/]',
					message:
						'Add the text to EditorAssets.php and read it from config.copy.',
				},
			],
		},
	},
];
