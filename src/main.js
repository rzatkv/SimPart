import { createApp } from 'vue'
// Vazirmatn with Persian digits (bundled woff2, no CDN dependency)
import './fonts.css'
import './style.css'
import App from './App.vue'
import { initRouter } from './router.js'

initRouter()
createApp(App).mount('#app')
