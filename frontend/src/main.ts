import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router';
import { registerUnauthorizedHandler } from './services/api/client';
import { useAuthStore } from './stores/auth.store';
import { useSettingsStore } from './stores/settings.store';
import './assets/css/main.css';

const app = createApp(App);
const pinia = createPinia();

app.use(pinia);
app.use(router);

registerUnauthorizedHandler(() => {
    const authStore = useAuthStore(pinia);
    authStore.clearSession();
    if (router.currentRoute.value.path !== '/login') {
        router.push({
            path: '/login',
            query: { expired: '1', redirect: router.currentRoute.value.fullPath },
        });
    }
});

useSettingsStore(pinia).loadPublicPolicies();

app.mount('#app');
