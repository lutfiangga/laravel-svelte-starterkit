<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import LightField from '@/components/LightField.svelte';
    import SiteHeader from '@/components/SiteHeader.svelte';
    import BaseLayout from '@/layouts/BaseLayout.svelte';
    import { login, register } from '@/routes';
    import { dashboard } from '@/routes/admin';
</script>

<BaseLayout title="Welcome">
    <div class="screen" data-theme="dark">
        <LightField />
        <SiteHeader>
            <nav aria-label="Akun">
                {#if !page.props.auth.user}
                    <Link class="button ghost" href={register()}>Daftar</Link>
                {/if}
                <Link class="button outline" href={page.props.auth.user ? dashboard() : login()}>
                    {page.props.auth.user ? 'Buka panel' : 'Masuk'}
                </Link>
            </nav>
        </SiteHeader>
        <h1>Welcome</h1>
    </div>
</BaseLayout>

<style lang="scss">
    @use '../../scss/mixins' as *;

    // Selalu gelap: cahayanya hanya terlihat di latar gelap.
    .screen {
        position: relative;
        display: grid;
        grid-template-rows: 1fr auto 1fr;
        align-items: start;
        min-height: 100svh;
        overflow: hidden;
        background: #0a0a0a;
        color: var(--ink);

        > :global(:not(canvas)) {
            position: relative;
        }
    }

    h1 {
        padding: 0 var(--gutter) 8vh;
        color: #fff;
        font-size: clamp(4.25rem, 17.5vw, 17rem);
        font-weight: 500;
        line-height: 1;
        letter-spacing: -0.065em;
        text-align: center;

        @include motion-ok {
            animation: arrive 0.9s cubic-bezier(0.2, 0.8, 0.2, 1);
        }
    }

    @keyframes arrive {
        from {
            opacity: 0;
            filter: blur(14px);
        }
    }
</style>
