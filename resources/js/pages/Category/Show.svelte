<script lang="ts">
    import DetailPage from '@/components/DetailPage.svelte';
    import { dateTime } from '@/lib/format';
    import { index } from '@/routes/admin/categories';
    import type { CrudShow } from '@/types';

    let {
        item,
        can,
    }: CrudShow<{
        id: string;
        name: string;
        description: string | null;
        created_at: string;
    }> = $props();
</script>

<DetailPage
    {item}
    {can}
    url={index.url()}
    title={item.name}
    rows={[
        { label: 'Keterangan', value: item.description ?? '-' },
        { label: 'Dibuat', value: dateTime(item.created_at) },
    ]}
/>
