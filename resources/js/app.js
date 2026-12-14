import { createApp, h } from 'vue'
import { createInertiaApp } from '@inertiajs/vue3'
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers'
import { registerSW } from 'virtual:pwa-register'
import 'bootstrap-icons/font/bootstrap-icons.css'
import '../css/design.css'
import '../css/app.css'

registerSW({ immediate: true })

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
