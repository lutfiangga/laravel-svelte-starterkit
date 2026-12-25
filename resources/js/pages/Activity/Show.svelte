<script lang="ts">
    import DetailPage from '@/components/DetailPage.svelte';
    import { dateTime } from '@/lib/format';
    import { index } from '@/routes/admin/activities';
    import type { CrudShow } from '@/types';

    let {
        item,
        can,
    }: CrudShow<{
        id: string;
        user: string | null;
        action_label: string;
        subject: string;
        title: string;
        fields: string;
        created_at: string;
    }> = $props();
</script>

<DetailPage
    {item}
    {can}
    url={index.url()}
    title="{item.action_label} {item.subject}"
    rows={[
        { label: 'Waktu', value: dateTime(item.created_at) },
        { label: 'Pengguna', value: item.user ?? '-' },
        { label: 'Data', value: item.title || '-' },
        { label: 'Kolom berubah', value: item.fields || '-' },
    ]}
/>
