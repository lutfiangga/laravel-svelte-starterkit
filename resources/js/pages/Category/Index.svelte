<script lang="ts">
    import DataTable from '@/components/DataTable.svelte';
    import AdminLayout from '@/layouts/AdminLayout.svelte';
    import { dateTime } from '@/lib/format';
    import { index } from '@/routes/admin/categories';
    import type { CrudIndex } from '@/types';

    type Category = {
        id: string;
        name: string;
        description: string | null;
        updated_at: string;
    };

    let props: CrudIndex<Category> = $props();
</script>

<AdminLayout title={props.options.trashed ? 'Kategori terhapus' : 'Kategori'} description="Kelompok untuk produk.">
    <DataTable
        {...props}
        url={index.url()}
        label="kategori"
        columns={[
            { key: 'name', label: 'Nama', sortable: true },
            { key: 'description', label: 'Keterangan' },
            {
                key: 'updated_at',
                label: 'Diubah',
                sortable: true,
                format: dateTime,
            },
        ]}
    />
</AdminLayout>
