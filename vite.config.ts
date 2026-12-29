import { fileURLToPath } from 'node:url';

import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';

const generatedFiles = ['resources/js/actions/**', 'resources/js/routes/**', 'resources/js/wayfinder/**'];

const vuePlugin = () =>
  vue({
    template: {
      transformAssetUrls: {
        base: null,
        includeAbsolute: false,
      },
    },
  });

export default defineConfig({
  plugins: lazyPlugins(() =>
    process.env.VITEST
      ? [vuePlugin()]
      : [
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
          vuePlugin(),
        ],
  ),
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
    },
  },
  server: {
    watch: {
      ignored: ['**/.claude/**', '**/.codex/**', '**/.cursor/**', '**/vendor/**'],
    },
  },
  test: {
    include: ['resources/js/**/*.test.ts'],
    environment: 'node',
  },
  lint: {
    plugins: ['typescript', 'unicorn', 'oxc', 'vue'],
    categories: {
      correctness: 'error',
      suspicious: 'error',
    },
    rules: {
      'typescript/consistent-return': 'off',
      'typescript/no-unsafe-type-assertion': 'off',
      'unicorn/consistent-function-scoping': 'off',
    },
    overrides: [{ files: ['**/*.test.ts'], rules: { 'typescript/unbound-method': 'off' } }],
    ignorePatterns: ['public/**', 'vendor/**', ...generatedFiles],
    options: {
      denyWarnings: true,
      typeAware: true,
    },
  },
  fmt: {
    printWidth: 120,
    tabWidth: 2,
    singleQuote: true,
    sortImports: true,
    sortTailwindcss: {
      stylesheet: './resources/css/app.css',
    },
    ignorePatterns: [
      '.github/**',
      '**/*.md',
      '**/*.php',
      'docker/**',
      'pint.json',
      'composer.json',
      'public/**',
      'storage/**',
      'vendor/**',
      ...generatedFiles,
    ],
  },
});
