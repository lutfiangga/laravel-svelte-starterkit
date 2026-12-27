<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import Icon from '@/components/Icon.svelte';
    import Logo from '@/components/Logo.svelte';
    import { install } from '@/lib/install.svelte';
</script>

{#if install.visible}
    <aside aria-labelledby="pasang">
        <div class="top">
            <Logo />
            <h2 id="pasang">Pasang {page.props.name}</h2>
            <button
                class="button ghost square"
                type="button"
                aria-label="Tutup"
                onclick={install.dismiss}
            >
                <Icon name="close" />
            </button>
        </div>
        {#if install.bySteps}
            <ol>
                <li>Ketuk tombol <b>Bagikan</b> <Icon name="share" /> di browser.</li>
                <li>Pilih <b>Tambah ke Layar Utama</b>.</li>
            </ol>
        {:else}
            <p>Buka panel langsung dari layar utama, tanpa mengetik alamatnya.</p>
            <div class="actions">
                <button class="button" type="button" onclick={install.run}>
                    <Icon name="download" /> Pasang
                </button>
                <button class="button outline" type="button" onclick={install.dismiss}>
                    Nanti
                </button>
            </div>
        {/if}
    </aside>
{/if}

<style lang="scss">
    @use '../../scss/mixins' as *;

    aside {
        position: fixed;
        z-index: 4;
        right: 1rem;
        bottom: calc(1rem + env(safe-area-inset-bottom));
        width: min(24rem, calc(100vw - 2rem));
        padding: 1rem;
        border: 1px solid var(--field);
        border-radius: var(--radius-large);
        background: var(--raised);
        box-shadow: var(--shadow);

        @include motion-ok {
            animation: rise 0.2s ease-out;
        }

        @media print {
            display: none;
        }
    }

    @keyframes rise {
        from {
            opacity: 0;
            transform: translateY(0.75rem);
        }
    }

    .top {
        display: flex;
        align-items: center;
        gap: 0.65rem;

        h2 {
            flex: 1;
            font-size: 1rem;
        }

        button {
            margin: -0.4rem -0.4rem -0.4rem 0;
        }
    }

    p,
    ol {
        margin: 0.6rem 0 0;
        color: var(--ink-soft);
    }

    ol {
        padding-left: 1.2rem;

        :global(.icon) {
            vertical-align: -0.2em;
        }
    }

    b {
        color: var(--ink);
    }

    .actions {
        display: flex;
        gap: 0.5rem;
        margin-top: 0.9rem;
    }
</style>
