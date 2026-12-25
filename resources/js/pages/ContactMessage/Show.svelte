<script lang="ts">
    import DetailPage from '@/components/DetailPage.svelte';
    import { dateTime } from '@/lib/format';
    import { index } from '@/routes/admin/contact-messages';
    import type { CrudShow } from '@/types';

    let {
        item,
        can,
    }: CrudShow<{
        id: string;
        name: string;
        email: string;
        message: string;
        attachment: string | null;
        created_at: string;
    }> = $props();
</script>

<DetailPage
    {item}
    {can}
    url={index.url()}
    title="Pesan dari {item.name}"
    rows={[
        { label: 'Email', value: item.email },
        { label: 'Diterima', value: dateTime(item.created_at) },
        { label: 'Pesan', value: item.message },
    ]}
>
    {#snippet actions()}
        {#if item.attachment}
            <a class="button" href={item.attachment}>Unduh lampiran</a>
        {/if}
    {/snippet}
</DetailPage>
