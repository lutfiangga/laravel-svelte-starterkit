<script lang="ts">
    import DetailPage from '@/components/DetailPage.svelte';
    import { dateTime } from '@/lib/format';
    import { index } from '@/routes/admin/firewall-rules';
    import type { CrudShow } from '@/types';

    let {
        item,
        can,
    }: CrudShow<{
        id: string;
        ip: string;
        action: string;
        reason: string | null;
        expires_at: string | null;
        created_at: string;
    }> = $props();
</script>

<DetailPage
    {item}
    {can}
    url={index.url()}
    title={item.ip}
    rows={[
        {
            label: 'Tindakan',
            value: item.action === 'allow' ? 'Selalu diizinkan' : 'Diblokir',
        },
        { label: 'Alasan', value: item.reason ?? '-' },
        {
            label: 'Berlaku sampai',
            value: item.expires_at ? dateTime(item.expires_at) : 'Seterusnya',
        },
        { label: 'Dibuat', value: dateTime(item.created_at) },
    ]}
/>
