<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import DetailPage from '@/components/DetailPage.svelte';
    import { dateTime } from '@/lib/format';
    import { index } from '@/routes/admin/firewall-events';
    import { create } from '@/routes/admin/firewall-rules';
    import type { CrudShow } from '@/types';

    let {
        item,
        can,
    }: CrudShow<{
        id: string;
        ip: string;
        reason: string;
        method: string;
        path: string;
        user_agent: string | null;
        created_at: string;
    }> = $props();
</script>

<DetailPage
    {item}
    {can}
    url={index.url()}
    title={item.reason}
    rows={[
        { label: 'Waktu', value: dateTime(item.created_at) },
        { label: 'Alamat IP', value: item.ip },
        { label: 'Permintaan', value: `${item.method} ${item.path}` },
        { label: 'Perangkat', value: item.user_agent ?? '-' },
    ]}
>
    {#snippet actions()}
        <Link class="button" href={create({ query: { ip: item.ip } })}>
            Blokir IP ini
        </Link>
    {/snippet}
</DetailPage>
