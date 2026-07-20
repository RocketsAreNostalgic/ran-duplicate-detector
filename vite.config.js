import { resolve } from "node:path";
import { defineConfig } from "vite";

const asset = ( path ) => resolve( import.meta.dirname, path );

export default defineConfig( {
	build: {
		outDir: asset( "assets/dist" ),
		emptyOutDir: true,
		rollupOptions: {
			input: {
				"block-editor": asset( "assets/src/block-editor.js" ),
				"block-editor-style": asset( "assets/src/block-editor.css" ),
				"classic-editor": asset( "assets/src/classic-editor.js" ),
				"classic-editor-style": asset( "assets/src/classic-editor.css" ),
				"settings-style": asset( "assets/src/settings.css" ),
			},
			output: {
				entryFileNames: "[name].js",
				assetFileNames: ( assetInfo ) => {
					if ( assetInfo.name?.includes( "block-editor" ) ) {
						return "block-editor.css";
					}

					if ( assetInfo.name?.includes( "settings" ) ) {
						return "settings.css";
					}

					return assetInfo.name?.endsWith( ".css" ) ? "classic-editor.css" : "assets/[name]-[hash][extname]";
				},
			},
		},
	},
} );
