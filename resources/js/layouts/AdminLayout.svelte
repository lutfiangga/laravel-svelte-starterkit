<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import FontSize from '@/components/FontSize.svelte';
    import GlobalSearch from '@/components/GlobalSearch.svelte';
    import Icon from '@/components/Icon.svelte';
    import InstallPrompt from '@/components/InstallPrompt.svelte';
    import Sidebar from '@/components/Sidebar.svelte';
    import BaseLayout from '@/layouts/BaseLayout.svelte';
    import { findCurrent } from '@/lib/menu';
    import { toggleTheme } from '@/lib/theme';

    let {
        title,
        description,
        back,
        actions,
        children,
    }: {
        title: string;
        /** One line under the title. */
        description?: string;
        /** Address of the list this page belongs to. */
        back?: string;
        /** Buttons beside the page title. */
        actions?: Snippet;
        children: Snippet;
    } = $props();

    const current = $derived(findCurrent(page.props.menu, page.url));

    /** Laptop only: fold the sidebar to a strip of icons. app.blade.php restores the choice before the first paint. */
    function toggleSidebar(): void {
        const root = document.documentElement;

        root.dataset.sidebar = root.dataset.sidebar === 'rail' ? 'full' : 'rail';
        localStorage.setItem('sidebar', root.dataset.sidebar);
    }

    function shortcut(event: KeyboardEvent): void {
        if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'b') {
            event.preventDefault();
            toggleSidebar();
        }
    }
</script>

<svelte:window onkeydown={shortcut} />

<div class="admin">
    <BaseLayout {title}>
        {#snippet header()}
            <Sidebar id="menu" />
            <header>
                <button
                    class="button ghost square burger"
                    type="button"
                    popovertarget="menu"
                    aria-label="Buka menu"
                >
                    <Icon name="menu" />
                </button>
                <button
                    class="button ghost square folder"
                    type="button"
                    aria-label="Lipat atau buka sidebar"
                    title="Lipat atau buka sidebar (⌘B atau Ctrl+B)"
                    onclick={toggleSidebar}
                >
                    <Icon name="sidebar" />
                </button>
                <nav aria-label="Lokasi">
                    {#if current}
                        {#if current.group.items.length > 1}
                            <span class="group">{current.group.label}</span>
                        {/if}
                        {#if back}
                            <Link href={back}>{current.item.label}</Link>
                            <b aria-current="page">{title}</b>
                        {:else}
                            <b aria-current="page">{current.item.label}</b>
                        {/if}
                    {:else}
                        <b aria-current="page">{title}</b>
                    {/if}
                </nav>
                <GlobalSearch />
                <FontSize />
                <button
                    class="button ghost square"
                    type="button"
                    aria-label="Ganti tema gelap atau terang"
                    title="Ganti tema"
                    data-theme-toggle
                    onclick={toggleTheme}
                >
                    <span class="sun"><Icon name="sun" /></span>
                    <span class="moon"><Icon name="moon" /></span>
                </button>
            </header>
        {/snippet}

        <div class="content">
            <div class="heading">
                <div>
                    <h1>{title}</h1>
                    {#if description}<p>{description}</p>{/if}
                </div>
                {@render actions?.()}
            </div>
            {@render children()}
        </div>
    </BaseLayout>
    <InstallPrompt />
</div>

<style lang="scss">
    @use '../../scss/mixins' as *;

    .admin {
        --sidebar: 15.5rem;

        min-height: 100svh;

        @include from(64rem) {
            padding-left: var(--sidebar);

            @include motion-ok {
                transition: padding-left 0.18s ease-out;
            }
        }
    }

    :global([data-sidebar='rail']) .admin {
        --sidebar: 3.75rem;
    }

    header {
        position: sticky;
        z-index: 3;
        top: 0;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        height: 3.25rem;
        padding: 0 clamp(0.75rem, 3vw, 2rem);
        border-bottom: 1px solid var(--line);
        background: var(--canvas);
    }

    .burger {
        @include from(64rem) {
            display: none;
        }
    }

    .folder {
        display: none;
        margin-left: -0.5rem;

        @include from(64rem) {
            display: inline-flex;
        }
    }

    header nav {
        display: flex;
        flex: 1;
        align-items: center;
        min-width: 0;
        overflow: hidden;
        color: var(--ink-soft);
        white-space: nowrap;

        > :global(* + *)::before {
            margin-inline: 0.6rem;
            color: var(--field);
            content: '/' / '';
        }

        :global(a) {
            text-decoration: none;
        }

        :global(a:hover) {
            color: var(--ink);
        }

        b {
            overflow: hidden;
            color: var(--ink);
            text-overflow: ellipsis;
        }
    }

    .sun,
    .moon {
        display: grid;
    }

    :global([data-theme='light']) .sun,
    :global([data-theme='dark']) .moon {
        display: none;
    }

    .content {
        max-width: 82rem;
        margin-inline: auto;
        padding: clamp(1.25rem, 3vw, 2rem) clamp(1rem, 3vw, 2rem) 5rem;
    }

    .heading {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 1.25rem;

        p {
            margin-top: 0.25rem;
            color: var(--ink-soft);
        }
    }

    h1 {
        font-size: 1.5rem;
        overflow-wrap: anywhere;
    }

    @media print {
        .admin {
            padding: 0;
        }

        header,
        .content :global(.button) {
            display: none;
        }
    }
</style>
