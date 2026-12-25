<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import Icon from '@/components/Icon.svelte';
    import AdminLayout from '@/layouts/AdminLayout.svelte';

    let {
        item,
        can,
        url,
        title,
        rows,
        actions: extra,
        children,
    }: {
        item: { id: string };
        can: { update: boolean };
        /** The Route::crud() address, e.g. "/produk". */
        url: string;
        title: string;
        rows: { label: string; value: string }[];
        /** Extra buttons beside "Ubah". */
        actions?: Snippet;
        /** Shown above the rows, e.g. a picture. */
        children?: Snippet;
    } = $props();
</script>

<AdminLayout {title} back={url}>
    {#snippet actions()}
        <div class="actions">
            {@render extra?.()}
            {#if can.update}
                <Link class="button" href="{url}/{item.id}/edit">
                    <Icon name="pencil" /> Ubah
                </Link>
            {/if}
        </div>
    {/snippet}

    {@render children?.()}
<dl class="card">
    {#each rows as row (row.label)}
        <div>
            <dt>{row.label}</dt>
            <dd>{row.value}</dd>
        </div>
    {/each}
</dl>
</AdminLayout>

<style lang="scss">
    @use '../../scss/mixins' as *;

    .actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
    }

    dl {
        max-width: 60rem;
        margin: 0;
        padding: 0;

        div {
            display: grid;
            gap: 0.15rem 1.5rem;
            padding: 0.8rem 1.25rem;

            @include from(48rem) {
                grid-template-columns: 15rem 1fr;
            }

            + div {
                border-top: 1px solid var(--line);
            }
        }
    }

    dt {
        color: var(--ink-soft);
    }

    dd {
        margin: 0;
        overflow-wrap: anywhere;
        white-space: pre-line;
    }
</style>
