<script lang="ts" module>
    /** Groups the user folded shut; lives as long as the tab. */
    let folded = $state<string[]>([]);
</script>

<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import ConfirmDialog from '@/components/ConfirmDialog.svelte';
    import Icon from '@/components/Icon.svelte';
    import Logo from '@/components/Logo.svelte';
    import Menu from '@/components/Menu.svelte';
    import { install } from '@/lib/install.svelte';
    import { isCurrent } from '@/lib/menu';
    import { home, logout } from '@/routes';
    import { edit } from '@/routes/admin/account';
    import type { MenuGroup } from '@/types';

    let {
        id,
    }: {
        /** The menu button in the top bar points here. */
        id: string;
    } = $props();

    const here = (href: string) =>
        isCurrent(page.props.menu, href, page.url);

    const inside = (group: MenuGroup) =>
        group.items.some((item) => here(item.href));

    let aside: HTMLElement;
    let confirmLogout: ConfirmDialog;

    /** On small screens the sidebar is a drawer; following a link closes it. */
    function close(): void {
        if (aside.matches(':is(:popover-open, .popover-open)')) {
            aside.hidePopover();
        }
    }

    function fold(label: string): void {
        folded = folded.includes(label)
            ? folded.filter((other) => other !== label)
            : [...folded, label];
    }
</script>

{#snippet link(item: { label: string; href: string }, icon?: string)}
    <Link
        class={['link', { current: here(item.href) }]}
        href={item.href}
        prefetch
        cacheFor="5s"
        aria-current={here(item.href) ? 'page' : undefined}
        onclick={close}
    >
        {#if icon}<Icon name={icon} />{/if}
        {item.label}
    </Link>
{/snippet}

<aside {id} bind:this={aside} popover="auto" aria-label="Menu">
    <Link class="brand" href={home()}>
        <Logo />
        <span>{page.props.name}</span>
    </Link>

    <nav class="full" aria-label="Menu utama">
        {#each page.props.menu as group (group.label)}
            {#if group.items.length === 1}
                {@render link(group.items[0], group.icon)}
            {:else}
                <button
                    class="link"
                    type="button"
                    aria-expanded={!folded.includes(group.label)}
                    onclick={() => fold(group.label)}
                >
                    <Icon name={group.icon} />
                    {group.label}
                    <span class={['arrow', { open: !folded.includes(group.label) }]}><Icon name="right" /></span>
                </button>
                {#if !folded.includes(group.label)}
                    <div class="items">
                        {#each group.items as item (item.href)}
                            {@render link(item)}
                        {/each}
                    </div>
                {/if}
            {/if}
        {/each}
    </nav>

    <!-- The folded sidebar: only one of the two is ever displayed, so a screen reader meets one menu. -->
    <nav class="rail" aria-label="Menu utama">
        {#each page.props.menu as group (group.label)}
            {#if group.items.length === 1}
                <Link
                    class={['link', { current: inside(group) }]}
                    href={group.items[0].href}
                    prefetch
                    cacheFor="5s"
                    aria-label={group.items[0].label}
                    title={group.items[0].label}
                    aria-current={inside(group) ? 'page' : undefined}
                >
                    <Icon name={group.icon} />
                </Link>
            {:else}
                <Menu label={group.label} class={inside(group) ? 'link current' : 'link'} beside>
                    {#snippet trigger()}<Icon name={group.icon} />{/snippet}
                    <p class="title">{group.label}</p>
                    {#each group.items as item (item.href)}
                        <Link
                            href={item.href}
                            prefetch
                            cacheFor="5s"
                            aria-current={here(item.href) ? 'page' : undefined}
                        >
                            {item.label}
                        </Link>
                    {/each}
                </Menu>
            {/if}
        {/each}
    </nav>

    <Menu label="Menu akun" class="who">
        {#snippet trigger()}
            <span class="avatar" aria-hidden="true">
                {page.props.auth.user?.name.charAt(0)}
            </span>
            <span class="name">
                <b>{page.props.auth.user?.name}</b>
                <small>{page.props.auth.user?.email}</small>
            </span>
            <Icon name="sorted" />
        {/snippet}
        <Link href={edit()} onclick={close}><Icon name="user" /> Akun saya</Link>
        {#if install.possible}
            <button type="button" onclick={install.ask}>
                <Icon name="download" /> Pasang aplikasi
            </button>
        {/if}
        <hr />
        <button type="button" onclick={() => confirmLogout.open()}>
            <Icon name="logout" /> Keluar
        </button>
    </Menu>
</aside>

<ConfirmDialog
    bind:this={confirmLogout}
    title="Keluar dari panel?"
    text="Kamu perlu masuk lagi untuk membuka panel."
    action="Keluar"
    onconfirm={() => router.post(logout())}
/>

<style lang="scss">
    @use '../../scss/mixins' as *;

    aside {
        position: fixed;
        inset: 0 auto 0 0;
        flex-direction: column;
        width: min(17rem, 88vw);
        height: 100dvh;
        margin: 0;
        padding: 0.75rem;
        border: 0;
        border-right: 1px solid var(--line);
        background: var(--canvas);
        color: var(--ink);

        &:is(:popover-open, :global(.popover-open)) {
            display: flex;

            @include motion-ok {
                animation: slide 0.18s ease-out;
            }
        }

        &::backdrop {
            background: rgb(0 0 0 / 55%);
        }

        // Laptop: selalu tampil, bukan laci lagi.
        @include from(64rem) {
            display: flex;
            width: var(--sidebar);

            @include motion-ok {
                transition: width 0.18s ease-out;
            }
        }

        @media print {
            display: none;
        }
    }

    @keyframes slide {
        from {
            transform: translateX(-100%);
        }
    }

    aside :global(.brand) {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        padding: 0.25rem 0.5rem 0.9rem;
        font-size: 0.9375rem;
        font-weight: 600;
        line-height: 1.2;
        letter-spacing: -0.01em;
        text-decoration: none;
        text-wrap: balance;
    }

    nav {
        flex: 1;
        min-height: 0;
        margin-inline: -0.25rem;
        padding-inline: 0.25rem;
        overflow-y: auto;
        scrollbar-width: thin;
    }

    nav :global(.link) {
        position: relative;
        display: flex;
        align-items: center;
        gap: 0.65rem;
        width: 100%;
        min-height: calc(var(--control) - 0.125rem);
        margin-bottom: 1px;
        padding: 0 0.5rem;
        border: 0;
        border-radius: var(--radius);
        background: none;
        color: var(--ink-soft);
        text-align: left;
        text-decoration: none;
        cursor: pointer;
    }

    nav :global(.link:hover) {
        background: var(--hover);
        color: var(--ink);
    }

    nav :global(.link:focus-visible) {
        outline-offset: -2px;
    }

    nav :global(.link.current) {
        background: var(--hover);
        color: var(--ink);
        font-weight: 500;
    }

    nav > :global(.link.current .icon) {
        color: var(--accent);
    }

    .arrow {
        display: grid;
        margin-left: auto;
        transition: rotate 0.15s;

        &.open {
            rotate: 90deg;
        }
    }

    // Tingkat dua menggantung pada garis di bawah ikon induknya.
    .items {
        margin: 0.1rem 0 0.4rem 1.05rem;
        padding-left: 0.65rem;
        border-left: 1px solid var(--line);

        :global(.link.current::before) {
            position: absolute;
            top: 0.35rem;
            bottom: 0.35rem;
            left: calc(-0.65rem - 1.5px);
            width: 2px;
            border-radius: 2px;
            background: var(--brand);
            content: '';
        }
    }

    aside > :global(.who) {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        width: 100%;
        margin-top: 0.75rem;
        padding: 0.45rem 0.5rem;
        border: 1px solid transparent;
        border-radius: var(--radius);
        background: none;
        text-align: left;
        cursor: pointer;
    }

    aside > :global(.who:is(:hover, [aria-expanded='true'])) {
        background: var(--hover);
    }

    aside > :global(.who .icon) {
        color: var(--ink-soft);
    }

    .avatar {
        display: grid;
        flex: none;
        place-items: center;
        width: 1.75rem;
        height: 1.75rem;
        border-radius: 50%;
        background: var(--primary);
        color: #fff;
        font-size: 0.8125rem;
        font-weight: 500;
    }

    .name {
        display: grid;
        flex: 1;
        min-width: 0;
        line-height: 1.3;

        b,
        small {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        b {
            font-size: 0.8125rem;
        }

        small {
            color: var(--ink-soft);
            font-size: 0.75rem;
        }
    }

    .rail {
        display: none;

        .title {
            padding: 0.4rem 0.6rem;
            color: var(--ink-soft);
            font-size: 0.8125rem;
        }

        :global(.menu a[aria-current]) {
            background: var(--hover);
            font-weight: 500;
        }
    }

    // Folded: icons only. The drawer on small screens always shows everything.
    @include from(64rem) {
        :global([data-sidebar='rail']) aside {
            .rail {
                display: block;
            }

            .full,
            .name,
            :global(.brand > span),
            :global(.who > .icon) {
                display: none;
            }

            :global(:is(.brand, .link, .who)) {
                justify-content: center;
                padding-inline: 0;
            }
        }
    }
</style>
