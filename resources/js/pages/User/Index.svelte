<script lang="ts">
    import DataTable from '@/components/DataTable.svelte';
    import AdminLayout from '@/layouts/AdminLayout.svelte';
    import { index } from '@/routes/admin/users';
    import type { CrudIndex } from '@/types';

    type Row = { id: string; name: string; email: string; roles: string[] };

    let props: CrudIndex<Row> = $props();
</script>

<AdminLayout title={props.options.trashed ? 'Pengguna terhapus' : 'Pengguna'} description="Siapa saja yang bisa masuk ke panel.">
    <DataTable
        {...props}
        url={index.url()}
        label="pengguna"
        columns={[
            { key: 'name', label: 'Nama', sortable: true },
            { key: 'email', label: 'Email', sortable: true },
            {
                key: 'roles',
                label: 'Peran',
                format: (_, row) => row.roles.join(', ') || 'Belum ada',
            },
        ]}
    />
</AdminLayout>
