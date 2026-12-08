import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router';
import { registerUnauthorizedHandler } from './services/api/client';
import { useAuthStore } from './stores/auth.store';
import { useSettingsStore } from './stores/settings.store';
import { useToastStore } from './stores/toast.store';
import './assets/css/main.css';

const app = createApp(App);
const pinia = createPinia();

app.use(pinia);
app.use(router);

app.config.errorHandler = (err, _instance, info) => {
    console.error('[Folio UI Error]', info, err);
    useToastStore(pinia).error('Something went wrong while rendering this view. Please refresh if the issue persists.');
};

registerUnauthorizedHandler(() => {
    const authStore = useAuthStore(pinia);
    authStore.clearSession();
    const current = router.currentRoute.value;
    if (authStore.initialized && current.meta?.requiresAuth && current.path !== '/login') {
        router.push({
            path: '/login',
            query: { expired: '1', redirect: current.fullPath },
        });
    }
});

useSettingsStore(pinia).loadPublicPolicies();

app.mount('#app');
