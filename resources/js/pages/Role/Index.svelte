<script lang="ts">
    import DataTable from '@/components/DataTable.svelte';
    import AdminLayout from '@/layouts/AdminLayout.svelte';
    import { index } from '@/routes/admin/roles';
    import type { CrudIndex } from '@/types';

    type Role = {
        id: string;
        name: string;
        users: number;
        permissions: string;
        signup: string | null;
        editable: boolean;
    };

    let props: CrudIndex<Role> = $props();
</script>

<AdminLayout title="Peran" description="Izin yang didapat tiap jenis pengguna.">
    <DataTable
        {...props}
        url={index.url()}
        label="peran"
        locked={(role) => !role.editable}
        columns={[
            { key: 'name', label: 'Nama', sortable: true },
            { key: 'permissions', label: 'Jumlah izin', numeric: true },
            { key: 'users', label: 'Dipakai pengguna', numeric: true },
            { key: 'signup', label: 'Pendaftar baru' },
        ]}
    />
</AdminLayout>
