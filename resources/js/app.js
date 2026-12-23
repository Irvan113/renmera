import './bootstrap';
import '../css/app.css';

import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { guardPrefetch, HOVER_DELAY, preloadPages, PREFETCH_TTL } from './instantNav';

const pages = import.meta.glob('./Pages/**/*.vue');

let appName = import.meta.env.VITE_APP_NAME || 'CinemaGear Hub';

createInertiaApp({
    title: (title) => `${title ? title + ' - ' : ''}${appName}`,
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, pages),
    defaults: {
        prefetch: { cacheFor: PREFETCH_TTL, hoverDelay: HOVER_DELAY },
    },
    setup({ el, App, props, plugin }) {
        appName = props.initialPage.props.shop?.name || appName;
        guardPrefetch();
        preloadPages(pages);

        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: '#c2410c',
    },
});
