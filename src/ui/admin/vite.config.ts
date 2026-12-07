/**
 * Copyright since 2026 Kladero GmbH
 *
 * NOTICE OF LICENSE
 *
 * Licensed under the Academic Free License version 3.0
 *
 * This source file is subject to the Academic Free License version 3.0
 * that is bundled with this package in the file LICENSE.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/AFL-3.0
 *
 * @author    Kladero GmbH
 * @copyright Since 2026 Kladero GmbH
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */
import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import { fileURLToPath } from 'node:url'

export default defineConfig({
  root: fileURLToPath(new URL('.', import.meta.url)),
  base: './',
  plugins: [react()],
  build: {
    outDir: '../../../assets/admin',
    emptyOutDir: true,
    manifest: true,
    rollupOptions: {
      output: {
        inlineDynamicImports: true,
        entryFileNames: 'veratag-admin-ui.js',
        chunkFileNames: 'veratag-admin-ui-[name].js',
        assetFileNames: (assetInfo) => {
          if (assetInfo.names.includes('index.css')) {
            return 'veratag-admin-ui.css'
          }

          return 'veratag-admin-ui-[name][extname]'
        },
      },
    },
  },
})
