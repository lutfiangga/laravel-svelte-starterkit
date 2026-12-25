<script lang="ts">
    import { page, router } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import AppHead from '@/components/AppHead.svelte';
    import Icon from '@/components/Icon.svelte';

    let {
        title = '',
        description = '',
        heading,
        header,
        children,
        footer,
    }: {
        title?: string;
        description?: string;
        /** Gives the page a visible title and side margins. Leave out for full-width pages. */
        heading?: string;
        header?: Snippet;
        children: Snippet;
        footer?: Snippet;
    } = $props();

    const readNotice = () => ({
        text: page.flash.success ?? page.props.errors?.form,
        failed: !page.flash.success,
    });
    let notice = $state(readNotice());

    // Good news leaves by itself; a problem stays until it is read.
    $effect(() => {
        if (notice.text && !notice.failed) {
            const timer = setTimeout(() => (notice = { ...notice, text: '' }), 6000);

            return () => clearTimeout(timer);
        }
    });

    $effect(() =>
        router.on('finish', () => {
            notice = readNotice();
        }),
    );
</script>

<AppHead {title}>
    {#if description}
        <meta name="description" content={description} />
    {/if}
</AppHead>

<a class="skip-link" href="#konten">Langsung ke konten</a>
{@render header?.()}
<main id="konten" tabindex="-1">
    {#if heading}
        <div class="page">
            <h1>{heading}</h1>
            {@render children()}
        </div>
    {:else}
        {@render children()}
    {/if}
</main>
{@render footer?.()}

<div class="toast" role="status">
    {#if notice.text}
        <span class={notice.failed ? 'bad' : 'good'}>
            <Icon name={notice.failed ? 'close' : 'check'} />
        </span>
        <p>{notice.text}</p>
        <button
            type="button"
            aria-label="Tutup pemberitahuan"
            onclick={() => (notice = { ...notice, text: '' })}
        >
            <Icon name="close" />
        </button>
    {/if}
</div>

<style lang="scss">
    @use '../../scss/mixins' as *;

    main:focus {
        outline: none;
    }

    .page {
        max-width: 80rem;
        margin-inline: auto;
        padding: clamp(1.5rem, 4vw, 3rem) var(--gutter);

        h1 {
            margin-bottom: 1.5rem;
            font-size: 1.75rem;
        }
    }

    .toast {
        position: fixed;
        z-index: 5;
        right: 1rem;
        bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.65rem;
        max-width: min(26rem, calc(100vw - 2rem));
        padding: 0.5rem 0.5rem 0.5rem 0.85rem;
        border: 1px solid var(--field);
        border-radius: var(--radius-large);
        background: var(--raised);
        box-shadow: var(--shadow);

        &:not(:has(p)) {
            display: none;
        }

        @include motion-ok {
            animation: rise 0.2s ease-out;
        }

        .good {
            color: var(--good);
        }

        .bad {
            color: var(--danger);
        }

        span,
        button {
            display: grid;
            place-items: center;
        }

        button {
            width: 2rem;
            height: 2rem;
            padding: 0;
            border: 0;
            border-radius: var(--radius);
            background: none;
            color: var(--ink-soft);
            cursor: pointer;

            &:hover {
                background: var(--hover);
            }
        }
    }

    @keyframes rise {
        from {
            opacity: 0;
            transform: translateY(0.75rem);
        }
    }
</style>
