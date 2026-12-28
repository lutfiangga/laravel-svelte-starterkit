<script lang="ts">
    import DetailPage from '@/components/DetailPage.svelte';
    import { dateTime } from '@/lib/format';
    import { index } from '@/routes/admin/waf-rules';
    import type { CrudShow } from '@/types';

    let {
        item,
        can,
    }: CrudShow<{
        id: string;
        name: string;
        target_label: string;
        type_label: string;
        pattern: string;
        action_label: string;
        status_label: string;
        updated_at: string;
    }> = $props();
</script>

<DetailPage
    {item}
    {can}
    url={index.url()}
    title={item.name}
    rows={[
        { label: 'Yang diperiksa', value: item.target_label },
        { label: 'Cara mencocokkan', value: item.type_label },
        { label: 'Pola', value: item.pattern },
        { label: 'Tindakan', value: item.action_label },
        { label: 'Status', value: item.status_label },
        { label: 'Diubah', value: dateTime(item.updated_at) },
    ]}
/>
