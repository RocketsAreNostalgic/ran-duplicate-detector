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
		files: ['assets/src/**/*.js'],
		rules: {
			'no-console': 'warn',
		},
	},
];
