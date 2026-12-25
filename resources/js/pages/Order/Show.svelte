<script lang="ts">
    import DetailPage from '@/components/DetailPage.svelte';
    import { dateTime, rupiah } from '@/lib/format';
    import { index } from '@/routes/admin/orders';
    import type { CrudShow } from '@/types';

    let {
        item,
        can,
    }: CrudShow<{
        id: string;
        number: string;
        customer: string;
        email: string;
        total: number;
        status_label: string;
        note: string | null;
        created_at: string;
    }> = $props();
</script>

<DetailPage
    {item}
    {can}
    url={index.url()}
    title="Pesanan {item.number}"
    rows={[
        { label: 'Pelanggan', value: item.customer },
        { label: 'Email', value: item.email },
        { label: 'Total', value: rupiah(item.total) },
        { label: 'Status', value: item.status_label },
        { label: 'Masuk', value: dateTime(item.created_at) },
        { label: 'Catatan', value: item.note ?? '-' },
    ]}
>
    {#snippet actions()}
        <button class="button outline" type="button" onclick={() => window.print()}>
            Cetak
        </button>
    {/snippet}
</DetailPage>
