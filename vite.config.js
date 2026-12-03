import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vite'

// https://vite.dev/config/
export default defineConfig({
  plugins: [vue()],
  // GitHub Pages project site: https://rzatkv.github.io/SimPart/
  base: '/SimPart/',
})
