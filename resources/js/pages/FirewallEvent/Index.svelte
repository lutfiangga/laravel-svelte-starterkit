<script lang="ts">
    import DataTable from '@/components/DataTable.svelte';
    import AdminLayout from '@/layouts/AdminLayout.svelte';
    import { dateTime } from '@/lib/format';
    import { index } from '@/routes/admin/firewall-events';
    import type { CrudIndex } from '@/types';

    type Attack = {
        id: string;
        ip: string;
        reason: string;
        path: string;
        created_at: string;
    };

    let {
        reasons,
        ...props
    }: CrudIndex<Attack> & { reasons: Record<string, string> } = $props();
</script>

<AdminLayout title="Serangan" description="Permintaan mencurigakan yang ditahan firewall. Disimpan 30 hari.">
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
