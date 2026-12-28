import { createInertiaApp } from '@inertiajs/svelte';
import { listenForInstall } from '@/lib/install.svelte';
import { supportPopovers } from '@/lib/popoverFallback';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

listenForInstall();
supportPopovers();

void createInertiaApp({
    nonce: document.querySelector<HTMLMetaElement>('meta[property=csp-nonce]')
        ?.nonce,
    title: (title) => (title ? `${title} - ${appName}` : appName),
    progress: {
        color: '#ff2d20',
    },
});
