interface InstallPromptEvent extends Event {
    prompt(): Promise<void>;
}

const LATER = 'install-later';
const TWO_WEEKS = 14 * 24 * 60 * 60 * 1000;

const installed =
    matchMedia('(display-mode: standalone)').matches ||
    ('standalone' in navigator && navigator.standalone === true);
/** An iPad calls itself a Mac, but no Mac has a touch screen. */
const apple =
    /iPhone|iPad|iPod/.test(navigator.userAgent) ||
    (/Mac/.test(navigator.userAgent) && navigator.maxTouchPoints > 1);

let offer = $state<InstallPromptEvent>();
let asked = $state(false);
let later = $state(
    Date.now() - Number(localStorage.getItem(LATER) ?? 0) < TWO_WEEKS,
);

/** Putting the panel on the home screen. The browser offers it once per page load, often before the panel is open. */
export const install = {
    /** iPhone and iPad have no button for it, only the steps in the share menu. */
    get bySteps(): boolean {
        return apple && !offer;
    },
    get possible(): boolean {
        return !installed && (offer !== undefined || apple);
    },
    /** By itself only on a phone or tablet; anywhere when chosen from the menu. */
    get visible(): boolean {
        return (
            install.possible &&
            (asked || (!later && matchMedia('(pointer: coarse)').matches))
        );
    },
    ask(): void {
        asked = true;
    },
    dismiss(): void {
        asked = false;
        later = true;
        localStorage.setItem(LATER, String(Date.now()));
    },
    async run(): Promise<void> {
        const event = offer;

        // An offer works only once.
        offer = undefined;
        install.dismiss();
        await event?.prompt();
    },
};

export function listenForInstall(): void {
    addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        offer = event as InstallPromptEvent;
    });
    addEventListener('appinstalled', () => {
        offer = undefined;
    });

    // Without it the panel works just the same, only without the offline page.
    navigator.serviceWorker?.register('/sw.js').catch(() => {});
}
