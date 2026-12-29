import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig } from 'vite';

export default defineConfig({
  plugins: [
    laravel({
      input: 'resources/js/app.ts',
      refresh: true,
      fonts: [
        bunny('Inter', {
          alias: 'sans',
          weights: [400, 500, 600, 700],
          subsets: ['latin', 'latin-ext', 'cyrillic', 'greek', 'vietnamese'],
          preload: false,
          fallbacks: ['ui-sans-serif', 'system-ui', 'sans-serif'],
        }),
      ],
    }),
    inertia({ ssr: false }),
    wayfinder({ skipDatabase: true, command: process.env.WAYFINDER_COMMAND }),
    tailwindcss(),
    vue({
      template: {
        transformAssetUrls: {
          base: null,
          includeAbsolute: false,
        },
      },
    }),
  ],
  server: {
    watch: {
      ignored: ['**/.claude/**', '**/.codex/**', '**/.cursor/**', '**/vendor/**'],
    },
  },
});
