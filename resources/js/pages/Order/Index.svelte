<script lang="ts">
    import DataTable from '@/components/DataTable.svelte';
    import AdminLayout from '@/layouts/AdminLayout.svelte';
    import { dateTime, rupiah } from '@/lib/format';
    import { orderTones } from '@/lib/tones';
    import { index } from '@/routes/admin/orders';
    import type { CrudIndex } from '@/types';

    type Order = {
        id: string;
        number: string;
        customer: string;
        email: string;
        total: number;
        status: string;
        created_at: string;
    };

    let {
        statuses,
        ...props
    }: CrudIndex<Order> & { statuses: Record<string, string> } = $props();
</script>

<AdminLayout title={props.options.trashed ? 'Pesanan terhapus' : 'Pesanan'} description="Pesanan dari pelanggan dan statusnya.">
    <DataTable
        {...props}
        url={index.url()}
        label="pesanan"
        detail
        bulkEdit={{ key: 'status', label: 'Status', options: statuses }}
        filters={[{ key: 'status', label: 'Status', options: statuses }]}
        columns={[
            { key: 'number', label: 'Nomor', sortable: true },
            { key: 'customer', label: 'Pelanggan', sortable: true },
            { key: 'email', label: 'Email', optional: true },
            {
                key: 'total',
                label: 'Total',
                sortable: true,
                numeric: true,
                format: rupiah,
            },
            {
                key: 'status',
                label: 'Status',
                sortable: true,
                format: (_, row) => statuses[row.status] ?? row.status,
                tone: (row) => orderTones[row.status] ?? 'quiet',
                change: () => statuses,
            },
            {
                key: 'created_at',
                label: 'Masuk',
                sortable: true,
                format: dateTime,
            },
        ]}
    />
</AdminLayout>
