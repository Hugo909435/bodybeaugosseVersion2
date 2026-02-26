import './bootstrap';
import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';

window.OneSignalDeferred = window.OneSignalDeferred || [];
window.OneSignalDeferred.push(function (OneSignal) {
    OneSignal.init({
        appId: import.meta.env.VITE_ONESIGNAL_APP_ID,
        promptOptions: {
            slidedown: {
                prompts: [{
                    type: 'push',
                    autoPrompt: true,
                    text: {
                        actionMessage: 'Reçois une notification quand ta récupération est terminée 💪',
                        acceptButton: 'Autoriser',
                        cancelButton: 'Plus tard',
                    },
                }],
            },
        },
    });
});

router.on('invalid', (event) => {
    event.preventDefault();
    window.location.reload();
});

createInertiaApp({
    title: (title) => `${title} - ${import.meta.env.VITE_APP_NAME ?? 'App'}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
});
