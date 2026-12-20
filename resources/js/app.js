import { createApp, h } from 'vue'
import { createInertiaApp, router } from '@inertiajs/vue3'
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers'
import { registerSW } from 'virtual:pwa-register'
import 'bootstrap-icons/font/bootstrap-icons.css'
import '../css/design.css'
import '../css/app.css'
import { installButtonFx } from './buttonFx'
installButtonFx()

registerSW({ immediate: true })

// Tab title for in-app page changes: the page's SEO title from Admin > Marketing (19 Dec 2026).
// The first load already has it from the server.
router.on('navigate', (event) => {
    const t = event.detail.page.props.seoTitle
    if (t) document.title = t
})

createInertiaApp({
    title: (title) => `${title} — WeGrowTogetherr`,
    resolve: (name) => resolvePageComponent(
        `./Pages/${name}.vue`,
        import.meta.glob('./Pages/**/*.vue'),
    ),
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el)
    },
    progress: {
        color: '#0f766e',
    },
})
