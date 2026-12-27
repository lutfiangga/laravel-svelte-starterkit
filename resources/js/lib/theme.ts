/**
 * The new theme spreads out from the theme button. Browsers without view transitions, and people who asked for less
 * motion, get it at once. Dark unless the user chose light; app.blade.php applies the choice before the first paint.
 */
export function toggleTheme(): void {
    const root = document.documentElement;

    if ('themeShift' in root.dataset) {
        return;
    }

    const apply = () => {
        root.dataset.theme = root.dataset.theme === 'light' ? 'dark' : 'light';
        localStorage.setItem('theme', root.dataset.theme);
        document
            .querySelector('meta[name=theme-color]')
            ?.setAttribute(
                'content',
                getComputedStyle(root).getPropertyValue('--canvas'),
            );
    };

    if (
        !('startViewTransition' in document) ||
        matchMedia('(prefers-reduced-motion: reduce)').matches
    ) {
        apply();

        return;
    }

    const button = document
        .querySelector('[data-theme-toggle]')
        ?.getBoundingClientRect();
    const x = button ? button.left + button.width / 2 : innerWidth / 2;
    const y = button ? button.top + button.height / 2 : 0;
    const radius = Math.hypot(
        Math.max(x, innerWidth - x),
        Math.max(y, innerHeight - y),
    );

    root.dataset.themeShift = '';
    const shift = document.startViewTransition(apply);

    shift.ready
        .then(() =>
            root.animate(
                {
                    clipPath: [
                        `circle(0 at ${x}px ${y}px)`,
                        `circle(${radius}px at ${x}px ${y}px)`,
                    ],
                },
                {
                    duration: 520,
                    easing: 'ease-in-out',
                    pseudoElement: '::view-transition-new(root)',
                },
            ),
        )
        // A hidden tab skips the animation; the theme has changed all the same.
        .catch(() => {});
    void shift.finished.finally(() => delete root.dataset.themeShift);
}
