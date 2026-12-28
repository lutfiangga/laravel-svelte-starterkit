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

<AdminLayout title="Daftar hitam IP" description="Alamat IP yang diblokir, dan yang selalu diizinkan.">
    <DataTable
        {...props}
        url={index.url()}
        label="IP"
        detail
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
