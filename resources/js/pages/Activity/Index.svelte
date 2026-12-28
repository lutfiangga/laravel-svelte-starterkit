<script lang="ts">
    import DataTable from '@/components/DataTable.svelte';
    import LogTerminal from '@/components/LogTerminal.svelte';
    import AdminLayout from '@/layouts/AdminLayout.svelte';
    import { dateTime } from '@/lib/format';
    import { index } from '@/routes/admin/activities';
    import type { CrudIndex, Tone } from '@/types';

    type Activity = {
        id: string;
        user: string | null;
        action: string;
        action_label: string;
        subject: string;
        subject_label: string;
        title: string;
        fields: string;
        created_at: string;
    };

    const tones: Record<string, Tone> = {
        login: 'info',
        exported: 'info',
        created: 'good',
        restored: 'good',
        updated: 'busy',
        deleted: 'bad',
        purged: 'bad',
    };

    /** "Rina: Produk "Kopi Gayo" (price, stock)" */
    const sentence = (row: Activity): string =>
        `${row.user ?? '-'}: ${row.subject_label}${row.title ? ` "${row.title}"` : ''}${row.fields ? ` (${row.fields})` : ''}`;

    let {
        actions,
        subjects,
        ...props
    }: CrudIndex<Activity> & {
        actions: Record<string, string>;
        subjects: Record<string, string>;
    } = $props();
</script>

<AdminLayout title="Riwayat aktivitas" description="Siapa mengubah apa, dan kapan.">
    <DataTable
        {...props}
        url={index.url()}
        label="aktivitas"
        filters={[
            { key: 'action', label: 'Aksi', options: actions },
            { key: 'subject', label: 'Menu', options: subjects },
        ]}
        columns={[
            { key: 'user', label: 'Pengguna' },
            {
                key: 'action',
                label: 'Aksi',
                sortable: true,
                format: (_, row) => row.action_label,
                tone: (row) => tones[row.action] ?? 'quiet',
            },
            {
                key: 'subject',
                label: 'Menu',
                sortable: true,
                format: (_, row) => row.subject_label,
            },
            {
                key: 'title',
                label: 'Data',
                format: (_, row) => row.title || '-',
            },
            {
                key: 'fields',
                label: 'Kolom berubah',
                format: (_, row) => row.fields || '-',
                wrap: true,
            },
            {
                key: 'created_at',
                label: 'Waktu',
                sortable: true,
                format: dateTime,
            },
        ]}
    >
        {#snippet terminal(rows)}
            <LogTerminal
                label="Riwayat aktivitas"
                lines={rows.map((row) => ({
                    id: row.id,
                    created_at: row.created_at,
                    tag: row.action_label,
                    tone: tones[row.action] ?? 'quiet',
                    text: sentence(row),
                }))}
            />
        {/snippet}
    </DataTable>
</AdminLayout>
