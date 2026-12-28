<script lang="ts">
    import AttackMap from '@/components/AttackMap.svelte';
    import DataTable from '@/components/DataTable.svelte';
    import AdminLayout from '@/layouts/AdminLayout.svelte';
    import { dateTime } from '@/lib/format';
    import { index } from '@/routes/admin/firewall-events';
    import type { AttackPlace, CrudIndex } from '@/types';

    type Attack = {
        id: string;
        ip: string;
        reason: string;
        path: string;
        created_at: string;
    };

    let {
        reasons,
        places,
        ...props
    }: CrudIndex<Attack> & {
        reasons: Record<string, string>;
        places: AttackPlace[];
    } = $props();
</script>

<AdminLayout title="Serangan" description="Permintaan mencurigakan yang ditahan firewall. Disimpan 30 hari.">
    {#if places.length}
        <div class="places">
            <AttackMap {places} />
        </div>
    {/if}
    <DataTable
        {...props}
        url={index.url()}
        label="serangan"
        detail
        filters={[{ key: 'reason', label: 'Alasan', options: reasons }]}
        columns={[
            { key: 'ip', label: 'Alamat IP', sortable: true },
            { key: 'reason', label: 'Alasan', sortable: true },
            { key: 'path', label: 'Yang diminta', sortable: true },
            {
                key: 'created_at',
                label: 'Waktu',
                sortable: true,
                format: dateTime,
            },
        ]}
    />
</AdminLayout>

<style>
    /* As wide as the table below it. */
    .places :global(figure) {
        max-width: none;
    }
</style>
