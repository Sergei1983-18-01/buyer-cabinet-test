import { createApp } from 'vue';
import { createPinia } from 'pinia';
import ElementPlus from 'element-plus';
import 'element-plus/dist/index.css';
import 'element-plus/theme-chalk/dark/css-vars.css';
import en from 'element-plus/es/locale/lang/en';
import ru from 'element-plus/es/locale/lang/ru';
import App from './App.vue';
import i18n from './i18n';
import router from './router';
import { useLayoutStore } from './stores/layout';
import { useLocaleStore } from './stores/locale';
import { useSettingsStore } from './stores/settings';
import { useThemeStore } from './stores/theme';

const pinia = createPinia();
const app = createApp(App);

app.use(pinia);

async function bootstrap() {
    const settingsStore = useSettingsStore();
    const localeStore = useLocaleStore();
    const themeStore = useThemeStore();
    const layoutStore = useLayoutStore();

    themeStore.initTheme();
    layoutStore.initLayout();

    try {
        await settingsStore.fetchPublicSettings();
    } catch {
        // The app can run with local fallbacks if public settings are unavailable.
    }

    localeStore.initLocale(settingsStore.defaultLocale);

    const elementLocale = localeStore.currentLocale === 'en' ? en : ru;

    app
        .use(router)
        .use(i18n)
        .use(ElementPlus, { locale: elementLocale })
        .mount('#app');
}

bootstrap();
