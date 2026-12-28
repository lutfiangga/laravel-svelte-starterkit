<script lang="ts">
    import DataTable from '@/components/DataTable.svelte';
    import AdminLayout from '@/layouts/AdminLayout.svelte';
    import { dateTime } from '@/lib/format';
    import { index } from '@/routes/admin/waf-rules';
    import type { CrudIndex } from '@/types';

    type Rule = {
        id: string;
        name: string;
        target: string;
        type: string;
        pattern: string;
        action: string;
        status: string;
        updated_at: string;
    };

    let {
        targets,
        types,
        actions,
        statuses,
        ...props
    }: CrudIndex<Rule> & {
        targets: Record<string, string>;
        types: Record<string, string>;
        actions: Record<string, string>;
        statuses: Record<string, string>;
    } = $props();
</script>

<AdminLayout
    title={props.options.trashed ? 'Aturan WAF terhapus' : 'Aturan WAF'}
    description="Permintaan yang cocok dengan pola ini langsung ditolak, tercatat di Serangan, dan IP-nya diperlakukan sesuai tindakannya."
>
    <DataTable
        {...props}
        url={index.url()}
        label="aturan WAF"
        detail
        bulkEdit={{ key: 'status', label: 'Status', options: statuses }}
        filters={[
            { key: 'status', label: 'Status', options: statuses },
            { key: 'action', label: 'Tindakan', options: actions },
            { key: 'target', label: 'Yang diperiksa', options: targets },
        ]}
        columns={[
            { key: 'name', label: 'Nama', sortable: true },
            { key: 'pattern', label: 'Pola', wrap: true },
            {
                key: 'target',
                label: 'Yang diperiksa',
                sortable: true,
                format: (_, row) => targets[row.target] ?? row.target,
            },
            {
                key: 'type',
                label: 'Cara mencocokkan',
                sortable: true,
                optional: true,
                format: (_, row) => types[row.type] ?? row.type,
            },
            {
                key: 'action',
                label: 'Tindakan',
                format: (_, row) => actions[row.action] ?? row.action,
                tone: (row) =>
                    row.action === 'refuse'
                        ? 'quiet'
                        : row.action === 'ban'
                          ? 'bad'
                          : 'busy',
                change: () => actions,
            },
            {
                key: 'status',
                label: 'Status',
                sortable: true,
                format: (_, row) => statuses[row.status] ?? row.status,
                tone: (row) => (row.status === 'active' ? 'good' : 'quiet'),
                change: () => statuses,
            },
            {
                key: 'updated_at',
                label: 'Diubah',
                sortable: true,
                optional: true,
                format: dateTime,
            },
        ]}
    />
</AdminLayout>
