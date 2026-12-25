<script lang="ts">
    import DataTable from '@/components/DataTable.svelte';
    import AdminLayout from '@/layouts/AdminLayout.svelte';
    import { dateTime } from '@/lib/format';
    import { index } from '@/routes/admin/firewall-rules';
    import type { CrudIndex } from '@/types';

    type Rule = {
        id: string;
        ip: string;
        action: string;
        reason: string | null;
        expires_at: string | null;
        active: boolean;
    };

    let {
        actions,
        ...props
    }: CrudIndex<Rule> & { actions: Record<string, string> } = $props();
</script>

<AdminLayout title="Aturan IP" description="Alamat IP yang selalu diizinkan atau diblokir.">
    <DataTable
        {...props}
        url={index.url()}
        label="aturan"
        filters={[{ key: 'action', label: 'Tindakan', options: actions }]}
        columns={[
            { key: 'ip', label: 'Alamat IP', sortable: true },
            {
                key: 'action',
                label: 'Tindakan',
                sortable: true,
                format: (_, row) =>
                    row.active ? actions[row.action] : 'Sudah berakhir',
                tone: (row) =>
                    !row.active
                        ? 'quiet'
                        : row.action === 'allow'
                          ? 'good'
                          : 'bad',
            },
            { key: 'reason', label: 'Alasan' },
            {
                key: 'expires_at',
                label: 'Berlaku sampai',
                sortable: true,
                format: (value) => (value ? dateTime(value) : 'Seterusnya'),
            },
        ]}
    />
</AdminLayout>
