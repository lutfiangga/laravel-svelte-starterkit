<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import Logo from '@/components/Logo.svelte';
    import { home } from '@/routes';

    let { children }: { children?: Snippet } = $props();
</script>

<header>
    <Link class="brand" href={home()}>
        <Logo />
        {page.props.name}
    </Link>
    {@render children?.()}
</header>

<style>
    header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem 1rem;
        width: 100%;
        min-height: 4rem;
        padding: 0.75rem var(--gutter);
    }

    header > :global(.brand) {
        display: inline-flex;
        align-items: center;
        gap: 0.6rem;
        font-size: 1rem;
        font-weight: 600;
        letter-spacing: -0.02em;
        text-decoration: none;
    }
</style>
