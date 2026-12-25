import { createInertiaApp } from '@inertiajs/svelte';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    nonce: document.querySelector<HTMLMetaElement>('meta[property=csp-nonce]')
        ?.nonce,
    title: (title) => (title ? `${title} - ${appName}` : appName),
    progress: {
        color: '#ff2d20',
    },
});
