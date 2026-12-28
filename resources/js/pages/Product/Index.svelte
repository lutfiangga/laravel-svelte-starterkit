<script lang="ts">
    import DataTable from '@/components/DataTable.svelte';
    import AdminLayout from '@/layouts/AdminLayout.svelte';
    import { dateTime, rupiah } from '@/lib/format';
    import { index } from '@/routes/admin/products';
    import type { CrudIndex, Tone } from '@/types';

    type Product = {
        id: string;
        sku: string;
        name: string;
        category: string | null;
        price: number;
        stock: number;
        status: string;
        image: string | null;
        created_at: string;
    };

    const tones: Record<string, Tone> = { active: 'good', draft: 'busy' };

    let {
        categories,
        statuses,
        ...props
    }: CrudIndex<Product> & {
        categories: Record<string, string>;
        statuses: Record<string, string>;
    } = $props();
</script>

<AdminLayout title={props.options.trashed ? 'Produk terhapus' : 'Produk'} description="Barang yang dijual, stok, dan harganya.">
    <DataTable
        {...props}
        url={index.url()}
        label="produk"
        detail
        duplicable
        bulkEdit={{ key: 'status', label: 'Status', options: statuses }}
        filters={[
            { key: 'category_id', label: 'Kategori', options: categories },
            { key: 'status', label: 'Status', options: statuses },
        ]}
        columns={[
            { key: 'name', label: 'Nama', sortable: true },
            { key: 'sku', label: 'Kode', sortable: true },
            { key: 'category', label: 'Kategori' },
            {
                key: 'price',
                label: 'Harga',
                sortable: true,
                numeric: true,
                format: rupiah,
            },
            { key: 'stock', label: 'Stok', sortable: true, numeric: true },
            {
                key: 'status',
                label: 'Status',
                sortable: true,
                format: (_, row) => statuses[row.status] ?? row.status,
                tone: (row) => tones[row.status] ?? 'quiet',
                change: () => statuses,
            },
            {
                key: 'created_at',
                label: 'Dibuat',
                optional: true,
                sortable: true,
                format: dateTime,
            },
        ]}
    >
        {#snippet card(product)}
            <div class="photo">
                {#if product.image}
                    <img src={product.image} alt="" loading="lazy" />
                {:else}
                    <span aria-hidden="true">{product.name.charAt(0)}</span>
                {/if}
            </div>
            <b>{product.name}</b>
            <span>{rupiah(product.price)}</span>
            <small>
                Stok {product.stock}
                <span class={['tone', tones[product.status]]}>
                    {statuses[product.status] ?? product.status}
                </span>
            </small>
        {/snippet}
    </DataTable>
</AdminLayout>

<style lang="scss">
    .photo {
        display: grid;
        place-items: center;
        aspect-ratio: 4 / 3;
        margin-bottom: 0.7rem;
        overflow: hidden;
        border-radius: var(--radius);
        background: var(--hover);
        color: var(--ink-soft);
        font-size: 2rem;

        img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
    }

    small {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: 0.4rem;
        color: var(--ink-soft);
        font-size: 0.8125rem;
    }
</style>
