<script lang="ts">
    import { page, router, useHttp } from '@inertiajs/svelte';
    import { tick } from 'svelte';
    import Icon from '@/components/Icon.svelte';
    import { search } from '@/routes/admin';
    import { edit } from '@/routes/admin/account';

    type Result = { label: string; detail: string; href: string };
    type Group = {
        label: string;
        icon: string;
        /** Address of the full list, when there is more than shown here. */
        more: string | null;
        items: Result[];
    };

    const id = $props.id();
    const http = useHttp({});
    let dialog: HTMLDialogElement;
    let list: HTMLElement;
    let timer: ReturnType<typeof setTimeout>;
    let term = $state('');
    let picked = $state(0);
    let records = $state<Group[]>([]);
    /** The term that `records` belongs to. */
    let answered = $state('');
    let failed = $state(false);

    const wanted = $derived(term.trim());
    const ready = $derived(wanted.length >= 2);
    const busy = $derived(ready && answered !== wanted && !failed);
    const pages = $derived<Result[]>(
        [
            ...page.props.menu.flatMap((group) =>
                group.items.map((item) => ({
                    label: item.label,
                    detail: group.label,
                    href: item.href,
                })),
            ),
            { label: 'Akun saya', detail: 'Akun', href: edit.url() },
        ].filter(({ label }) =>
            label.toLowerCase().includes(wanted.toLowerCase()),
        ),
    );
    const groups = $derived<Group[]>(
        ready
            ? [
                  { label: 'Halaman', icon: 'right', more: null, items: pages },
                  ...records,
              ]
                  .filter(({ items }) => items.length > 0)
                  .map((group) => ({
                      ...group,
                      items: group.more
                          ? [
                                ...group.items,
                                {
                                    label: `Lihat semua di ${group.label}`,
                                    detail: '',
                                    href: group.more,
                                },
                            ]
                          : group.items,
                  }))
            : [],
    );
    const flat = $derived(groups.flatMap(({ items }) => items));

    function open(): void {
        term = '';
        typed();
        dialog.showModal();
    }

    function typed(): void {
        picked = 0;
        failed = false;
        clearTimeout(timer);
        http.cancel();

        if (ready) {
            timer = setTimeout(() => find(wanted), 200);
        } else {
            records = [];
            answered = '';
        }
    }

    async function find(asked: string): Promise<void> {
        try {
            const response = (await http.get(
                search.url({ query: { search: asked } }),
            )) as { groups: Group[] } | undefined;

            if (asked === wanted) {
                records = response?.groups ?? [];
                answered = asked;
            }
        } catch {
            // A newer search cancels the older one; only the latest may report a failure.
            if (asked === wanted) {
                records = [];
                failed = true;
            }
        }
    }

    function visit(result: Result | undefined): void {
        if (result) {
            dialog.close();
            router.visit(result.href);
        }
    }

    function shortcut(event: KeyboardEvent): void {
        if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();

            if (dialog.open) {
                dialog.close();
            } else {
                open();
            }
        }
    }

    async function navigate(event: KeyboardEvent): Promise<void> {
        if (event.key === 'Enter') {
            event.preventDefault();
            visit(flat[picked]);
        } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const step = event.key === 'ArrowDown' ? 1 : -1;
            picked = (picked + step + flat.length) % (flat.length || 1);
            await tick();
            list.querySelector('[aria-selected=true]')?.scrollIntoView({
                block: 'nearest',
            });
        }
    }
</script>

<svelte:window onkeydown={shortcut} />

<button
    class="opener"
    type="button"
    aria-label="Cari di semua data"
    title="Cari di semua data"
    onclick={open}
>
    <Icon name="search" />
    <span>Cari apa saja…</span>
    <kbd>⌘K</kbd>
</button>

<!-- svelte-ignore a11y_click_events_have_key_events, a11y_no_noninteractive_element_interactions -->
<dialog
    bind:this={dialog}
    aria-label="Cari di semua data"
    onclick={(event) => event.target === dialog && dialog.close()}
    onclose={() => {
        clearTimeout(timer);
        http.cancel();
    }}
>
    <div class="search">
        <Icon name="search" />
        <!-- svelte-ignore a11y_autofocus -->
        <input
            bind:value={term}
            autofocus
            type="text"
            maxlength="100"
            role="combobox"
            aria-expanded={flat.length > 0}
            aria-controls="{id}-list"
            aria-activedescendant={flat[picked] && `${id}-${picked}`}
            aria-label="Cari di semua data"
            placeholder="Cari produk, pesanan, pengguna…"
            autocomplete="off"
            oninput={typed}
            onkeydown={navigate}
        />
        <kbd>Esc</kbd>
    </div>
    <div class="list" id="{id}-list" role="listbox" aria-label="Hasil" aria-busy={busy} bind:this={list}>
        {#each groups as group (group.label)}
            <div role="group" aria-label={group.label}>
                <div class="title" aria-hidden="true">{group.label}</div>
                {#each group.items as result (result.href)}
                    {@render option(result, group.icon, flat.indexOf(result))}
                {/each}
            </div>
        {/each}
    </div>
    <p role="status">
        {#if !ready}
            Ketik minimal 2 huruf.
        {:else if failed}
            Pencarian gagal. Cek koneksi, atau muat ulang halaman ini.
        {:else if busy && !flat.length}
            Mencari…
        {:else if !busy && !flat.length}
            Tidak ada hasil untuk "{wanted}".
        {/if}
    </p>
</dialog>

{#snippet option(result: Result, icon: string, index: number)}
    <!-- svelte-ignore a11y_click_events_have_key_events -->
    <div
        id="{id}-{index}"
        role="option"
        tabindex="-1"
        aria-selected={index === picked}
        onpointermove={() => (picked = index)}
        onclick={() => visit(result)}
    >
        <Icon name={icon} />
        <b>{result.label}</b>
        <small>{result.detail}</small>
    </div>
{/snippet}

<style lang="scss">
    @use '../../scss/mixins' as *;

    .opener {
        display: flex;
        flex: none;
        align-items: center;
        justify-content: center;
        gap: 0.6rem;
        width: var(--control);
        height: var(--control);
        padding: 0;
        border: 1px solid transparent;
        border-radius: var(--radius);
        background: none;
        color: var(--ink-soft);
        cursor: pointer;

        &:hover {
            color: var(--ink);
        }

        > :is(span, kbd) {
            display: none;
        }

        // Phones get the icon only.
        @include from(48rem) {
            justify-content: start;
            width: clamp(14rem, 26vw, 22rem);
            padding: 0 0.5rem;
            border-color: var(--line);
            background: var(--paper);

            &:hover {
                border-color: var(--field);
            }

            > span {
                display: inline;
            }

            > kbd {
                display: inline;
                margin-left: auto;

                @media (pointer: coarse) {
                    display: none;
                }
            }
        }
    }

    dialog {
        width: min(36rem, calc(100vw - 2rem));
        margin-top: min(14vh, 8rem);

        @media (pointer: coarse) {
            margin-top: 1rem;
        }

        padding: 0;
        overflow: hidden;
        border: 1px solid var(--field);
        border-radius: 0.75rem;
        background: var(--paper);
        box-shadow: var(--shadow);
        color: var(--ink);

        &::backdrop {
            background: rgb(0 0 0 / 55%);
        }
    }

    .search {
        display: flex;
        align-items: center;
        gap: 0.7rem;
        padding: 0 1rem;
        border-bottom: 1px solid var(--line);
        color: var(--ink-soft);

        input {
            flex: 1;
            min-width: 0;
            height: 3.25rem;
            padding: 0;
            border: 0;
            outline: 0;
            background: none;
            color: var(--ink);
            font-size: 1rem;
        }
    }

    .list {
        max-height: min(24rem, 55vh);
        padding: 0.4rem;
        overflow-y: auto;

        // Room for the phone keyboard.
        @media (pointer: coarse) {
            max-height: 38svh;
        }
    }

    .title {
        padding: 0.6rem 0.7rem 0.3rem;
        color: var(--ink-soft);
        font-size: 0.8125rem;
        font-weight: 500;
    }

    [role='option'] {
        display: flex;
        align-items: center;
        gap: 0.7rem;
        min-height: 2.5rem;
        padding: 0 0.7rem;
        border-radius: var(--radius);
        cursor: pointer;

        &[aria-selected='true'] {
            background: var(--hover);
        }

        b,
        small {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        b {
            flex: 0 1 auto;
            font-weight: 400;
        }

        small {
            flex: 1 1 0;
            min-width: 4rem;
            color: var(--ink-soft);
            font-size: 0.8125rem;
            text-align: right;
        }
    }

    .list:empty,
    p:empty {
        display: none;
    }

    p {
        padding: 1.5rem 0.7rem;
        color: var(--ink-soft);
        text-align: center;
    }
</style>
