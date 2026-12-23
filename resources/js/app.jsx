import { createInertiaApp, router } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { LanguageProvider } from '@/Context/LanguageContext';

const appName = import.meta.env.VITE_APP_NAME || 'Edvora Tech';

let documentLoaded = document.readyState === 'complete';
if (!documentLoaded) {
    window.addEventListener('load', () => { documentLoaded = true; }, { once: true });
}

const showPageLoader = () => window.EdvoraPageLoader?.show();
const hidePageLoader = () => {
    if (documentLoaded) window.EdvoraPageLoader?.hide();
};

router.on('start', showPageLoader);
router.on('finish', hidePageLoader);
router.on('cancel', hidePageLoader);
router.on('exception', hidePageLoader);

createInertiaApp({
    title: (title) => title ? `${title} - ${appName}` : appName,
    resolve: (name) => resolvePageComponent(`./Pages/${name}.jsx`, import.meta.glob('./Pages/**/*.jsx')),
    setup({ el, App, props }) {
        const root = createRoot(el);
        root.render(
            <LanguageProvider>
                <App {...props} />
            </LanguageProvider>
        );
    },
    progress: {
        color: '#0c8de9',
        showSpinner: true,
    },
});
