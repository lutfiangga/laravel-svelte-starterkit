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
        status: string;
        updated_at: string;
    };

    let {
        targets,
        types,
        statuses,
        ...props
    }: CrudIndex<Rule> & {
        targets: Record<string, string>;
        types: Record<string, string>;
        statuses: Record<string, string>;
    } = $props();
</script>

<AdminLayout
    title={props.options.trashed ? 'Aturan WAF terhapus' : 'Aturan WAF'}
    description="Permintaan yang cocok dengan pola ini langsung ditolak dan tercatat di Serangan."
>
    <DataTable
        {...props}
        url={index.url()}
        label="aturan WAF"
        detail
        bulkEdit={{ key: 'status', label: 'Status', options: statuses }}
        filters={[
            { key: 'status', label: 'Status', options: statuses },
            { key: 'target', label: 'Yang diperiksa', options: targets },
        ]}
        columns={[
            { key: 'name', label: 'Nama', sortable: true },
            { key: 'pattern', label: 'Pola' },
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
                key: 'status',
                label: 'Status',
                sortable: true,
                format: (_, row) => statuses[row.status] ?? row.status,
                tone: (row) => (row.status === 'active' ? 'good' : 'quiet'),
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
