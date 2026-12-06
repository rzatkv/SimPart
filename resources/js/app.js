import '../css/app.css';
import './bootstrap';
import './fonts.css';
import './style.css';

import { createInertiaApp } from '@inertiajs/vue3';
import { createApp, h } from 'vue';
import App from './App.vue';
import { syncRoute } from './router.js';
import { registerServiceWorker } from './pwa.js';
import { initDataLayer } from './data/api.js';

const appName = import.meta.env.VITE_APP_NAME || 'SimPart';

// SimPart is a single Inertia page: the whole Vue SPA shell (App.vue)
// switches views from the { routeName, params, path } props the
// Laravel catch-all resolves (see App\Support\FrontendRoute). Breeze's
// per-page scaffolding (Pages/Auth, Pages/Profile, Dashboard) was
// removed — SimPart has its own auth UI + Sanctum API auth.
createInertiaApp({
    title: (title) => title || 'سیم‌پارت | فروشگاه آنلاین سیم‌کارت',
    resolve: () => App,
    setup({ el, App: InertiaApp, props, plugin }) {
        // Keep the shared `route` ref (router.js) in sync before the
        // first render so the header/nav active state is correct.
        const initial = props.initialPage?.props || {}
        syncRoute(initial.routeName, initial.params, initial.path)
        // API-backed data layer (VITE_USE_API=true) loads catalog/auth
        // state from /api/v1; with the flag off everything stays on
        // the static seed data, exactly like the old demo.
        initDataLayer()
        return createApp({ render: () => h(InertiaApp, props) })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: '#7c3aed',
    },
});
registerServiceWorker();
