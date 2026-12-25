<script lang="ts">
    import DataTable from '@/components/DataTable.svelte';
    import AdminLayout from '@/layouts/AdminLayout.svelte';
    import { dateTime } from '@/lib/format';
    import { index } from '@/routes/admin/contact-messages';
    import type { CrudIndex } from '@/types';

    type Message = {
        id: string;
        name: string;
        email: string;
        created_at: string;
    };

    let props: CrudIndex<Message> = $props();
</script>

<AdminLayout title={props.options.trashed ? 'Pesan terhapus' : 'Semua pesan'} description="Pesan yang dikirim lewat halaman kontak.">
    <DataTable
        {...props}
        url={index.url()}
        label="pesan"
        detail
        columns={[
            { key: 'name', label: 'Nama', sortable: true },
            { key: 'email', label: 'Email' },
            {
                key: 'created_at',
                label: 'Diterima',
                sortable: true,
                format: dateTime,
            },
        ]}
    />
</AdminLayout>
