<script lang="ts">
    import DataTable from '@/components/DataTable.svelte';
    import LogTerminal from '@/components/LogTerminal.svelte';
    import AdminLayout from '@/layouts/AdminLayout.svelte';
    import { dateTime } from '@/lib/format';
    import { index } from '@/routes/admin/system-logs';
    import type { CrudIndex, Tone } from '@/types';

    type Entry = {
        id: string;
        created_at: string;
        level: string;
        message: string;
    };

    const tones: Record<string, Tone> = {
        emergency: 'bad',
        alert: 'bad',
        critical: 'bad',
        error: 'bad',
        warning: 'busy',
        notice: 'info',
        info: 'info',
        success: 'good',
    };

    let {
        levels,
        ...props
    }: CrudIndex<Entry> & { levels: Record<string, string> } = $props();
</script>

<AdminLayout title="Log sistem" description="Catatan terbaru dari aplikasi.">
    <DataTable
        {...props}
        url={index.url()}
        label="log"
        filters={[{ key: 'level', label: 'Tingkat', options: levels }]}
        columns={[
            {
                key: 'level',
                label: 'Tingkat',
                sortable: true,
                format: (_, row) => levels[row.level] ?? row.level,
                tone: (row) => tones[row.level] ?? 'quiet',
            },
            { key: 'message', label: 'Pesan', wrap: true },
            {
                key: 'created_at',
                label: 'Waktu',
                sortable: true,
                format: dateTime,
            },
        ]}
    >
        {#snippet terminal(entries)}
            <LogTerminal
                label="Log sistem"
                lines={entries.map((entry) => ({
                    id: entry.id,
                    created_at: entry.created_at,
                    tag: entry.level,
                    tone: tones[entry.level] ?? 'quiet',
                    text: entry.message,
                }))}
            />
        {/snippet}
    </DataTable>
</AdminLayout>
