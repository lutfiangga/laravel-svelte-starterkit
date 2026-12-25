<script lang="ts">
    import { onMount } from 'svelte';
    import type { CaptchaWidget } from '@/types';

    type Provider = {
        render: (
            element: HTMLElement,
            options: Record<string, unknown>,
        ) => string | number;
        reset: (widget: string | number) => void;
        /** Turnstile only. */
        remove?: (widget: string | number) => void;
    };

    let { widget, error }: { widget: CaptchaWidget; error?: string } = $props();

    let holder: HTMLElement;
    let token = $state('');
    let failed = $state(false);
    let drawn: string | number | undefined;

    // A function, because there is no window while the page is rendered on the server.
    const scope = () => window as unknown as Record<string, unknown>;
    const provider = () => scope()[widget.global] as Provider | undefined;

    /** A token works once, so every sent form needs a new one. */
    export function reset(): void {
        token = '';

        if (drawn !== undefined) {
            provider()?.reset(drawn);
        }
    }

    function forget(): void {
        if (drawn !== undefined) {
            provider()?.remove?.(drawn);
        }

        drawn = undefined;
    }

    function draw(): void {
        drawn = provider()?.render(holder, {
            sitekey: widget.siteKey,
            theme:
                document.documentElement.dataset.theme === 'light'
                    ? 'light'
                    : 'dark',
            callback: (value: string) => (token = value),
            'expired-callback': () => (token = ''),
            'error-callback': () => (failed = true),
        });
    }

    onMount(() => {
        if (typeof provider()?.render === 'function') {
            draw();

            return forget;
        }

        scope().onCaptchaReady = draw;
        const script = document.createElement('script');
        script.src = widget.script;
        script.async = true;
        script.onerror = () => (failed = true);
        document.head.append(script);

        return forget;
    });
</script>

<div>
    <div bind:this={holder}></div>
    <input type="hidden" name="captcha" value={token} />
    {#if failed || error}
        <p role="alert">
            {error ??
                'Pemeriksaan keamanan gagal dimuat. Matikan pemblokir iklan, lalu muat ulang halaman.'}
        </p>
    {/if}
</div>

<style lang="scss">
    p {
        color: var(--danger);
        font-weight: 600;
    }
</style>
