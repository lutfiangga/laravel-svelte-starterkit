<script lang="ts" generics="T extends { id: string }">
    import { Link, router } from '@inertiajs/svelte';
    import { onDestroy, onMount, untrack, type Snippet } from 'svelte';
    import Combobox from '@/components/Combobox.svelte';
    import ConfirmDialog from '@/components/ConfirmDialog.svelte';
    import Icon from '@/components/Icon.svelte';
    import ImportDialog from '@/components/ImportDialog.svelte';
    import Menu from '@/components/Menu.svelte';
    import StatusMenu from '@/components/StatusMenu.svelte';
    import type { Column, CrudIndex, Filter } from '@/types';

    const PAGE_SIZES = [10, 15, 25, 50, 100];

    let {
        items,
        options,
        can,
        columns,
        filters = [],
        url,
        label,
        detail = false,
        duplicable = false,
        bulkEdit,
        locked = () => false,
        card,
        terminal,
    }: CrudIndex<T> & {
        columns: Column<T>[];
        filters?: Filter[];
        /** The Route::crud() address, e.g. "/produk". */
        url: string;
        /** What one row is called, e.g. "produk". */
        label: string;
        /** Link each row to its Show page. */
        detail?: boolean;
        /** Offer a new form filled in from the row; the Form page must use "copy". */
        duplicable?: boolean;
        /** Set this field for all ticked rows; the controller must list it in $bulkEditable. */
        bulkEdit?: Filter;
        /** Rows that cannot be ticked, edited or deleted. */
        locked?: (row: T) => boolean;
        /** What a row looks like as a card; adds a table/card switch. */
        card?: Snippet<[T]>;
        /** All rows of the page as terminal output; adds a table/terminal switch. */
        terminal?: Snippet<[T[]]>;
    } = $props();

    const trashed = $derived(Boolean(options.trashed));
    const bulk = $derived(
        trashed
            ? can.restore || can.purge
            : can.delete || can.export || (can.update && bulkEdit),
    );
    const hasActions = $derived(
        trashed ||
            detail ||
            can.update ||
            can.delete ||
            (can.create && duplicable),
    );
    const filtered = $derived(
        Object.values(options.filter ?? {}).some(Boolean) ||
            Boolean(options.search),
    );

    const emptyText = $derived(
        filtered
            ? `Tidak ada ${label} yang cocok. Ubah kata kunci atau filternya.`
            : `Belum ada ${label} di sini.`,
    );

    let hidden = $state<string[]>(
        untrack(() =>
            columns
                .filter((column) => column.optional)
                .map((column) => column.key),
        ),
    );
    const visible = $derived(
        columns.filter((column) => !hidden.includes(column.key)),
    );

    let alternate = $state(false);

    let ticked = $state<string[]>([]);
    const selectable = $derived(
        items.data.filter((row) => !locked(row)).map((row) => row.id),
    );
    // Only rows still on screen count, so nothing out of sight is ever deleted.
    const chosen = $derived(ticked.filter((row) => selectable.includes(row)));

    let dialog: ConfirmDialog;
    let importer = $state<ImportDialog>();
    let loading = $state(false);
    /** What the dialog confirms; without a row it is about the ticked rows. */
    let pending = $state<{ action: 'delete' | 'purge'; row?: T }>({
        action: 'delete',
    });
    const subject = $derived(
        pending.row ? `${label} ini` : `${chosen.length} ${label} yang dipilih`,
    );

    const exportUrl = $derived.by(() => {
        const query = new URLSearchParams();

        for (const key of ['search', 'sort', 'direction'] as const) {
            if (options[key]) {
                query.set(key, options[key]);
            }
        }

        for (const [key, value] of Object.entries(options.filter ?? {})) {
            if (value) {
                query.set(`filter[${key}]`, value);
            }
        }

        for (const row of chosen) {
            query.append('ids[]', row);
        }

        return `${url}/export?${query}`;
    });

    onMount(() => {
        alternate =
            Boolean(card ?? terminal) &&
            localStorage.getItem(`view:${url}`) === 'alternate';
        const saved = localStorage.getItem(`columns:${url}`);

        if (saved) {
            hidden = JSON.parse(saved);
        }
    });

    function show(view: 'table' | 'alternate'): void {
        alternate = view === 'alternate';
        localStorage.setItem(`view:${url}`, view);
    }

    function toggleColumn(key: string): void {
        hidden = hidden.includes(key)
            ? hidden.filter((other) => other !== key)
            : [...hidden, key];
        localStorage.setItem(`columns:${url}`, JSON.stringify(hidden));
    }

    function load(changes: Partial<Record<string, unknown>>): void {
        ticked = [];
        router.get(
            url,
            { ...options, ...changes } as Record<string, string>,
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onStart: () => (loading = true),
                onFinish: () => (loading = false),
            },
        );
    }

    // Not tied to options.search, so a slow answer never overwrites what is being typed.
    let term = $state(untrack(() => options.search ?? ''));
    let typing: ReturnType<typeof setTimeout> | undefined;

    function search(delay: number): void {
        clearTimeout(typing);
        typing = setTimeout(() => load({ search: term || undefined }), delay);
    }

    onDestroy(() => clearTimeout(typing));

    function clearFilters(): void {
        clearTimeout(typing);
        term = '';
        load({ search: undefined, filter: undefined });
    }

    function sort(key: string): void {
        const ascending = options.sort === key && options.direction === 'asc';
        load({ sort: key, direction: ascending ? 'desc' : 'asc' });
    }

    function ariaSort(column: Column<T>) {
        if (!column.sortable) {
            return undefined;
        }

        if (options.sort !== column.key) {
            return 'none';
        }

        return options.direction === 'asc' ? 'ascending' : 'descending';
    }

    function ask(action: 'delete' | 'purge', row?: T): void {
        pending = { action, row };
        dialog.open();
    }

    function runBulk(action: string, change: Record<string, string> = {}): void {
        router.post(
            `${url}/bulk`,
            { action, ids: chosen, ...change },
            { preserveScroll: true, onSuccess: () => (ticked = []) },
        );
    }

    function confirmed(): void {
        const { action, row } = pending;

        if (row) {
            router.delete(
                `${url}/${row.id}${action === 'purge' ? '/purge' : ''}`,
                { preserveScroll: true },
            );
        } else {
            runBulk(action);
        }
    }

    const text = (row: T, column: Column<T>) =>
        column.format
            ? column.format(row[column.key], row)
            : String(row[column.key] ?? '-');
</script>

{#snippet rowCheck(row: T)}
    <input
        type="checkbox"
        aria-label="Pilih {String(row[columns[0].key])}"
        value={row.id}
        disabled={locked(row)}
        bind:group={ticked}
    />
{/snippet}

{#snippet rowActions(row: T)}
    <Menu
        label="Aksi untuk {String(row[columns[0].key])}"
        class="button ghost square"
    >
        {#snippet trigger()}<Icon name="dots" />{/snippet}
        {#if trashed}
            {#if can.restore}
                <Link
                    as="button"
                    method="post"
                    href="{url}/{row.id}/restore"
                    preserveScroll
                >
                    <Icon name="restore" /> Kembalikan
                </Link>
            {/if}
            {#if can.purge}
                <button
                    class="danger"
                    type="button"
                    onclick={() => ask('purge', row)}
                >
                    <Icon name="trash" /> Hapus permanen
                </button>
            {/if}
        {:else}
            {#if detail}
                <Link href="{url}/{row.id}"><Icon name="eye" /> Lihat</Link>
            {/if}
            {#if can.update && !locked(row)}
                <Link href="{url}/{row.id}/edit">
                    <Icon name="pencil" /> Ubah
                </Link>
            {/if}
            {#if can.create && duplicable}
                <Link href="{url}/create?from={row.id}">
                    <Icon name="copy" /> Duplikat
                </Link>
            {/if}
            {#if can.delete && !locked(row)}
                <hr />
                <button
                    class="danger"
                    type="button"
                    onclick={() => ask('delete', row)}
                >
                    <Icon name="trash" /> Hapus
                </button>
            {/if}
        {/if}
    </Menu>
{/snippet}

{#snippet empty()}
    <div class="empty">
        <Icon name={filtered ? 'search' : 'box'} />
        {emptyText}
        {#if filtered}
            <button class="button outline" type="button" onclick={clearFilters}>
                Hapus pencarian dan filter
            </button>
        {:else if can.create && !trashed}
            <Link class="button" href="{url}/create">
                <Icon name="plus" /> Tambah {label}
            </Link>
        {/if}
    </div>
{/snippet}

<div class="tools">
    <form
        role="search"
        onsubmit={(event) => {
            event.preventDefault();
            search(0);
        }}
    >
        <Icon name="search" />
        <input
            class="control"
            type="search"
            aria-label="Cari {label}"
            placeholder="Cari {label}…"
            maxlength="100"
            bind:value={term}
            oninput={() => search(300)}
        />
    </form>

    {#each filters as filter (filter.key)}
        <Combobox
            label={filter.label}
            placeholder={filter.label}
            empty="Semua"
            options={filter.options}
            value={options.filter?.[filter.key] ?? ''}
            onchange={(value) =>
                load({
                    filter: {
                        ...options.filter,
                        [filter.key]: value || undefined,
                    },
                })}
        />
    {/each}

    {#if columns.some((column) => column.sortable)}
        <select
            class="control order"
            aria-label="Urutkan"
            value={options.sort
                ? `${options.sort}:${options.direction ?? 'desc'}`
                : ''}
            onchange={(event) => {
                const [key, direction] = event.currentTarget.value.split(':');
                load({ sort: key, direction });
            }}
        >
            <option value="" disabled>Urutkan</option>
            {#each columns.filter((column) => column.sortable) as column (column.key)}
                <option value="{column.key}:asc">{column.label} naik</option>
                <option value="{column.key}:desc">{column.label} turun</option>
            {/each}
        </select>
    {/if}

    {#if filtered}
        <button class="button ghost" type="button" onclick={clearFilters}>
            <Icon name="close" /> Reset
        </button>
    {/if}

    <div class="end">
        {#if card ?? terminal}
            <div class="views" role="group" aria-label="Tampilan">
                <button
                    type="button"
                    title="Tabel"
                    aria-label="Tabel"
                    aria-pressed={!alternate}
                    onclick={() => show('table')}
                >
                    <Icon name="table" />
                </button>
                <button
                    type="button"
                    title={card ? 'Kartu' : 'Terminal'}
                    aria-label={card ? 'Kartu' : 'Terminal'}
                    aria-pressed={alternate}
                    onclick={() => show('alternate')}
                >
                    <Icon name={card ? 'cards' : 'terminal'} />
                </button>
            </div>
        {/if}
        {#if !alternate}
            <Menu label="Atur kolom" class="button outline square">
                {#snippet trigger()}<Icon name="columns" />{/snippet}
                {#each columns as column (column.key)}
                    <label>
                        <input
                            type="checkbox"
                            checked={!hidden.includes(column.key)}
                            disabled={visible.length === 1 &&
                                visible[0].key === column.key}
                            onchange={() => toggleColumn(column.key)}
                        />
                        {column.label}
                    </label>
                {/each}
            </Menu>
        {/if}
        {#if can.restore || can.export || can.import}
            <Menu label="Aksi lain" class="button outline square">
                {#snippet trigger()}<Icon name="dots" />{/snippet}
                {#if can.export && !trashed}
                    <a href={exportUrl} download>
                        <Icon name="download" /> Ekspor CSV
                    </a>
                {/if}
                {#if can.import}
                    <button type="button" onclick={() => importer?.open()}>
                        <Icon name="upload" /> Impor CSV
                    </button>
                {/if}
                {#if can.restore}
                    <button
                        type="button"
                        onclick={() =>
                            load({ trashed: trashed ? undefined : '1' })}
                    >
                        <Icon name={trashed ? 'table' : 'trash'} />
                        {trashed ? 'Lihat data aktif' : 'Lihat yang terhapus'}
                    </button>
                {/if}
            </Menu>
        {/if}
        {#if can.create}
            <Link class="button" href="{url}/create">
                <Icon name="plus" /> Tambah {label}
            </Link>
        {/if}
    </div>
</div>

<div class={['box', { loading, bare: alternate }]} aria-busy={loading}>
    <div class="scroll">
        {#if terminal && alternate}
            {@render terminal(items.data)}
        {:else if !items.data.length}
            {@render empty()}
        {:else if card && alternate}
            <ul>
                {#each items.data as row (row.id)}
                    <li class={{ ticked: chosen.includes(row.id) }}>
                        {@render card(row)}
                        {#if bulk}
                            <div class="check">{@render rowCheck(row)}</div>
                        {/if}
                        {#if hasActions}
                            <div class="actions">{@render rowActions(row)}</div>
                        {/if}
                    </li>
                {/each}
            </ul>
        {:else}
            <table>
                <thead>
                    <tr>
                        {#if bulk}
                            <th scope="col" class="check">
                                <input
                                    type="checkbox"
                                    aria-label="Pilih semua {label} di halaman ini"
                                    disabled={!selectable.length}
                                    checked={chosen.length > 0 &&
                                        chosen.length === selectable.length}
                                    indeterminate={chosen.length > 0 &&
                                        chosen.length < selectable.length}
                                    onchange={(event) =>
                                        (ticked = event.currentTarget.checked
                                            ? selectable
                                            : [])}
                                />
                            </th>
                        {/if}
                        {#each visible as column (column.key)}
                            <th
                                scope="col"
                                aria-sort={ariaSort(column)}
                                class={{ numeric: column.numeric }}
                            >
                                {#if column.sortable}
                                    <button
                                        type="button"
                                        onclick={() => sort(column.key)}
                                    >
                                        {column.label}
                                        <Icon
                                            name={options.sort === column.key
                                                ? 'down'
                                                : 'sorted'}
                                        />
                                    </button>
                                {:else}
                                    {column.label}
                                {/if}
                            </th>
                        {/each}
                        {#if hasActions}
                            <th scope="col" class="actions">
                                <span class="visually-hidden">Aksi</span>
                            </th>
                        {/if}
                    </tr>
                </thead>
                <tbody>
                    {#each items.data as row (row.id)}
                        <tr class={{ ticked: chosen.includes(row.id) }}>
                            {#if bulk}
                                <td class="check">{@render rowCheck(row)}</td>
                            {/if}
                            {#each visible as column (column.key)}
                                <td
                                    data-label={column.label}
                                    class={{ numeric: column.numeric, wrap: column.wrap }}
                                >
                                    {#if detail && !trashed && column === visible[0]}
                                        <Link class="name" href="{url}/{row.id}">
                                            {text(row, column)}
                                        </Link>
                                    {:else if column.change && can.update && !trashed && !locked(row)}
                                        <StatusMenu
                                            id={row.id}
                                            {url}
                                            field={column.key}
                                            label={column.label}
                                            value={String(row[column.key])}
                                            text={text(row, column)}
                                            tone={column.tone?.(row)}
                                            options={column.change(row)}
                                        />
                                    {:else}
                                        <span
                                            class={column.tone && [
                                                'tone',
                                                column.tone(row),
                                            ]}
                                        >
                                            {text(row, column)}
                                        </span>
                                    {/if}
                                </td>
                            {/each}
                            {#if hasActions}
                                <td class="actions">{@render rowActions(row)}</td>
                            {/if}
                        </tr>
                    {/each}
                </tbody>
            </table>
        {/if}
    </div>

    <nav class="foot" aria-label="Halaman">
        <span>
            {items.meta.from ?? 0}–{items.meta.to ?? 0} dari {items.meta.total}
        </span>
        <div>
            <label>
                Baris
                <select
                    class="control"
                    aria-label="Baris per halaman"
                    value={items.meta.per_page}
                    onchange={(event) =>
                        load({ per_page: event.currentTarget.value })}
                >
                    {#each PAGE_SIZES as size (size)}
                        <option value={size}>{size}</option>
                    {/each}
                </select>
            </label>
            <span class="page">
                {items.meta.current_page} / {items.meta.last_page}
            </span>
            <button
                class="button outline square"
                type="button"
                aria-label="Halaman sebelumnya"
                disabled={items.meta.current_page <= 1}
                onclick={() => load({ page: items.meta.current_page - 1 })}
            >
                <Icon name="left" />
            </button>
            <button
                class="button outline square"
                type="button"
                aria-label="Halaman berikutnya"
                disabled={items.meta.current_page >= items.meta.last_page}
                onclick={() => load({ page: items.meta.current_page + 1 })}
            >
                <Icon name="right" />
            </button>
        </div>
    </nav>
</div>

{#if chosen.length}
    <div class="bulk" role="status">
        <b>{chosen.length} dipilih</b>
        {#if trashed}
            {#if can.restore}
                <button
                    class="button ghost"
                    type="button"
                    onclick={() => runBulk('restore')}
                >
                    <Icon name="restore" /> Kembalikan
                </button>
            {/if}
            {#if can.purge}
                <button
                    class="button ghost danger"
                    type="button"
                    onclick={() => ask('purge')}
                >
                    <Icon name="trash" /> Hapus permanen
                </button>
            {/if}
        {:else}
            {#if can.update && bulkEdit}
                <Combobox
                    label="Ubah {bulkEdit.label.toLowerCase()}"
                    placeholder="Ubah {bulkEdit.label.toLowerCase()}"
                    options={bulkEdit.options}
                    onchange={(value) =>
                        runBulk('update', { field: bulkEdit.key, value })}
                />
            {/if}
            {#if can.export}
                <a class="button ghost" href={exportUrl} download>
                    <Icon name="download" /> Ekspor
                </a>
            {/if}
            {#if can.delete}
                <button
                    class="button ghost danger"
                    type="button"
                    onclick={() => ask('delete')}
                >
                    <Icon name="trash" /> Hapus
                </button>
            {/if}
        {/if}
        <button
            class="button ghost square"
            type="button"
            aria-label="Batal memilih"
            onclick={() => (ticked = [])}
        >
            <Icon name="close" />
        </button>
    </div>
{/if}

<ConfirmDialog
    bind:this={dialog}
    title="Hapus {pending.action === 'purge' ? 'permanen ' : ''}{subject}?"
    text={pending.action === 'purge'
        ? 'Data hilang selamanya dan tidak bisa dikembalikan.'
        : 'File yang terlampir ikut terhapus dan tidak bisa dikembalikan.'}
    action="Hapus"
    onconfirm={confirmed}
/>
{#if can.import}
    <ImportDialog bind:this={importer} {url} {label} />
{/if}

<style lang="scss">
    @use '../../scss/mixins' as *;

    .tools {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 0.75rem;

        select {
            width: auto;
        }

        > :global(.combobox) {
            max-width: 12rem;
        }

        .order {
            @include from(48rem) {
                display: none;
            }
        }

        @media (max-width: 47.99rem) {
            select,
            > :global(.combobox) {
                flex: 1 1 6.5rem;
                min-width: 0;
                max-width: none;
            }

            .end {
                width: 100%;
            }

            .end > :global(a.button) {
                flex: 1;
            }
        }
    }

    form {
        position: relative;
        flex: 1 1 14rem;
        max-width: 20rem;
        color: var(--ink-soft);

        :global(.icon) {
            position: absolute;
            top: 50%;
            left: 0.6rem;
            translate: 0 -50%;
            pointer-events: none;
        }

        input {
            padding-left: 2.1rem;
            color: var(--ink);
        }

        @media (max-width: 47.99rem) {
            flex-basis: 100%;
            max-width: none;
        }
    }

    .end {
        display: flex;
        gap: 0.5rem;
        margin-left: auto;
    }

    .views {
        display: flex;
        padding: 2px;
        border: 1px solid var(--field);
        border-radius: var(--radius);
        background: var(--raised);

        button {
            display: grid;
            place-items: center;
            width: calc(var(--control) - 6px);
            padding: 0;
            border: 0;
            border-radius: 0.25rem;
            background: none;
            color: var(--ink-soft);
            cursor: pointer;

            &:hover {
                color: var(--ink);
            }

            &[aria-pressed='true'] {
                background: var(--field);
                color: var(--ink);
            }
        }
    }

    .box {
        border: 1px solid var(--line);
        border-radius: var(--radius-large);
        background: var(--paper);

        &.bare {
            border: 0;
            background: none;
        }
    }

    .scroll {
        overflow-x: auto;
        border-radius: inherit;
    }

    .loading > .scroll {
        opacity: 0.55;
        transition: opacity 0.15s 0.1s;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }

    th,
    td {
        height: 2.75rem;
        padding: 0.35rem 0.85rem;
        border-bottom: 1px solid var(--line);
    }

    th {
        height: 2.25rem;
        color: var(--ink-soft);
        font-size: 0.75rem;
        font-weight: 500;
        white-space: nowrap;

        button {
            display: inline-flex;
            align-items: center;
            gap: 0.2rem;
            margin-left: -0.4rem;
            padding: 0.15rem 0.4rem;
            border: 0;
            border-radius: var(--radius);
            background: none;
            color: inherit;
            font-weight: inherit;
            cursor: pointer;

            &:hover {
                background: var(--hover);
                color: var(--ink);
            }

            :global(.icon) {
                width: 0.875rem;
                height: 0.875rem;
                opacity: 0.5;
            }
        }

        &:is([aria-sort='ascending'], [aria-sort='descending']) button {
            color: var(--ink);

            :global(.icon) {
                color: var(--accent);
                opacity: 1;
            }
        }

        &[aria-sort='ascending'] button :global(.icon) {
            rotate: 180deg;
        }
    }

    tbody tr:hover {
        background: var(--hover);
    }

    .ticked,
    tbody .ticked:hover {
        background: var(--tint);
    }

    td {
        max-width: 20rem;
        color: var(--ink-soft);

        &:is(:first-child, .check + td) {
            color: var(--ink);
            font-weight: 500;
        }

        &[data-label]:not(.wrap) {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        &.wrap {
            max-width: 40rem;
            overflow-wrap: anywhere;
        }

        :global(.name) {
            text-decoration: none;
        }

        :global(.name:hover) {
            text-decoration: underline;
        }
    }

    .numeric {
        text-align: right;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    .check {
        width: 1px;
        padding-right: 0;

        input {
            display: block;
        }
    }

    .actions {
        width: 1px;
        padding-block: 0;
        text-align: right;
    }

    .empty {
        display: grid;
        gap: 0.75rem;
        justify-items: center;
        padding: 3.5rem 1rem;
        color: var(--ink-soft);
        font-weight: 400;
        text-align: center;

        > :global(.icon) {
            width: 1.75rem;
            height: 1.75rem;
        }
    }

    ul {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(min(100%, 13.5rem), 1fr));
        gap: 0.85rem;
        margin: 0;
        padding: 0;
        list-style: none;
    }

    li {
        position: relative;
        display: flex;
        flex-direction: column;
        padding: 0.85rem;
        border: 1px solid var(--line);
        border-radius: var(--radius-large);
        background: var(--paper);

        &:hover {
            border-color: var(--field);
        }

        &.ticked {
            border-color: var(--primary);
        }

        .check {
            position: absolute;
            top: 1.4rem;
            left: 1.4rem;
            width: auto;
        }

        .actions :global(.button) {
            background: var(--raised);
        }

        .actions {
            position: absolute;
            top: 1.1rem;
            right: 1.1rem;
            width: auto;
        }
    }

    .foot {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem 0.75rem;
        padding: 0.5rem 0.85rem;
        color: var(--ink-soft);
        font-size: 0.8125rem;

        label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        select {
            width: auto;
        }

        div {
            display: flex;
            align-items: center;
            gap: 0.35rem;
            margin-left: auto;
        }

        .page {
            margin-right: 0.4rem;
            font-variant-numeric: tabular-nums;
        }
    }

    .bare .foot {
        padding-inline: 0;
        margin-top: 0.5rem;
    }

    // Melayang di bawah, jadi tabel tidak bergeser saat baris dicentang.
    .bulk {
        position: fixed;
        z-index: 4;
        bottom: 1.25rem;
        left: 50%;
        display: flex;
        align-items: center;
        gap: 0.35rem;
        width: max-content;
        max-width: calc(100vw - 1.5rem);
        padding: 0.4rem;
        overflow-x: auto;
        border: 1px solid var(--field);
        border-radius: 0.75rem;
        background: var(--raised);
        box-shadow: var(--shadow);
        translate: -50%;

        @include motion-ok {
            animation: rise 0.18s ease-out;
        }

        @include from(64rem) {
            left: calc(50% + var(--sidebar) / 2);
        }

        b {
            padding-inline: 0.6rem 0.4rem;
            white-space: nowrap;
        }

        > :global(.combobox) {
            flex: none;
        }

        .danger {
            color: var(--danger);
        }
    }

    @keyframes rise {
        from {
            opacity: 0;
            transform: translateY(0.75rem);
        }
    }

    // Tabel yang lebih lebar dari layar digeser, tombolnya tetap terlihat.
    @include from(48rem) {
        table .actions {
            position: sticky;
            right: 0;
            background: linear-gradient(to right, transparent, var(--paper) 35%);
        }

        tr:hover .actions,
        .ticked .actions {
            background: none;
        }
    }

    // Ponsel: tiap baris jadi blok sendiri; urutannya pindah ke pilihan di atas.
    @media (max-width: 47.99rem) {
        table,
        thead,
        tbody,
        tr,
        td {
            display: block;
        }

        thead th:not(.check) {
            display: none;
        }

        thead .check {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            width: auto;

            &::after {
                content: 'Pilih semua';
            }
        }

        tbody tr {
            position: relative;
            padding: 0.75rem 3.25rem 0.75rem 0.85rem;
            border-bottom: 1px solid var(--line);

            &:has(.check) {
                padding-left: 2.6rem;
            }

            &:has(.empty) {
                padding: 0;
            }
        }

        td {
            max-width: none;
            height: auto;
            padding: 0;
            border: 0;
            font-size: 0.8125rem;

            &[data-label]:is(.wrap, :not(.wrap)) {
                overflow-wrap: anywhere;
                white-space: normal;
                display: grid;
                grid-template-columns: 5.5rem 1fr;
                gap: 0.75rem;
                justify-items: start;
                padding-block: 0.15rem;
                color: var(--ink);

                &::before {
                    color: var(--ink-soft);
                    content: attr(data-label);
                }
            }

            // Kolom pertama jadi judul blok.
            &:is(:first-child, .check + td)[data-label]:not(.wrap) {
                display: block;
                font-size: 0.9375rem;

                &::before {
                    content: none;
                }
            }
        }

        .numeric {
            text-align: left;
        }

        tbody .check {
            position: absolute;
            top: 0;
            left: 0;
            width: auto;
            padding: 0.95rem 0.6rem 0.6rem 0.85rem;
        }

        table .actions {
            position: absolute;
            top: 0.35rem;
            right: 0.35rem;
            width: auto;
        }
    }
</style>
