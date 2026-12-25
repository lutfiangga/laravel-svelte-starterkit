<script lang="ts">
    import DetailPage from '@/components/DetailPage.svelte';
    import { rupiah } from '@/lib/format';
    import { index } from '@/routes/admin/products';
    import type { CrudShow } from '@/types';

    let {
        item,
        can,
    }: CrudShow<{
        id: string;
        sku: string;
        name: string;
        category: string | null;
        description: string | null;
        price: number;
        stock: number;
        status_label: string;
        image: string | null;
    }> = $props();
</script>

<DetailPage
    {item}
    {can}
    url={index.url()}
    title={item.name}
    rows={[
        { label: 'Kode', value: item.sku },
        { label: 'Kategori', value: item.category ?? '-' },
        { label: 'Harga', value: rupiah(item.price) },
        { label: 'Stok', value: String(item.stock) },
        { label: 'Status', value: item.status_label },
        { label: 'Keterangan', value: item.description ?? '-' },
    ]}
>
    {#if item.image}
        <img src={item.image} alt={item.name} />
    {/if}
</DetailPage>

<style lang="scss">
    img {
        display: block;
        max-width: min(100%, 24rem);
        margin-bottom: 1.25rem;
        border-radius: var(--radius-large);
    }
</style>
